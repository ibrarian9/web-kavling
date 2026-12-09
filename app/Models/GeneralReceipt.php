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
        'keluar' => 'Uang Dibayarkan Kepada (Pembayaran / Keluar)',
        'masuk' => 'Uang Diterima Dari (Penerimaan / Masuk)',
    ];

    public const PARTY_ROLES = [
        'pihak_kedua' => 'Pihak Kedua',
        'pihak_kesatu' => 'Pihak Kesatu',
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
        'party_role',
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
        'type' => 'keluar',
        'party_role' => 'pihak_kesatu',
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
        $cat = trim((string) $this->category);

        return self::CATEGORIES[$cat] ?? ($cat !== '' ? $cat : 'Pembayaran Umum');
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'keluar' ? 'Dibayarkan Kepada' : 'Sudah Terima Dari';
    }

    public function getPartyRoleLabelAttribute(): string
    {
        return 'Pihak Kesatu';
    }

    public function getCounterpartyRoleLabelAttribute(): string
    {
        return 'Pihak Kedua';
    }

    public function getSignerPartyHeadingAttribute(): string
    {
        return $this->type === 'masuk'
            ? 'Penerima Pembayaran,'
            : 'Pihak yang Membayar,';
    }

    public function getCounterpartyHeadingAttribute(): string
    {
        return $this->type === 'masuk'
            ? 'Pihak yang Membayar,'
            : 'Pihak Penerima,';
    }

    public function getCounterpartyRoleSubtitleAttribute(): string
    {
        return $this->type === 'masuk'
            ? 'Pembayar / Penyetor'
            : 'Penerima Pembayaran';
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
        $raw = strtolower(trim((string) $this->category));

        if ($raw === 'unit') {
            return 'penjualan_unit';
        }

        if ($raw === 'gaji' || preg_match('/\b(gaji|upah|komisi|tukang|pekerja|karyawan|staf|mandor|honor|bonus|thr)\b/i', $raw)) {
            return 'upah_pekerja';
        }

        if ($raw === 'operasional' || preg_match('/\b(operasional|material|vendor)\b/i', $raw)) {
            return 'operasional';
        }

        return 'lainnya';
    }
}

