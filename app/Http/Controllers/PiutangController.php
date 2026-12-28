<?php

namespace App\Http\Controllers;

use App\Models\Invoice;

class PiutangController extends Controller
{
    public function index()
    {
        // label, batas hari, warna
        $umur = [
            'baru'  => ['0–7 hari', 7, '#1E7F12'],
            'pantau' => ['8–30 hari', 30, '#0A6FD1'],
            'tagih' => ['31–60 hari', 60, '#E8710A'],
            'macet' => ['Lebih dari 60 hari', PHP_INT_MAX, '#C62F2F'],
        ];

        $piutang = Invoice::where('is_paid', false)->orderBy('issued_date')->get()
            ->each->syncFares()
            ->filter(fn($i) => $i->total > 0)
            ->map(function ($i) use ($umur) {
                $i->hari = max(0, (int) $i->issued_date->copy()->startOfDay()->diffInDays(today()));
                $i->umur = collect($umur)->search(fn($u) => $i->hari <= $u[1]);
                $i->wa = $this->whatsappUrl($i);
                return $i;
            })
            ->values();

        $total = $piutang->sum('total');

        return view('piutang.index', [
            'piutang' => $piutang,
            'total' => $total,
            'ringkas' => collect($umur)->map(function ($u, $key) use ($piutang, $total) {
                $grup = $piutang->where('umur', $key);
                $nilai = $grup->sum('total');
                return ['label' => $u[0], 'warna' => $u[2], 'jumlah' => $grup->count(), 'nilai' => $nilai, 'persen' => $total ? $nilai / $total * 100 : 0];
            }),
            'teratas' => $piutang->groupBy(fn($i) => mb_strtoupper(trim($i->orderer_name ?: '-')))
                ->map(fn($g) => ['nama' => $g->first()->orderer_name ?: '-', 'nilai' => $g->sum('total'), 'jumlah' => $g->count()])
                ->sortByDesc('nilai')->take(5)->values(),
        ]);
    }

    private function whatsappUrl(Invoice $i): ?string
    {
        $no = preg_replace('/\D/', '', (string) $i->orderer_phone);
        $no = preg_replace('/^(0|(?=8))/', '62', $no);
        if (strlen($no) < 10) {
            return null;
        }

        $pesan = "Halo {$i->orderer_name}, kami dari Kosikas Travel. Mengingatkan tagihan invoice "
            . ($i->invoice_code ?: '-') . ' tanggal ' . $i->issued_date->format('d/m/Y')
            . ' sebesar Rp ' . number_format($i->total, 0, ',', '.') . '.';
        if ($i->bank_account_number) {
            $pesan .= " Pembayaran ke {$i->bank_name} {$i->bank_account_number} a.n. {$i->bank_account_holder}.";
        }

        return 'https://wa.me/' . $no . '?text=' . rawurlencode($pesan . ' Terima kasih.');
    }
}
