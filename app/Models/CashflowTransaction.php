<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashflowTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'unit_id',
        'type',
        'category',
        'amount',
        'transaction_date',
        'description',
        'receipt_photo_path',
        'reference_type',
        'reference_id',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_date' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $trx) {
            if ($trx->unit_id === null && $trx->reference_type && $trx->reference_id) {
                $trx->unit_id = self::resolveUnitIdFromReference($trx->reference_type, (int) $trx->reference_id);
            }
        });
    }

    public static function resolveUnitIdFromReference(string $referenceType, int $referenceId): ?int
    {
        return match ($referenceType) {
            Unit::class => Unit::where('id', $referenceId)->value('id'),
            Booking::class => Booking::where('id', $referenceId)->value('unit_id'),
            UnitInstallment::class => UnitInstallment::where('id', $referenceId)->value('unit_id'),
            InstallmentPayment::class => InstallmentPayment::query()
                ->join('unit_installments', 'unit_installments.id', '=', 'installment_payments.unit_installment_id')
                ->where('installment_payments.id', $referenceId)
                ->value('unit_installments.unit_id'),
            WeeklyMaterialPurchase::class => WeeklyMaterialPurchase::where('id', $referenceId)->value('unit_id'),
            WorkerSalaryPayment::class => WorkerSalaryPayment::query()
                ->join('worker_unit_payrolls', 'worker_unit_payrolls.id', '=', 'worker_salary_payments.worker_unit_payroll_id')
                ->where('worker_salary_payments.id', $referenceId)
                ->value('worker_unit_payrolls.unit_id'),
            UnitCommission::class => UnitCommission::where('id', $referenceId)->value('unit_id'),
            UnitCommissionPayment::class => UnitCommissionPayment::query()
                ->join('unit_commissions', 'unit_commissions.id', '=', 'unit_commission_payments.unit_commission_id')
                ->where('unit_commission_payments.id', $referenceId)
                ->value('unit_commissions.unit_id'),
            ManualInvoice::class => ManualInvoice::where('id', $referenceId)->value('unit_id'),
            UnitRefund::class => UnitRefund::where('id', $referenceId)->value('unit_id'),
            default => null,
        };
    }

    public function scopeForUnit($query, Unit $unit)
    {
        return $query->where(function ($q) use ($unit) {
            $q->where('unit_id', $unit->id)
              ->orWhere(function ($legacy) use ($unit) {
                  $legacy->whereNull('unit_id')
                         ->where('description', 'like', '%' . $unit->code . '%');
              });
        });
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

    public const MODELS_WITH_RECEIPT_PHOTO = [
        Booking::class,
        CompanyDebtPayment::class,
        EmployeePayrollPayment::class,
        InstallmentPayment::class,
        ProjectPayment::class,
        ReceivablePayment::class,
        UnitCommission::class,
        UnitCommissionPayment::class,
        WeeklyMaterialPurchase::class,
        WorkerSalaryPayment::class,
    ];

    protected bool $referencePhotoResolved = false;

    protected ?string $resolvedReferencePhotoPath = null;

    /**
     * Batch-preload receipt_photo_path from referenced models to eliminate N+1 queries in lists.
     *
     * @param iterable<int, self> $transactions
     */
    public static function preloadReferenceReceiptPaths(iterable $transactions): void
    {
        $groupedIds = [];
        $pending = [];

        foreach ($transactions as $trx) {
            if (!$trx instanceof self || $trx->receipt_photo_path || $trx->referencePhotoResolved) {
                continue;
            }
            if (
                $trx->reference_type
                && $trx->reference_id
                && in_array($trx->reference_type, self::MODELS_WITH_RECEIPT_PHOTO, true)
                && class_exists($trx->reference_type)
            ) {
                $groupedIds[$trx->reference_type][] = (int) $trx->reference_id;
                $pending[] = $trx;
            } else {
                $trx->referencePhotoResolved = true;
                $trx->resolvedReferencePhotoPath = null;
            }
        }

        $photoMap = [];
        foreach ($groupedIds as $refClass => $ids) {
            $uniqueIds = array_values(array_unique($ids));
            if (empty($uniqueIds)) {
                continue;
            }
            try {
                $photoMap[$refClass] = $refClass::query()
                    ->whereIn('id', $uniqueIds)
                    ->pluck('receipt_photo_path', 'id')
                    ->all();
            } catch (\Throwable $e) {
                $photoMap[$refClass] = [];
            }
        }

        foreach ($pending as $trx) {
            $trx->referencePhotoResolved = true;
            $path = $photoMap[$trx->reference_type][(int) $trx->reference_id] ?? null;
            $trx->resolvedReferencePhotoPath = !empty($path) ? (string) $path : null;
        }
    }

    public function getReceiptPhotoUrlAttribute(): ?string
    {
        if ($this->receipt_photo_path) {
            return asset('storage/' . $this->receipt_photo_path);
        }

        if ($this->referencePhotoResolved) {
            return $this->resolvedReferencePhotoPath ? asset('storage/' . $this->resolvedReferencePhotoPath) : null;
        }

        $this->referencePhotoResolved = true;
        $this->resolvedReferencePhotoPath = null;

        if ($this->reference_type && $this->reference_id) {
            try {
                $refClass = $this->reference_type;
                if (class_exists($refClass)) {
                    $ref = $refClass::find($this->reference_id);
                    if ($ref && !empty($ref->receipt_photo_path)) {
                        $this->resolvedReferencePhotoPath = (string) $ref->receipt_photo_path;

                        return asset('storage/' . $this->resolvedReferencePhotoPath);
                    }
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }

        return null;
    }
}
