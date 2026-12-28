@extends('layouts.app')

@section('title', 'Dashboard - Kosikas Travel')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 m-0">Dashboard</h1>
        <a href="{{ route('travel.bookings.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat booking</a>
    </div>

    <div class="row g-3 mb-3">
        @foreach ($stats as [$label, $value, $icon, $route])
            <div class="col-6 col-xl-3">
                <a href="{{ route($route) }}" class="card h-100 text-decoration-none">
                    <div class="card-body">
                        <i class="bi {{ $icon }} fs-4 text-primary"></i>
                        <div class="fs-3 fw-semibold text-body">{{ $value }}</div>
                        <div class="small text-secondary">{{ $label }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header py-3">Keberangkatan terdekat</div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 text-nowrap">
                <thead><tr><th>Tanggal</th><th>Jam</th><th>Penerbangan</th><th>PNR</th><th></th></tr></thead>
                <tbody>
                    @forelse ($flights as $flight)
                        <tr>
                            <td>{{ $flight->departure_date?->format('d/m/Y') }}</td>
                            <td>{{ \Illuminate\Support\Str::substr($flight->dep_time, 0, 5) }}</td>
                            <td>{{ $flight->flight_no }}</td>
                            <td>{{ $flight->booking?->pnr }}</td>
                            <td class="text-end">
                                @if ($flight->booking)
                                    <a href="{{ route('travel.bookings.edit', $flight->booking) }}" class="btn btn-sm btn-outline-primary">Buka booking</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada keberangkatan mendatang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
