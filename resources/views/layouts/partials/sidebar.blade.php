@php
    // Helper kecil: hindari error jika route belum dibuat di iterasi berikutnya
    $ktRoute = fn($name, $fallback = '#') => \Illuminate\Support\Facades\Route::has($name) ? route($name) : $fallback;
    $ktActive = fn(...$patterns) => request()->routeIs(...$patterns) ? 'active' : '';
@endphp

<div class="offcanvas-lg offcanvas-start kt-sidebar" tabindex="-1" id="ktSidebar" aria-labelledby="ktSidebarLabel">

    <div class="offcanvas-header d-lg-none border-bottom border-secondary-subtle">
        <h6 class="offcanvas-title text-white m-0" id="ktSidebarLabel">Menu Travel</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#ktSidebar"
            aria-label="Tutup"></button>
    </div>

    <div class="offcanvas-body d-flex flex-column p-0">

        <nav class="kt-sidebar-nav flex-grow-1">

            <div class="kt-nav-section">Menu Utama</div>

            <a href="{{ $ktRoute('travel.home') }}" class="kt-nav-link {{ $ktActive('travel.home') }}">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>

            <a href="{{ $ktRoute('travel.penerbangan.index') }}"
                class="kt-nav-link {{ $ktActive('travel.penerbangan.*') }}">
                <i class="bi bi-ticket-perforated"></i><span>Daftar Penerbangan</span>
            </a>

            <a href="{{ $ktRoute('travel.bookings.index') }}"
                class="kt-nav-link {{ $ktActive('travel.bookings.*') }}">
                <i class="bi bi-journal-text"></i><span>Daftar Booking</span>
            </a>

            <a href="{{ $ktRoute('travel.invoices.index') }}"
                class="kt-nav-link {{ $ktActive('travel.invoices.*') }}">
                <i class="bi bi-journal-text"></i><span>Daftar Invoices</span>
            </a>

            <a href="{{ $ktRoute('travel.piutang.index') }}" class="kt-nav-link {{ $ktActive('travel.piutang.*') }}"><i class="bi bi-cash-stack"></i><span>Daftar Piutang</span></a>

            <a href="{{ $ktRoute('travel.calendar.index') }}"
                class="kt-nav-link {{ $ktActive('travel.calendar.index') }}">
                <i class="bi bi-calendar-range"></i><span>Kalender</span>
            </a>


            <div class="kt-nav-section">Master Data</div>

            <a href="{{ $ktRoute('travel.maskapai.index') }}"
                class="kt-nav-link {{ $ktActive('travel.maskapai.*') }}">
                <i class="bi bi-airplane"></i><span>Data Maskapai</span>
            </a>

            <a href="{{ $ktRoute('travel.wilayah.index') }}" class="kt-nav-link {{ $ktActive('travel.wilayah.*') }}">
                <i class="bi bi-geo-alt"></i><span>Data Wilayah</span>
            </a>

        </nav>

        <div class="kt-sidebar-footer">
            <span class="kt-nav-link disabled" aria-disabled="true"><i class="bi bi-grid-3x3-gap"></i><span>Semua Modul</span><small class="kt-soon">Segera hadir</small></span>
        </div>

    </div>
</div>
