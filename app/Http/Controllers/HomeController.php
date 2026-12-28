<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Flight;
use App\Models\Invoice;
use App\Models\Penerbangan;

class HomeController extends Controller
{
    public function index()
    {
        $upcoming = Flight::whereDate('departure_date', '>=', today());

        return view('dashboard', [
            'stats' => [
                ['Total booking', Booking::count(), 'bi-journal-text', 'travel.bookings.index'],
                ['Invoice belum lunas', Invoice::where('is_paid', false)->count(), 'bi-receipt', 'travel.invoices.index'],
                ['Penerbangan akan datang', (clone $upcoming)->count(), 'bi-airplane', 'travel.calendar.index'],
                ['Jadwal tersimpan', Penerbangan::count(), 'bi-ticket-perforated', 'travel.penerbangan.index'],
            ],
            'flights' => $upcoming->with('booking')->orderBy('departure_date')->orderBy('dep_time')->limit(8)->get(),
        ]);
    }
}
