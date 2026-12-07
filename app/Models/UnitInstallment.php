<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitInstallment extends Model
{
    use HasFactory;

    protected $fillable = [
        'unit_id',
        'official_document_id',
        'total_price',
        'down_payment',
        'installment_count',
        'installment_amount',
        'start_date',
        'status',
    ];

    protected $casts = [
        'total_price' => 'decimal:2',
        'down_payment' => 'decimal:2',
        'installment_amount' => 'decimal:2',
        'start_date' => 'date',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function officialDocument(): BelongsTo
    {
        return $this->belongsTo(OfficialDocument::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InstallmentPayment::class);
    }

    public function getTotalPaidAttribute(): float
    {
        if (in_array($this->status, ['lunas', 'konversi_cash'])) {
            return (float) $this->total_price;
        }

        $paid = $this->relationLoaded('payments') 
            ? (float) $this->payments->sum('amount_paid') 
            : (float) $this->payments()->sum('amount_paid');

        return (float) $this->down_payment + $paid;
    }

    public function getRemainingBalanceAttribute(): float
    {
        if (in_array($this->status, ['lunas', 'konversi_cash', 'dibatalkan'])) {
            return 0.0;
        }

        return max(0, (float) $this->total_price - $this->total_paid);
    }

    public function getProgressPercentageAttribute(): float
    {
        if (in_array($this->status, ['lunas', 'konversi_cash'])) {
            return 100.0;
        }

        if ((float) $this->total_price <= 0) {
            return 0.0;
        }

        return min(100.0, round(((float) $this->total_paid / (float) $this->total_price) * 100, 1));
    }

    public function getBuyerNameAttribute(): string
    {
        $docLoaded = $this->relationLoaded('officialDocument');
        if ($docLoaded && $this->officialDocument?->buyer_name) {
            return $this->officialDocument->buyer_name;
        }

        $unitLoaded = $this->relationLoaded('unit');
        if ($unitLoaded && $this->unit) {
            return $this->unit->buyer_name;
        }

        if ($docLoaded && $unitLoaded) {
            return 'Konsumen Pembeli';
        }

        $docName = $docLoaded ? null : $this->officialDocument()->value('buyer_name');
        if ($docName) {
            return $docName;
        }

        $unitName = $unitLoaded ? null : $this->unit()->first()?->buyer_name;

        return $unitName ?? 'Konsumen Pembeli';
    }

    public function getBuyerPhoneAttribute(): ?string
    {
        $docLoaded = $this->relationLoaded('officialDocument');
        if ($docLoaded && $this->officialDocument?->buyer_contact) {
            return $this->officialDocument->buyer_contact;
        }

        $unitLoaded = $this->relationLoaded('unit');
        if ($unitLoaded && $this->unit) {
            return $this->unit->buyer_phone;
        }

        if ($docLoaded && $unitLoaded) {
            return null;
        }

        $docContact = $docLoaded ? null : $this->officialDocument()->value('buyer_contact');
        if ($docContact) {
            return $docContact;
        }

        return $unitLoaded ? null : $this->unit()->first()?->buyer_phone;
    }
}
