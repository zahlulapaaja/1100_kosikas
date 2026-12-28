@extends('layouts.app')

@section('title', 'Daftar Piutang - Kosikas Travel')

@push('styles')
    <style>
        .pt-hero{background:linear-gradient(120deg,#08579F,#0A6FD1);color:#fff;border-radius:1rem;padding:1.5rem}
        .pt-total{font-size:clamp(1.7rem,6vw,2.7rem);font-weight:700;line-height:1.2}
        .pt-bar{display:flex;height:12px;border-radius:99px;overflow:hidden;background:rgba(255,255,255,.25);gap:2px}
        .pt-age{width:100%;text-align:left;background:#fff;border:1px solid var(--kt-line);border-left:5px solid var(--c);border-radius:.8rem;padding:.8rem 1rem;height:100%}
        .pt-age[aria-pressed="true"]{outline:2px solid var(--c);background:#F8FAFC}
        .pt-rank{height:8px;border-radius:99px;background:var(--kt-orange)}
    </style>
@endpush

@section('content')
    @php($rp = fn($n) => 'Rp ' . number_format($n, 0, ',', '.'))

    <div class="pt-hero mb-3">
        <div>Total piutang belum lunas</div>
        <div class="pt-total">{{ $rp($total) }}</div>
        <div class="mb-3">{{ $piutang->count() }} invoice, per {{ now()->translatedFormat('d M Y') }}</div>
        <div class="pt-bar" aria-hidden="true">
            @foreach ($ringkas as $r)
                <div style="width:{{ $r['persen'] }}%;background:{{ $r['warna'] }}"></div>
            @endforeach
        </div>
    </div>

    <div class="row g-2 mb-3">
        @foreach ($ringkas as $key => $r)
            <div class="col-6 col-xl-3">
                <button type="button" class="pt-age" style="--c:{{ $r['warna'] }}" data-umur="{{ $key }}" aria-pressed="false">
                    <div class="small text-secondary">{{ $r['label'] }}</div>
                    <div class="fw-semibold fs-5">{{ $rp($r['nilai']) }}</div>
                    <div class="small text-secondary">{{ $r['jumlah'] }} invoice</div>
                </button>
            </div>
        @endforeach
    </div>

    @if ($teratas->isNotEmpty())
        <div class="card mb-3">
            <div class="card-header py-3">Pemesan dengan piutang terbesar</div>
            <div class="card-body">
                @foreach ($teratas as $t)
                    <div class="d-flex justify-content-between gap-2">
                        <span>{{ $t['nama'] }} <small class="text-secondary">({{ $t['jumlah'] }} invoice)</small></span>
                        <strong class="text-nowrap">{{ $rp($t['nilai']) }}</strong>
                    </div>
                    <div class="pt-rank mb-3" style="width:{{ max(2, $t['nilai'] / $teratas[0]['nilai'] * 100) }}%"></div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header py-3 d-flex flex-wrap gap-2">
            <button type="button" id="bulkBtn" class="btn btn-success text-nowrap" data-bs-toggle="modal" data-bs-target="#paidModal" disabled>
                <i class="bi bi-check2-all me-1"></i>Tandai lunas (<span>0</span>)
            </button>
            <input type="search" id="cari" class="form-control flex-grow-1 w-auto" placeholder="Cari nama atau kode invoice" aria-label="Cari piutang">
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 text-nowrap">
                <thead><tr><th style="width:1%"><input type="checkbox" id="bayarAll" class="form-check-input" aria-label="Pilih semua"></th><th>Invoice</th><th>Pemesan</th><th>Umur</th><th class="text-end">Tagihan</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($piutang as $i)
                        <tr class="pt-row" data-umur="{{ $i->umur }}" data-cari="{{ mb_strtolower($i->orderer_name . ' ' . $i->invoice_code) }}">
                            <td><input type="checkbox" class="form-check-input bayar-check" value="{{ $i->id }}" data-total="{{ $i->total }}" aria-label="Pilih invoice"></td>
                            <td><strong>{{ $i->invoice_code ?: 'Belum ada kode' }}</strong><br><small class="text-secondary">{{ $i->issued_date->translatedFormat('d M Y') }}</small></td>
                            <td>{{ $i->orderer_name ?: '-' }}<br><small class="text-secondary">{{ $i->orderer_phone ?: 'Tanpa nomor HP' }}</small></td>
                            <td><span class="badge" style="background:{{ $ringkas[$i->umur]['warna'] }}">{{ $i->hari }} hari</span></td>
                            <td class="text-end fw-semibold">{{ $rp($i->total) }}</td>
                            <td class="text-end">
                                @if ($i->wa)
                                    <a href="{{ $i->wa }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success" title="Ingatkan lewat WhatsApp"><i class="bi bi-whatsapp"></i></a>
                                @endif
                                <a href="{{ route('travel.invoices.show', $i) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="PDF invoice"><i class="bi bi-file-earmark-pdf"></i></a>
                                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#paidModal"
                                    data-action="{{ route('travel.invoices.paid', $i) }}">Tandai lunas</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-5"><i class="bi bi-check-circle fs-1 text-success d-block"></i>Semua invoice sudah lunas.</td></tr>
                    @endforelse
                    <tr id="kosong" class="d-none"><td colspan="6" class="text-center text-secondary py-4">Tidak ada yang cocok. Ubah pencarian atau klik lagi kotak umur.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    @include('invoices.paid-modal')
@endsection

@push('scripts')
    <script>
        (() => {
            let umur = '';
            const cari = document.getElementById('cari');
            const rows = [...document.querySelectorAll('.pt-row')];
            const filter = () => {
                let tampil = 0;
                rows.forEach(r => {
                    const ok = (!umur || r.dataset.umur === umur) && r.dataset.cari.includes(cari.value.toLowerCase());
                    r.classList.toggle('d-none', !ok);
                    if (ok) tampil++;
                });
                document.getElementById('kosong').classList.toggle('d-none', !rows.length || tampil > 0);
            };
            cari.addEventListener('input', filter);
            document.querySelectorAll('.pt-age').forEach(b => b.addEventListener('click', () => {
                umur = umur === b.dataset.umur ? '' : b.dataset.umur;
                document.querySelectorAll('.pt-age').forEach(x => x.setAttribute('aria-pressed', x.dataset.umur === umur));
                filter();
            }));
        })();
    </script>
@endpush
