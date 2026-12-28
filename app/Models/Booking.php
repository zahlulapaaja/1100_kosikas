<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'agency_name',
        'agency_tagline',
        'pnr',
        'issued_date',
        'currency',
        'total_fare',
        'fare_note',
    ];

    protected $casts = [
        'issued_date' => 'date',
        'total_fare'  => 'decimal:2',
    ];

    public function invoiceItems()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function isIdr(): bool
    {
        return in_array(strtoupper(trim((string) $this->currency)), ['', 'IDR'], true);
    }

    public function flights()
    {
        return $this->hasMany(Flight::class)->orderBy('departure_date');
    }

    public function passengers()
    {
        return $this->hasMany(Passenger::class);
    }

    public function getLionAirTrackingUrlAttribute(): ?string
    {
        $flight = $this->flights->first();
        $passenger = $this->passengers->first();

        if (!$flight || !$passenger || !$flight->maskapai) {
            return null;
        }

        if ($flight->maskapai->group !== 'Lion Air Group') {
            return null;
        }

        $words     = preg_split('/\s+/', trim($passenger->name));
        $surname   = count($words) > 1 ? array_pop($words) : $words[0];
        $firstName = implode(' ', $words);

        return 'https://secure2.lionair.co.id/lionairpnr2/RetrieveBooking.aspx?' . http_build_query([
            'BookingReloc' => $this->pnr,
            'FirstName'    => $firstName,
            'Surname'      => $surname,
            'FlightNumber' => $flight->flight_no,
            'FlightDate'   => \Carbon\Carbon::parse($flight->departure_date)->format('dMY'), // 02Sep2026
        ]);
    }

    public function getGarudaTrackingUrlAttribute(): ?string
    {
        $flight = $this->flights->first();
        $passenger = $this->passengers->first();

        if (!$flight || !$passenger || !$flight->maskapai) {
            return null;
        }

        // Khusus Garuda Indonesia (GA), bukan anggota grup lain (mis. Citilink/QG)
        if (strtoupper($flight->maskapai->code_iata) !== 'GA') {
            return null;
        }

        // Pecah per spasi (abaikan spasi ganda), lastName = kata terakhir saja.
        // Nama 1 kata: dipakai apa adanya sebagai lastName.
        $nameParts = preg_split('/\s+/', trim($passenger->name), -1, PREG_SPLIT_NO_EMPTY);
        $surname   = end($nameParts);

        return 'https://www.garuda-indonesia.com/id/id/booking-details?' . http_build_query([
            'bookingCode' => $this->pnr,
            'lastName'    => $surname,
        ]);
    }
}
