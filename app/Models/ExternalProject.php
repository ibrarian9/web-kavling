<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'client_name',
        'client_phone',
        'location',
        'contract_value',
        'status',
        'start_date',
        'end_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'contract_value' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(ExternalProjectMaterial::class);
    }

    public function workerWages(): HasMany
    {
        return $this->hasMany(ExternalProjectWorkerWage::class);
    }

    public function getTotalMaterialCostAttribute(): float
    {
        if (array_key_exists('materials_sum_total_price', $this->attributes)) {
            return (float) ($this->attributes['materials_sum_total_price'] ?? 0);
        }

        if ($this->relationLoaded('materials')) {
            return (float) $this->materials->sum('total_price');
        }

        return (float) $this->materials()->sum('total_price');
    }

    public function getTotalWageCostAttribute(): float
    {
        if (array_key_exists('worker_wages_sum_amount', $this->attributes)) {
            return (float) ($this->attributes['worker_wages_sum_amount'] ?? 0);
        }

        if ($this->relationLoaded('workerWages')) {
            return (float) $this->workerWages->sum('amount');
        }

        return (float) $this->workerWages()->sum('amount');
    }

    public function getTotalExpensesAttribute(): float
    {
        return $this->total_material_cost + $this->total_wage_cost;
    }

    public function getMarginOrBalanceAttribute(): float
    {
        return (float) $this->contract_value - $this->total_expenses;
    }
}
