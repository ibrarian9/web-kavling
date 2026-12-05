<?php

namespace App\Models;

use App\Services\LetterNumberService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class WorkerUnitPayroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'worker_id',
        'project_id',
        'unit_id',
        'spk_number',
        'agreed_salary',
        'paid_amount',
        'payment_frequency',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'agreed_salary' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $payroll) {
            if (empty($payroll->spk_number) && Schema::hasColumn('worker_unit_payrolls', 'spk_number')) {
                $payroll->spk_number = LetterNumberService::generate(
                    LetterNumberService::CODE_SPK,
                    $payroll->created_at ?? now()
                );
            }
        });
    }

    public function getEffectiveSpkNumberAttribute(): string
    {
        if (!empty($this->spk_number)) {
            return (string) $this->spk_number;
        }

        $projectName = (string) ($this->project?->name ?? 'PRJ');
        $projectCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $projectName), 0, 4));
        $unitCode = strtoupper((string) ($this->unit?->code ?? 'UNIT'));

        return 'SPK/APA/' . $projectCode . '/' . $unitCode . '/' . date('Y/m', strtotime((string) ($this->created_at ?? now()))) . '/' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(WorkerSalaryPayment::class);
    }

    public function salaryPayments(): HasMany
    {
        return $this->hasMany(WorkerSalaryPayment::class);
    }

    public function getRemainingSalaryAttribute(): float
    {
        return max(0, (float)$this->agreed_salary - (float)$this->paid_amount);
    }

    public function getProgressPercentageAttribute(): float
    {
        if ((float)$this->agreed_salary <= 0) {
            return 0;
        }
        return min(100, round(((float)$this->paid_amount / (float)$this->agreed_salary) * 100, 1));
    }
}
