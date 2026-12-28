<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_code',
        'issued_date',
        'orderer_name',
        'orderer_address',
        'orderer_phone',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'signer_name',
        'notes',
        'is_paid',
        'paid_at',
        'payment_method',
    ];

    protected $casts = [
        'issued_date' => 'date',
        'is_paid' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    public function flightItems()
    {
        return $this->items()->where('type', 'flight');
    }

    public function hotelItems()
    {
        return $this->items()->where('type', 'hotel');
    }

    public function extraItems()
    {
        return $this->items()->where('type', 'extra');
    }

    /**
     * Samakan harga tiket dengan total_fare booking. Invoice lunas tidak diubah.
     */
    public function syncFares(): void
    {
        $this->load('items.booking');

        if ($this->is_paid) {
            return;
        }

        foreach ($this->items as $item) {
            if ($item->type === 'flight' && $item->booking && $item->amount != $item->booking->total_fare) {
                $item->update(['amount' => $item->booking->total_fare]);
            }
        }
    }

    public function getTotalAttribute()
    {
        return $this->items->sum('amount');
    }

    public function getSortedFlightItemsAttribute()
    {
        $monthMap = [
            'jan' => 1,
            'feb' => 2,
            'mar' => 3,
            'apr' => 4,
            'mei' => 5,
            'jun' => 6,
            'jul' => 7,
            'agu' => 8,
            'agt' => 8,
            'sep' => 9,
            'okt' => 10,
            'nov' => 11,
            'des' => 12,
        ];

        return $this->flightItems->sortBy(function ($item) use ($monthMap) {
            $firstDatePart = trim(explode('/', $item->flight_date_text ?? '')[0] ?? '');

            if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/u', $firstDatePart, $m)) {
                $day   = (int) $m[1];
                $month = $monthMap[mb_strtolower($m[2])] ?? null;
                $year  = (int) $m[3];

                if ($month) {
                    return sprintf('%04d-%02d-%02d', $year, $month, $day);
                }
            }

            return '9999-99-99';
        })->values();
    }

    public function getSortedHotelItemsAttribute()
    {
        return $this->hotelItems->sortBy(fn($item) => $item->checkin_date?->format('Y-m-d') ?? '9999-99-99')->values();
    }
}
