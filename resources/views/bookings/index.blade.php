@extends('layouts.app')

@section('title', 'Daftar E-Ticket')

@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="section-title mb-0"><i class="bi bi-ticket-perforated-fill me-2"></i>Daftar E-Ticket</h4>
    <div class="d-flex gap-2">
        <button type="button" id="btnBuatInvoice" class="btn btn-outline-primary" disabled>
            <i class="bi bi-receipt me-1"></i>Buat Invoice (<span id="checkedCount">0</span>)
        </button>
        <a href="{{ route('travel.bookings.create') }}" class="btn btn-success">
            <i class="bi bi-plus-lg me-1"></i>Buat E-Ticket Baru
        </a>
    </div>
</div>

<form id="invoiceForm" action="{{ route('travel.invoices.store') }}" method="POST" style="display:none;">
    @csrf
    <div id="invoiceFormInputs"></div>
</form>

<div class="card card-section mb-3">
    <div class="card-body">
        <form method="GET" id="filterForm" class="row g-2">
            <div class="col-md-7">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" id="searchInput" value="{{ request('q') }}"
                        class="form-control" autocomplete="off"
                        placeholder="Cari berdasarkan PNR atau nama penumpang...">
                </div>
            </div>
            <div class="col-md-2">
                    <select name="tahun" id="tahunSelect" class="form-select" aria-label="Tahun terbit">
                        <option value="">Semua tahun</option>
                        @foreach ($daftarTahun as $y)
                            <option value="{{ $y }}" @selected($tahun === (int) $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-white">Tampilkan</span>
                    <select name="per_page" id="perPageSelect" class="form-select">
                        @foreach ([10, 25, 50, 100] as $n)
                        <option value="{{ $n }}" @selected((int) request('per_page', 10)===$n)>
                            {{ $n }}
                        </option>
                        @endforeach
                    </select>
                    <span class="input-group-text bg-white">baris</span>
                </div>
            </div>
        </form>
    </div>
</div>

<div id="bookingList">
    <div class="card card-section">
        <div class="card-body p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:1%;"><input type="checkbox" id="checkAll"></th>
                        <th>PNR</th>
                        <th>Nama Penumpang</th>
                        <th>Tanggal Terbit</th>
                        <th>Tanggal Berangkat</th>
                        <th>Jumlah Penerbangan</th>
                        <th>Jumlah Penumpang</th>
                        <th>Total Fare</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                    <tr>
                        <td>
                            <input type="checkbox" class="booking-checkbox" value="{{ $booking->id }}" @disabled($booking->invoice_items_count || !$booking->isIdr())>
                        </td>
                        <td><span class="badge bg-primary">{{ $booking->pnr }}</span>
                            @if ($booking->invoice_items_count) <span class="badge text-bg-secondary">Sudah ditagih</span> @endif</td>
                        <td>{{ $booking->passengers->first()->name ?? '-' }}</td>
                        <td>{{ $booking->issued_date->translatedFormat('d M Y') }}</td>
                        <td>{{ $booking->flights->first()->departure_date->format('d-m-Y') }}</td>
                        <td>{{ $booking->flights_count }}</td>
                        <td>{{ $booking->passengers_count }}</td>
                        <td>{{ $booking->currency }} {{ number_format($booking->total_fare, 0, ',', '.') }}</td>
                        <td class="text-end">
                            @if ($booking->lion_air_tracking_url)
                            <a href="{{ $booking->lion_air_tracking_url }}" target="_blank"
                                class="btn btn-sm btn-outline-info" title="Cek Status Booking Lion Air">
                                <i class="bi bi-airplane-engines"></i>
                            </a>
                            @endif

                            @if ($booking->garuda_tracking_url)
                            <a href="{{ $booking->garuda_tracking_url }}" target="_blank"
                                class="btn btn-sm btn-outline-success"
                                title="Cek Status Booking Garuda Indonesia">
                                <i class="bi bi-airplane-engines"></i>
                            </a>
                            @endif

                            <a href="{{ route('travel.bookings.pdf', $booking) }}" target="_blank"
                                class="btn btn-sm btn-outline-danger" title="Cetak PDF">
                                <i class="bi bi-file-earmark-pdf"></i>
                            </a>

                            <a href="{{ route('travel.bookings.pdf', $booking) }}" download
                                class="btn btn-sm btn-outline-dark" title="Download PDF">
                                <i class="bi bi-download"></i>
                            </a>

                            <form action="{{ route('travel.bookings.duplicate', $booking) }}" method="POST"
                                class="d-inline"
                                onsubmit="return confirm('Duplikat e-ticket dengan PNR {{ $booking->pnr }}? Data penerbangan &amp; penumpang akan disalin ke draft baru.');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Duplikat">
                                    <i class="bi bi-files"></i>
                                </button>
                            </form>

                            <a href="{{ route('travel.bookings.edit', $booking) }}"
                                class="btn btn-sm btn-outline-primary" title="Edit">
                                <i class="bi bi-pencil-square"></i>
                            </a>

                            <form action="{{ route('travel.bookings.destroy', $booking) }}" method="POST"
                                class="d-inline"
                                onsubmit="return confirm('Hapus e-ticket dengan PNR {{ $booking->pnr }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Hapus">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Belum ada data e-ticket.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookings->hasPages())
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">
                Menampilkan {{ $bookings->firstItem() }}–{{ $bookings->lastItem() }}
                dari {{ $bookings->total() }} data
            </small>
            {{ $bookings->links() }}
        </div>
        @endif
    </div>
