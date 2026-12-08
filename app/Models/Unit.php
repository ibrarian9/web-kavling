<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Enums\UnitStatus;

class Unit extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'code',
        'category',
        'type',
        'land_width',
        'land_length',
        'land_area',
        'building_area',
        'floors_count',
        'specifications',
        'excess_land_area',
        'excess_cost',
        'hpp',
        'final_selling_price',
        'status',
        'created_by',
    ];

    protected $casts = [
        'land_width' => 'decimal:2',
        'land_length' => 'decimal:2',
        'land_area' => 'decimal:2',
        'building_area' => 'decimal:2',
        'floors_count' => 'integer',
        'excess_land_area' => 'decimal:2',
        'excess_cost' => 'decimal:2',
        'hpp' => 'decimal:2',
        'final_selling_price' => 'decimal:2',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(PriceProposal::class);
    }

    public function activeProposal(): HasOne
    {
        return $this->hasOne(PriceProposal::class)->whereIn('status', ['menunggu', 'disetujui'])->latestOfMany();
    }

    public function officialDocument(): HasOne
    {
        return $this->hasOne(OfficialDocument::class)->ofMany(['id' => 'max'], function ($query) {
            $query->whereNotExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('unit_refunds')
                    ->whereColumn('unit_refunds.official_document_id', 'official_documents.id');
            });
        });
    }

    public function officialDocuments(): HasMany
    {
        return $this->hasMany(OfficialDocument::class);
    }

    public function installment(): HasOne
    {
        return $this->hasOne(UnitInstallment::class)->where('status', '!=', 'dibatalkan')->latestOfMany();
    }

    public function installments(): HasMany
    {
        return $this->hasMany(UnitInstallment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(UnitRefund::class)->latest('refund_date')->latest('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(WorkerAssignment::class);
    }

    public function activeAssignments(): HasMany
    {
        return $this->hasMany(WorkerAssignment::class)->where('status', 'active');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function activeBooking(): HasOne
    {
        return $this->hasOne(Booking::class)->whereIn('status', ['active', 'converted'])->latestOfMany();
    }

    public function materialPurchases(): HasMany
    {
        return $this->hasMany(WeeklyMaterialPurchase::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(WorkerUnitPayroll::class);
    }

    public function getRealizedExpensesAttribute(): float
    {
        $materialCost = $this->relationLoaded('materialPurchases')
            ? (float) $this->materialPurchases->sum('total_price')
            : (float) $this->materialPurchases()->sum('total_price');

        $salaryCost = $this->relationLoaded('payrolls')
            ? (float) $this->payrolls->sum(function ($p) {
                return $p->relationLoaded('payments')
                    ? (float) $p->payments->sum('amount_paid')
                    : (float) $p->payments()->sum('amount_paid');
            })
            : (float) WorkerSalaryPayment::whereHas('payroll', fn($q) => $q->where('unit_id', $this->id))->sum('amount_paid');

        return $materialCost + $salaryCost;
    }

    public function getHasExpensesAttribute(): bool
    {
        $hasMatCount = array_key_exists('material_purchases_count', $this->attributes);
        $hasPayCount = array_key_exists('payrolls_count', $this->attributes);

        if ($hasMatCount && (int) $this->attributes['material_purchases_count'] > 0) {
            return true;
        }
        if ($hasPayCount && (int) $this->attributes['payrolls_count'] > 0) {
            return true;
        }
        if ($hasMatCount && $hasPayCount) {
            return false;
        }

        $materialsLoaded = $this->relationLoaded('materialPurchases');
        $payrollsLoaded = $this->relationLoaded('payrolls');

        if ($materialsLoaded && $this->materialPurchases->isNotEmpty()) {
            return true;
        }
        if ($payrollsLoaded && $this->payrolls->isNotEmpty()) {
            return true;
        }
        if ($materialsLoaded && $payrollsLoaded) {
            return false;
        }

        return (!$hasMatCount && !$materialsLoaded && $this->materialPurchases()->exists())
            || (!$hasPayCount && !$payrollsLoaded && $this->payrolls()->exists());
    }


    /**
     * Hitung otomatis kelebihan tanah dan rekomendasi HPP berbasis standar proyek
     */
    public function recalculateLandAndHpp(): void
    {
        if (!$this->project) {
            $this->load('project');
        }

        $project = $this->project;
        if (!$project) return;

        // Auto hitung luas jika belum terisi tapi width/length terisi
        if ($this->land_area <= 0 && $this->land_width > 0 && $this->land_length > 0) {
            $this->land_area = $this->land_width * $this->land_length;
        }

        $standardLand = $project->standard_land_area;
        $excessSqm = max(0, $this->land_area - $standardLand);
        $excessCost = $excessSqm * $project->excess_price_per_sqm;

        $this->excess_land_area = $excessSqm;
        $this->excess_cost = $excessCost;

        if (is_null($this->hpp)) {
            $this->hpp = $project->base_price + $excessCost;
        }
    }

    public function getBasePriceAttribute(): float
    {
        return (float) ($this->project?->base_price ?? 0);
    }

    public function getTotalPriceAttribute(): float
    {
        if ($this->hpp > 0) {
            return (float) $this->hpp;
        }
        return (float) ($this->base_price + (float)$this->excess_cost);
    }

    public function getIsSoldAttribute(): bool
    {
        return UnitStatus::isSold($this->status);
    }

    public function getIsAvailableAttribute(): bool
    {
        return UnitStatus::isAvailable($this->status);
    }

    public function getIsBookedAttribute(): bool
    {
        return UnitStatus::isBooked($this->status);
    }

    public function getStatusLabelAttribute(): string
    {
        return UnitStatus::label($this->status);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return UnitStatus::badgeClass($this->status);
    }

    public function getBuyerNameAttribute(): string
    {
        $docLoaded = $this->relationLoaded('officialDocument');
        if ($docLoaded && $this->officialDocument?->buyer_name) {
            return $this->officialDocument->buyer_name;
        }

        $activeBookingLoaded = $this->relationLoaded('activeBooking');
        if ($activeBookingLoaded && $this->activeBooking?->buyer_name) {
            return $this->activeBooking->buyer_name;
        }

        $bookingsLoaded = $this->relationLoaded('bookings');
        if ($bookingsLoaded) {
            $latest = $this->bookings->whereIn('status', ['active', 'converted'])->sortByDesc('id')->first();
            if ($latest?->buyer_name) {
                return $latest->buyer_name;
            }
        }

        if ($docLoaded && ($activeBookingLoaded || $bookingsLoaded)) {
            return 'Konsumen Pembeli';
        }

        $docName = $docLoaded ? null : $this->officialDocument()->value('buyer_name');
        if ($docName) {
            return $docName;
        }

        $activeName = $activeBookingLoaded ? null : $this->activeBooking()->value('buyer_name');
        if ($activeName) {
            return $activeName;
        }

        $latestName = $bookingsLoaded ? null : $this->bookings()->whereIn('status', ['active', 'converted'])->latest('id')->value('buyer_name');

        return $latestName ?? 'Konsumen Pembeli';
    }

    public function getBuyerPhoneAttribute(): ?string
    {
        $docLoaded = $this->relationLoaded('officialDocument');
        if ($docLoaded && $this->officialDocument?->buyer_contact) {
            return $this->officialDocument->buyer_contact;
        }

        $activeBookingLoaded = $this->relationLoaded('activeBooking');
        if ($activeBookingLoaded && $this->activeBooking?->buyer_phone) {
            return $this->activeBooking->buyer_phone;
        }

        $bookingsLoaded = $this->relationLoaded('bookings');
        if ($bookingsLoaded) {
            $latest = $this->bookings->whereIn('status', ['active', 'converted'])->sortByDesc('id')->first();
            if ($latest?->buyer_phone) {
                return $latest->buyer_phone;
            }
        }

        if ($docLoaded && ($activeBookingLoaded || $bookingsLoaded)) {
            return null;
        }

        $docContact = $docLoaded ? null : $this->officialDocument()->value('buyer_contact');
        if ($docContact) {
            return $docContact;
        }

        $activePhone = $activeBookingLoaded ? null : $this->activeBooking()->value('buyer_phone');
        if ($activePhone) {
            return $activePhone;
        }

        return $bookingsLoaded ? null : $this->bookings()->whereIn('status', ['active', 'converted'])->latest('id')->value('buyer_phone');
    }
}
