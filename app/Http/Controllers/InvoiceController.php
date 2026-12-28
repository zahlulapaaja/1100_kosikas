<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    /**
     * Daftar seluruh invoice yang sudah dibuat.
     */
    public function index(Request $request)
    {
        // tanpa parameter = tahun berjalan; "tahun=" (kosong) = semua tahun
        $tahun = $request->has('tahun') ? (int) $request->tahun : now()->year;
        $daftarTahun = Invoice::selectRaw('YEAR(issued_date) as y')->distinct()->pluck('y')
            ->push(now()->year)->filter()->unique()->sortDesc()->values();

        $invoices = Invoice::when($tahun, fn($query) => $query->whereYear('issued_date', $tahun))
            ->when($request->q, function ($query) use ($request) {
            $query->where(fn($w) => $w->where('invoice_code', 'like', "%{$request->q}%")
                ->orWhere('orderer_name', 'like', "%{$request->q}%"));
        })
            ->when(in_array($request->jenis, ['flight', 'hotel'], true), function ($query) use ($request) {
                $query->whereHas('items', fn($i) => $i->where('type', $request->jenis));
            })
            ->when(in_array($request->status, ['lunas', 'belum'], true), fn($query) => $query->where('is_paid', $request->status === 'lunas'))
            ->withCount(['flightItems', 'extraItems', 'hotelItems'])
            ->with('items')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $invoices->getCollection()->each->syncFares();

        return view('invoices.index', compact('invoices', 'tahun', 'daftarTahun'));
    }

    /**
     * Buat invoice baru dari booking-booking yang dicentang di index.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'booking_ids'   => 'required|array|min:1',
            'booking_ids.*' => 'exists:bookings,id',
        ]);

        $bookings = Booking::with(['flights.origin', 'flights.destination', 'flights.maskapai', 'passengers'])
            ->whereIn('id', $data['booking_ids'])
            ->orderByRaw('FIELD(id, ' . implode(',', $data['booking_ids']) . ')') // urut sesuai urutan dicentang
            ->get();

        if ($bookings->contains(fn($b) => $b->invoiceItems()->exists())) {
            return back()->with('error', 'Ada booking yang sudah ditagih di invoice lain.');
        }
        if ($bookings->contains(fn($b) => !$b->isIdr())) {
            return back()->with('error', 'Hanya booking bermata uang IDR yang bisa dibuat invoice.');
        }

        $invoice = DB::transaction(function () use ($bookings) {
            $firstPassenger = $bookings->first()?->passengers->first();

            $invoice = Invoice::create([
                'issued_date'   => now(),
                'orderer_name'  => $firstPassenger->name ?? '-',
            ]);

            foreach ($bookings as $i => $booking) {
                $this->addFlightItem($invoice, $booking, $i);
            }

            return $invoice;
        });

        return redirect()->route('travel.invoices.edit', $invoice)
            ->with('success', 'Invoice berhasil dibuat dari ' . $bookings->count() . ' booking. Silakan lengkapi biaya tambahan jika ada.');
    }

    /**
     * Form: tambah biaya tambahan, isi data bank & penandatangan.
     */
    public function edit(Invoice $invoice)
    {
        $invoice->syncFares();

        $bookings = Booking::with(['passengers', 'flights.origin', 'flights.destination'])
            ->whereDoesntHave('invoiceItems')
            ->latest()
            ->get()
            ->filter->isIdr();

        $existingHotelsJson = json_encode(
            $invoice->hotelItems->map(fn($h) => [
                'guest_name'     => $h->passenger_name,
                'hotel_name'     => $h->hotel_name,
                'hotel_location' => $h->hotel_location,
                'checkin_date'   => optional($h->checkin_date)->format('Y-m-d'),
                'checkout_date'  => optional($h->checkout_date)->format('Y-m-d'),
                'amount'         => $h->amount,
            ])->values()
        );

        return view('invoices.form', compact('invoice', 'existingHotelsJson', 'bookings'));
    }

    /**
     * Simpan biaya tambahan + data pembayaran, buat kode invoice.
     */
    public function update(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'orderer_name'  => 'required|string|max:150',
            'invoice_code' => 'nullable|string|max:50',
            'orderer_address' => 'nullable|string|max:150',
            'orderer_phone'        => 'nullable|string|max:30',
            'bank_name'            => 'nullable|string|max:100',
            'bank_account_number'  => 'nullable|string|max:50',
            'bank_account_holder'  => 'nullable|string|max:100',
            'signer_name'          => 'nullable|string|max:100',
            'notes'                => 'nullable|string|max:255',

            'add_booking_ids'        => 'nullable|array',
            'add_booking_ids.*'      => 'distinct|exists:bookings,id',
            'remove_item_ids'        => 'nullable|array',
            'remove_item_ids.*'      => 'integer',

            'extras'                 => 'nullable|array',
            'extras.*.label'         => 'required_with:extras|string|max:150',
            'extras.*.amount'        => 'required_with:extras|numeric', // boleh negatif

            'hotels'                   => 'nullable|array',
            'hotels.*.guest_name'      => 'required_with:hotels|string|max:100',
            'hotels.*.hotel_name'      => 'required_with:hotels|string|max:150',
            'hotels.*.hotel_location'  => 'nullable|string|max:150',
            'hotels.*.checkin_date'    => 'required_with:hotels|date',
            'hotels.*.checkout_date'   => 'nullable|date|after_or_equal:hotels.*.checkin_date',
            'hotels.*.amount'          => 'required_with:hotels|numeric',
        ]);

        // hanya diperiksa saat kode diubah, agar invoice lama tetap bisa disimpan
        if (!empty($data['invoice_code']) && $data['invoice_code'] !== $invoice->invoice_code) {
            $request->validate(
                ['invoice_code' => 'unique:invoices,invoice_code'],
                ['invoice_code.unique' => 'Kode invoice sudah dipakai.']
            );
        }

        DB::transaction(function () use ($invoice, $data) {
            $invoice->update([
                'orderer_name'        => $data['orderer_name'],
                'invoice_code'        => $data['invoice_code'] ?: $invoice->invoice_code,
                'orderer_address'     => $data['orderer_address'] ?? null,
                'orderer_phone'       => $data['orderer_phone'] ?? null,
                'bank_name'           => $data['bank_name'] ?? null,
                'bank_account_number' => $data['bank_account_number'] ?? null,
                'bank_account_holder' => $data['bank_account_holder'] ?? null,
                'signer_name'         => $data['signer_name'] ?? null,
                'notes'               => $data['notes'] ?? null,
            ]);

            // ganti seluruh item 'extra' dengan yang baru dikirim
            $invoice->extraItems()->delete();
            $invoice->hotelItems()->delete();

            // hanya item tiket milik invoice ini yang bisa dilepas
            $invoice->flightItems()->whereIn('id', $data['remove_item_ids'] ?? [])->delete();

            $next = (int) $invoice->flightItems()->max('sort_order') + 1;
            $newBookings = Booking::with(['flights.origin', 'flights.destination', 'flights.maskapai', 'passengers'])
                ->whereIn('id', $data['add_booking_ids'] ?? [])
                ->whereDoesntHave('invoiceItems')
                ->get()
                ->filter->isIdr();
            foreach ($newBookings as $booking) {
                $this->addFlightItem($invoice, $booking, $next++);
            }

            $baseSort = $invoice->flightItems()->count();

            foreach (($data['hotels'] ?? []) as $i => $hotel) {
                InvoiceItem::create([
                    'invoice_id'      => $invoice->id,
                    'type'            => 'hotel',
                    'passenger_name'  => $hotel['guest_name'],
                    'hotel_name'      => $hotel['hotel_name'],
                    'hotel_location'  => $hotel['hotel_location'] ?? null,
                    'checkin_date'    => $hotel['checkin_date'],
                    'checkout_date'   => $hotel['checkout_date'] ?? $hotel['checkin_date'],
                    'amount'          => $hotel['amount'],
                    'sort_order'      => $baseSort + $i,
                ]);
            }

            $flightAndHotelCount = $baseSort + count($data['hotels'] ?? []);
            foreach (($data['extras'] ?? []) as $i => $extra) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'type'       => 'extra',
                    'label'      => $extra['label'],
                    'amount'     => $extra['amount'],
                    'sort_order' => $flightAndHotelCount + $i,
                ]);
            }

            if (!$invoice->invoice_code) {
                $invoice->update(['invoice_code' => $this->generateInvoiceCode($invoice)]);
            }
        });

        $showUrl = route('travel.invoices.show', $invoice);

        // permintaan dari fetch: balas JSON, tab baru yang akan membuka invoice
        if ($request->expectsJson()) {
            return response()->json(['redirect' => $showUrl]);
        }

        // fallback (misalnya JS mati): perilaku lama
        return redirect()->to($showUrl)->with('success', 'Invoice berhasil disimpan.');
    }

    /**
     * Tampilkan / unduh PDF invoice.
     */
    public function show(Invoice $invoice)
    {
        $invoice->syncFares();

        if (!$invoice->invoice_code) {
            $invoice->update(['invoice_code' => $this->generateInvoiceCode($invoice)]);
        }

        $view   = $invoice->is_paid ? 'invoices.pdf-lunas' : 'invoices.pdf';
        $prefix = $invoice->is_paid ? 'invoice-lunas-' : 'invoice-';

        $pdf = Pdf::loadView($view, compact('invoice'))->setPaper('a4', 'portrait');

        return $pdf->stream($prefix . $invoice->invoice_code . '.pdf');
    }

    public function markPaid(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'paid_at'        => 'required|date|before_or_equal:today',
            'payment_method' => 'required|string|max:100',
        ]);

        $invoice->syncFares(); // harga terbaru dikunci saat lunas
        $invoice->update($data + ['is_paid' => true]);

        return back()->with('success', 'Invoice ditandai lunas.');
    }

    public function markPaidBulk(Request $request)
    {
        $data = $request->validate([
            'ids'            => 'required|array|min:1',
            'ids.*'          => 'integer|exists:invoices,id',
            'paid_at'        => 'required|date|before_or_equal:today',
            'payment_method' => 'required|string|max:100',
        ]);

        $jumlah = DB::transaction(function () use ($data) {
            $invoices = Invoice::whereIn('id', $data['ids'])->where('is_paid', false)->get();
            foreach ($invoices as $invoice) {
                $invoice->syncFares(); // harga terbaru dikunci saat lunas
                $invoice->update([
                    'is_paid'        => true,
                    'paid_at'        => $data['paid_at'],
                    'payment_method' => $data['payment_method'],
                ]);
            }

            return $invoices->count();
        });

        return back()->with('success', $jumlah . ' invoice ditandai lunas.');
    }

    public function markUnpaid(Invoice $invoice)
    {
        $invoice->update(['is_paid' => false, 'paid_at' => null, 'payment_method' => null]);

        return back()->with('success', 'Status lunas dibatalkan.');
    }

    /**
     * Hapus invoice beserta seluruh item-nya (cascade lewat foreign key).
     */
    public function destroy(Invoice $invoice)
    {
        $invoice->delete();

        return back()->with('success', 'Invoice berhasil dihapus.');
    }

    private function addFlightItem(Invoice $invoice, Booking $booking, int $sort): void
    {
        $passengers = $booking->passengers;
        $passengerLabel = $passengers->first()->name ?? '-';
        if ($passengers->count() > 1) {
            $passengerLabel .= ' +' . ($passengers->count() - 1) . ' lainnya';
        }

        $legs = $booking->flights->map(function ($f) {
            return ($f->origin->code_iata ?? '') . '-' . ($f->destination->code_iata ?? '');
        })->implode(' / ');

        $dates = $booking->flights->pluck('departure_date')->unique()
            ->map(fn($d) => $d->translatedFormat('d M Y'))->implode(' / ');

        $maskapaiNames = $booking->flights->pluck('maskapai.name')->filter()->unique()->implode(' / ');

        InvoiceItem::create([
            'invoice_id'       => $invoice->id,
            'booking_id'       => $booking->id,
            'type'             => 'flight',
            'passenger_name'   => $passengerLabel,
            'maskapai_name'    => $maskapaiNames ?: '-',
            'route_text'       => $legs ?: '-',
            'flight_date_text' => $dates ?: '-',
            'amount'           => $booking->total_fare,
            'sort_order'       => $sort,
        ]);
    }

    /**
     * P + tanggal invoice (Ymd) + inisial nama pemesan.
     */
    private function generateInvoiceCode(Invoice $invoice): string
    {
        $date = $invoice->issued_date->format('Ymd');
        $initials = 'XX';

        if ($invoice->orderer_name && trim($invoice->orderer_name) !== '-') {
            $parts = preg_split('/\s+/', trim($invoice->orderer_name));
            $initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1));
        }

        // P = ada tiket pesawat, H = hotel-only (tanpa tiket sama sekali)
        $prefix = $invoice->flightItems()->exists() ? 'P' : 'H';

        $base = $prefix . $date . $initials;
        $code = $base;
        for ($n = 2; Invoice::where('invoice_code', $code)->whereKeyNot($invoice->id)->exists(); $n++) {
            $code = "{$base}-{$n}";
        }

        return $code;
    }

    /**
     * Buat invoice hotel baru (kosong, input manual — tanpa sumber booking).
     */
    public function createHotel(Request $request)
    {
        $data = $request->validate([
            'orderer_name' => 'required|string|max:100',
        ]);

        $invoice = Invoice::create([
            'issued_date'  => now(),
            'orderer_name' => $data['orderer_name'],
        ]);

        return redirect()->route('travel.invoices.edit', $invoice)
            ->with('success', 'Invoice hotel berhasil dibuat. Silakan lengkapi data hotel di bawah.');
    }
}