</div>

@endsection

@push('scripts')
<script>
    const btnInvoice = document.getElementById('btnBuatInvoice');
    const countLabel = document.getElementById('checkedCount');
    const filterForm = document.getElementById('filterForm');
    const searchInput = document.getElementById('searchInput');
    const perPageSelect = document.getElementById('perPageSelect');
    const listWrap = document.getElementById('bookingList');

    function updateInvoiceButton() {
        const checked = document.querySelectorAll('.booking-checkbox:checked');
        countLabel.textContent = checked.length;
        btnInvoice.disabled = checked.length === 0;
    }

    // Delegasi event, jadi tetap jalan setelah tabel diganti hasil pencarian
    document.addEventListener('change', function(e) {
        if (e.target.id === 'checkAll') {
            document.querySelectorAll('.booking-checkbox:not(:disabled)').forEach(cb => cb.checked = e.target.checked);
            updateInvoiceButton();
        } else if (e.target.classList.contains('booking-checkbox')) {
            updateInvoiceButton();
        }
    });

    btnInvoice.addEventListener('click', function() {
        const checked = document.querySelectorAll('.booking-checkbox:checked');
        const container = document.getElementById('invoiceFormInputs');
        container.innerHTML = '';
        checked.forEach(cb => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'booking_ids[]';
            input.value = cb.value;
            container.appendChild(input);
        });
        document.getElementById('invoiceForm').submit();
    });

    // ===== Live search + per page (tanpa reload halaman) =====
    let debounceTimer;
    let currentRequest = 0;

    async function loadList() {
        const params = new URLSearchParams(new FormData(filterForm));
        if (!params.get('q')) params.delete('q');
        const url = `${window.location.pathname}?${params.toString()}`;
        const reqId = ++currentRequest;

        listWrap.style.opacity = '.5';
        try {
            const res = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const html = await res.text();
            if (reqId !== currentRequest) return; // abaikan respons lama

            const doc = new DOMParser().parseFromString(html, 'text/html');
            const fresh = doc.getElementById('bookingList');
            if (fresh) listWrap.innerHTML = fresh.innerHTML;

            history.replaceState(null, '', url);
            updateInvoiceButton();
        } catch (err) {
            console.error(err);
        } finally {
            if (reqId === currentRequest) listWrap.style.opacity = '';
        }
    }

    searchInput.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(loadList, 400);
    });

    perPageSelect.addEventListener('change', loadList);
    document.getElementById('tahunSelect').addEventListener('change', loadList);

    filterForm.addEventListener('submit', function(e) {
        e.preventDefault();
        clearTimeout(debounceTimer);
        loadList();
    });
</script>
@endpush