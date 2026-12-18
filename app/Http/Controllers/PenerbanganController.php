<?php

namespace App\Http\Controllers;

use App\Models\Maskapai;
use App\Models\Penerbangan;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PenerbanganController extends Controller
{
    /**
     * Halaman daftar penerbangan
     */
    public function index(Request $request)
    {
        $wilayahs = Wilayah::where('is_active', true)
            ->orderByRaw("
                CASE
                    WHEN code_iata = 'BTJ' THEN 1
                    WHEN code_iata = 'KNO' THEN 2
                    WHEN code_iata = 'CGK' THEN 3
                    ELSE 4
                END
            ")
            ->orderBy('city_name')
            ->get();

        $jadwals = collect();
        $sumberJadwal = 'database';
        $infoSumber = null;

        if ($request->filled('wilayah_asal_id') && $request->filled('wilayah_tujuan_id')) {
            $asal = Wilayah::find($request->wilayah_asal_id);
            $tujuan = Wilayah::find($request->wilayah_tujuan_id);

            $jadwalsManual = $this->ambilJadwalDatabase(
                (int) $request->wilayah_asal_id,
                (int) $request->wilayah_tujuan_id
            );

            $tanggal = $request->filled('tanggal')
                ? Carbon::parse($request->input('tanggal'))->format('Y-m-d')
                : now()->addDay()->format('Y-m-d');

            if ($asal && $tujuan && ! empty($asal->code_iata) && ! empty($tujuan->code_iata)) {
                $hasilApi = $this->ambilJadwalDariApi($asal, $tujuan, $tanggal);

                if ($hasilApi['ok'] && $hasilApi['items']->isNotEmpty()) {
                    $jadwals = $hasilApi['items'];
                    $sumberJadwal = 'api';
                } else {
                    $jadwals = $jadwalsManual;
                    $sumberJadwal = 'database_fallback';

                    if ($hasilApi['ok'] && $hasilApi['items']->isEmpty()) {
                        $infoSumber = 'Jadwal dari API tidak ditemukan untuk rute & tanggal ini; menampilkan jadwal manual dari database.';
                    } else {
                        $infoSumber = $hasilApi['reason'] ?? 'Menampilkan jadwal manual dari database.';
                    }
                }
            } else {
                $jadwals = $jadwalsManual;
                $sumberJadwal = 'database';
                $infoSumber = 'Kode IATA bandara belum lengkap, menampilkan jadwal manual dari database.';
            }
        }

        return view('penerbangan.index', compact(
            'wilayahs',
            'jadwals',
            'sumberJadwal',
            'infoSumber'
        ));
    }

    /**
     * Ambil jadwal manual dari database
     */
    private function ambilJadwalDatabase(int $asalId, int $tujuanId): Collection
    {
        return Penerbangan::with([
            'asal',
            'tujuan',
            'maskapai',
            'transit',
            'transitMaskapai',
        ])
            ->where('wilayah_asal_id', $asalId)
            ->where('wilayah_tujuan_id', $tujuanId)
            ->orderBy('jam_berangkat')
            ->get();
    }

    /**
     * Panggil endpoint future flights Aviationstack dengan cache & deteksi limit.
     * Mengembalikan ['ok' => bool, 'items' => Collection, 'reason' => ?string]
     */
    private function ambilJadwalDariApi(Wilayah $asal, Wilayah $tujuan, string $tanggal): array
    {
        $apiKey = config('services.aviationstack.key');
        $baseUrl = rtrim((string) config('services.aviationstack.base_url'), '/');
        $endpoint = ltrim((string) config('services.aviationstack.endpoint'), '/');
        $ttl = (int) config('services.aviationstack.cache_ttl', 3600);

        if (empty($apiKey)) {
            return [
                'ok' => false,
                'items' => collect(),
                'reason' => 'API key Aviationstack belum dikonfigurasi; memakai data database.',
            ];
        }

        $cacheKey = sprintf(
            'aviationstack:%s:%s:%s:%s',
            $endpoint,
            strtoupper($asal->code_iata),
            strtoupper($tujuan->code_iata),
            $tanggal
        );

        // Jika sebelumnya sempat terkena limit/error, simpan status fallback sebentar agar tidak spam API
        $cooldownKey = 'aviationstack:cooldown';
        if (Cache::has($cooldownKey)) {
            return [
                'ok' => false,
                'items' => collect(),
                'reason' => 'Limit/kuota API sempat tercapai; sementara memakai data manual dari database.',
            ];
        }

        try {
            $payload = Cache::remember($cacheKey, $ttl, function () use ($baseUrl, $endpoint, $apiKey, $asal, $tujuan, $tanggal) {
                $response = Http::timeout((int) config('services.aviationstack.timeout', 15))
                    ->acceptJson()
                    ->get("{$baseUrl}/{$endpoint}", [
                        'access_key' => $apiKey,
                        'iataCode'   => strtoupper($asal->code_iata),
                        'type'       => 'departure',
                        'date'       => $tanggal,
                        'arr_iata'   => strtoupper($tujuan->code_iata),
                        'limit'      => 1000,
                    ]);

                if ($response->status() === 429) {
                    throw new \RuntimeException('API_LIMIT_REACHED: HTTP 429 (rate/usage limit).');
                }

                if ($response->failed()) {
                    throw new \RuntimeException('API_HTTP_ERROR: HTTP ' . $response->status());
                }

                $json = $response->json();

                if (is_array($json) && isset($json['error'])) {
                    $code = data_get($json, 'error.code', 'unknown');
                    $msg = data_get($json, 'error.message', 'Error dari Aviationstack');
                    throw new \RuntimeException("API_ERROR [{$code}]: {$msg}");
                }

                return $json;
            });

            $rows = collect(data_get($payload, 'data', []));

            // Filter ke bandara tujuan yang dipilih
            $tujuanIata = strtoupper($tujuan->code_iata);
            Log::info('DEBUG AVIATIONSTACK', [
                'asal_db' => $asal->code_iata,
                'tujuan_db' => $tujuan->code_iata,
                'tanggal' => $tanggal,
                'total_data_api' => $rows->count(),
                'sample_arrival' => $rows->take(3)->pluck('arrival')->all(),
            ]);
            $filtered = $rows->filter(function ($item) use ($tujuanIata) {
                $arrIata = strtoupper((string) (
                    data_get($item, 'arrival.iataCode')
                    ?? data_get($item, 'arrival.iata')
                    ?? data_get($item, 'arrival.icaoCode')
                    ?? ''
                ));

                return $arrIata === $tujuanIata;
            });

            $mapped = $this->petakanKeFormatJadwal($filtered, $asal, $tujuan);

            return [
                'ok' => true,
                'items' => $mapped,
                'reason' => null,
            ];
        } catch (\Throwable $e) {
            Log::warning('Fallback ke database pada PenerbanganController: ' . $e->getMessage());

            // Aktifkan cooldown singkat (misal 15 menit) bila terindikasi limit/kuota/akses
            $pesan = $e->getMessage();
            if (
                str_contains($pesan, '429') ||
                str_contains($pesan, 'limit') ||
                str_contains($pesan, 'usage') ||
                str_contains($pesan, 'access_key') ||
                str_contains($pesan, 'subscription')
            ) {
                Cache::put($cooldownKey, true, now()->addMinutes(15));
            }

            return [
                'ok' => false,
                'items' => collect(),
                'reason' => 'Limit API tercapai atau layanan API tidak tersedia; menampilkan data manual dari database.',
            ];
        }
    }

    /**
     * Petakan respons JSON Aviationstack menjadi objek yang mirip struktur Eloquent Penerbangan
     */
    private function petakanKeFormatJadwal(Collection $rows, Wilayah $asal, Wilayah $tujuan): Collection
    {
        $maskapaiMap = Maskapai::all()->keyBy(fn($m) => strtoupper((string) ($m->code_iata ?? $m->kode_iata ?? '')));

        return $rows->map(function ($item, $index) use ($asal, $tujuan, $maskapaiMap) {
            $airlineIata = strtoupper((string) (
                data_get($item, 'airline.iataCode')
                ?? data_get($item, 'airline.iata')
                ?? ''
            ));
            $airlineName = data_get($item, 'airline.name')
                ?? optional($maskapaiMap->get($airlineIata))->name
                ?? ($airlineIata ?: 'Maskapai');

            $depRaw = data_get($item, 'departure.scheduledTime') ?? data_get($item, 'departure.scheduled');
            $arrRaw = data_get($item, 'arrival.scheduledTime') ?? data_get($item, 'arrival.scheduled');

            return (object) [
                'id' => 'api_' . $index,
                'is_from_api' => true,
                'wilayah_asal_id' => $asal->id,
                'wilayah_tujuan_id' => $tujuan->id,
                'asal' => $asal,
                'tujuan' => $tujuan,
                'maskapai' => $maskapaiMap->get($airlineIata) ?? (object) [
                    'name' => $airlineName,
                    'code_iata' => $airlineIata,
                ],
                'nomor_penerbangan' => data_get($item, 'flight.iataNumber')
                    ?? data_get($item, 'flight.number')
                    ?? '-',
                'jam_berangkat' => $this->ambilJamMenit($depRaw),
                'jam_sampai' => $this->ambilJamMenit($arrRaw),
                'punya_transit' => false,
                'transit' => null,
                'transitMaskapai' => null,
                'transit_durasi_menit' => null,
            ];
        })->sortBy('jam_berangkat')->values();
    }

    private function ambilJamMenit(?string $waktu): string
    {
        if (empty($waktu)) {
            return '--:--';
        }

        try {
            // Menangani format ISO 8601 maupun "YYYY-MM-DD HH:mm:ss"
            $clean = str_replace(' ', 'T', trim($waktu));
            return Carbon::parse($clean)->format('H:i');
        } catch (\Throwable) {
            return substr($waktu, 11, 5) ?: '--:--';
        }
    }

    /**
     * Halaman form tambah jadwal
     */
    public function create(Request $request)
    {
        $wilayahAsal = Wilayah::findOrFail(
            $request->wilayah_asal_id
        );

        $wilayahTujuan = Wilayah::findOrFail(
            $request->wilayah_tujuan_id
        );

        $maskapais = Maskapai::orderBy('name')->get();

        $wilayahTransits = $this->daftarWilayahTransit(
            $wilayahAsal->id,
            $wilayahTujuan->id
        );

        return view('penerbangan.create', compact(
            'wilayahAsal',
            'wilayahTujuan',
            'maskapais',
            'wilayahTransits'
        ));
    }

    /**
     * Simpan jadwal penerbangan
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'wilayah_asal_id' => 'required|exists:wilayahs,id',
            'wilayah_tujuan_id' => 'required|exists:wilayahs,id',
            'maskapai_id' => 'required|exists:maskapais,id',
            'jam_berangkat' => 'required|date_format:H:i',
            'jam_sampai' => 'required|date_format:H:i',
        ] + $this->aturanTransit());

        if ($error = $this->cekDurasiTransit($request)) {
            return $error;
        }

        Penerbangan::create($this->normalisasiTransit($validated, $request));

        return redirect()
            ->route('travel.penerbangan.index', [
                'wilayah_asal_id' => $validated['wilayah_asal_id'],
                'wilayah_tujuan_id' => $validated['wilayah_tujuan_id'],
            ])
            ->with('success', 'Jadwal penerbangan berhasil ditambahkan.');
    }

    /**
     * Halaman form edit jadwal
     */
    public function edit(Penerbangan $penerbangan)
    {
        $penerbangan->load(['asal', 'tujuan', 'maskapai', 'transit', 'transitMaskapai']);

        $maskapais = Maskapai::orderBy('name')->get();

        $wilayahTransits = $this->daftarWilayahTransit(
            $penerbangan->wilayah_asal_id,
            $penerbangan->wilayah_tujuan_id
        );

        return view('penerbangan.edit', compact(
            'penerbangan',
            'maskapais',
            'wilayahTransits'
        ));
    }

    /**
     * Update jadwal penerbangan
     */
    public function update(Request $request, Penerbangan $penerbangan)
    {
        $validated = $request->validate([
            'maskapai_id' => 'required|exists:maskapais,id',
            'jam_berangkat' => 'required|date_format:H:i',
            'jam_sampai' => 'required|date_format:H:i',
        ] + $this->aturanTransit($penerbangan));

        if ($error = $this->cekDurasiTransit($request)) {
            return $error;
        }

        $penerbangan->update($this->normalisasiTransit($validated, $request));

        return redirect()
            ->route('travel.penerbangan.index', [
                'wilayah_asal_id' => $penerbangan->wilayah_asal_id,
                'wilayah_tujuan_id' => $penerbangan->wilayah_tujuan_id,
            ])
            ->with('success', 'Jadwal penerbangan berhasil diperbarui.');
    }

    /**
     * Hapus jadwal
     */
    public function destroy(Penerbangan $penerbangan)
    {
        $asal = $penerbangan->wilayah_asal_id;
        $tujuan = $penerbangan->wilayah_tujuan_id;

        $penerbangan->delete();

        return redirect()
            ->route('travel.penerbangan.index', [
                'wilayah_asal_id' => $asal,
                'wilayah_tujuan_id' => $tujuan,
            ])
            ->with('success', 'Jadwal penerbangan berhasil dihapus.');
    }

    /* =====================================================================
     |  Helper transit
     | ===================================================================== */

    private function daftarWilayahTransit(int $asalId, int $tujuanId)
    {
        return Wilayah::where('is_active', true)
            ->whereNotIn('id', [$asalId, $tujuanId])
            ->orderBy('city_name')
            ->get();
    }

    private function aturanTransit(?Penerbangan $penerbangan = null): array
    {
        $aturanBandara = [
            'nullable',
            'required_if:punya_transit,1',
            'exists:wilayahs,id',
        ];

        if ($penerbangan) {
            $aturanBandara[] = 'not_in:' . $penerbangan->wilayah_asal_id . ',' . $penerbangan->wilayah_tujuan_id;
        } else {
            $aturanBandara[] = 'different:wilayah_asal_id';
            $aturanBandara[] = 'different:wilayah_tujuan_id';
        }

        return [
            'punya_transit'       => 'nullable|boolean',
            'transit_wilayah_id'  => $aturanBandara,
            'transit_maskapai_id' => 'nullable|exists:maskapais,id',
            'transit_jam'         => 'nullable|integer|min:0|max:23',
            'transit_menit'       => 'nullable|integer|min:0|max:59',
        ];
    }

    private function cekDurasiTransit(Request $request)
    {
        if (! $request->boolean('punya_transit')) {
            return null;
        }

        $durasi = ((int) $request->input('transit_jam', 0)) * 60
            + ((int) $request->input('transit_menit', 0));

        if ($durasi < 1) {
            return back()
                ->withInput()
                ->withErrors(['transit_jam' => 'Lama transit harus diisi.']);
        }

        return null;
    }

    private function normalisasiTransit(array $validated, Request $request): array
    {
        $punyaTransit = $request->boolean('punya_transit');

        $durasi = ((int) ($validated['transit_jam'] ?? 0)) * 60
            + ((int) ($validated['transit_menit'] ?? 0));

        unset($validated['transit_jam'], $validated['transit_menit']);

        $validated['punya_transit']        = $punyaTransit;
        $validated['transit_wilayah_id']   = $punyaTransit ? ($validated['transit_wilayah_id'] ?? null) : null;
        $validated['transit_maskapai_id']  = $punyaTransit ? ($validated['transit_maskapai_id'] ?? null) : null;
        $validated['transit_durasi_menit'] = $punyaTransit ? $durasi : null;

        return $validated;
    }
}
