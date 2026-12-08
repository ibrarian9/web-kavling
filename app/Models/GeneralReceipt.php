<?php

namespace App\Models;

use App\Services\LetterNumberService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class GeneralReceipt extends Model
{
    use HasFactory;

    public const DEFAULT_COMPANY_NAME = 'PT. ATLANTIK PERKASA ABADI';
    public const DEFAULT_COMPANY_TAGLINE = 'DEVELOPER & GENERAL TRADING';

    public const CATEGORIES = [
        'unit' => 'Pembayaran Unit / Properti',
        'gaji' => 'Pembayaran Gaji / Upah / Komisi',
        'operasional' => 'Operasional / Material / Vendor',
        'lainnya' => 'Pembayaran Umum / Lainnya',
    ];

    public const TYPES = [
        'masuk' => 'Uang Diterima Dari (Masuk)',
        'keluar' => 'Uang Dibayarkan Kepada (Keluar)',
    ];

    public const PAYMENT_METHODS = [
        'Transfer Bank' => 'Transfer Bank',
        'Tunai / Cash' => 'Tunai / Cash',
        'Cek / Bilyet Giro' => 'Cek / Bilyet Giro',
        'QRIS' => 'QRIS',
    ];

    protected $fillable = [
        'uuid',
        'receipt_number',
        'category',
        'type',
        'receipt_date',
        'receipt_city',
        'party_name',
        'party_phone',
        'party_address',
        'project_id',
        'unit_id',
        'payment_for',
        'amount',
        'payment_method',
        'bank_name',
        'reference_no',
        'notes',
        'record_cashflow',
        'show_signature',
        'signer_name',
        'signer_position',
        'created_by',
    ];

    protected $attributes = [
        'show_signature' => false,
    ];

    protected $casts = [
        'receipt_date' => 'date',
        'amount' => 'decimal:2',
        'record_cashflow' => 'boolean',
        'show_signature' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $receipt) {
            if (empty($receipt->uuid)) {
                $receipt->uuid = (string) Str::uuid();
            }

            if (empty($receipt->receipt_number)) {
                $receipt->receipt_number = LetterNumberService::generate(
                    LetterNumberService::CODE_KWITANSI,
                    $receipt->receipt_date ?? now()
                );
            }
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

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'keluar' ? 'Dibayarkan Kepada' : 'Sudah Terima Dari';
    }

    public function getSignerShortTitleAttribute(): string
    {
        $pos = trim((string) $this->signer_position);
        if ($pos === '') {
            return 'Manajemen / Keuangan';
        }

        $cleaned = preg_replace('/\s+PT\.?\s+ATLANTIK\s+PERKASA\s+ABADI.*$/i', '', $pos);

        return trim((string) $cleaned) ?: $pos;
    }

    public function cashflowCategory(): string
    {
        return match ($this->category) {
            'unit' => 'penjualan_unit',
            'gaji' => 'upah_pekerja',
            'operasional' => 'operasional',
            default => 'lainnya',
        };
    }
}

