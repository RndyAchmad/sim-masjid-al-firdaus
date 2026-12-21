<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ZakatTransaction extends Model
{
    use HasFactory;

    protected $table = 'zakat_transactions';

    protected $fillable = [
        'zakat_registration_id',
        'person_name',
        'fitrah_rice_kg',
        'fitrah_cash_amount',
        'mal_cash_amount',
        'mal_type',
        'mal_asset_amount',
        'infaq_cash_amount',
        'fidyah_days',
        'fidyah_cash_amount',
    ];

    protected function casts(): array
    {
        return [
            'fitrah_rice_kg' => 'decimal:2',
            'fitrah_cash_amount' => 'integer',
            'mal_cash_amount' => 'integer',
            'mal_asset_amount' => 'integer',
            'infaq_cash_amount' => 'integer',
            'fidyah_days' => 'integer',
            'fidyah_cash_amount' => 'integer',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(ZakatRegistration::class, 'zakat_registration_id');
    }

    public function getTotalCashAmountAttribute(): int
    {
        return (int) $this->fitrah_cash_amount
            + (int) $this->mal_cash_amount
            + (int) $this->infaq_cash_amount
            + (int) $this->fidyah_cash_amount;
    }
}