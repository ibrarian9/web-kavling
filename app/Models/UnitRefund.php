<?php

namespace App\Models;

use App\Enums\UnitStatus;
use App\Services\LetterNumberService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class UnitRefund extends Model
{
    use HasFactory;

    public const DEFAULT_COMPANY_NAME = 'PT. ATLANTIK PERKASA ABADI';
    public const DEFAULT_COMPANY_TAGLINE = 'DEVELOPER & GENERAL TRADING';

    public const REFUND_METHODS = [
        'Transfer Bank' => 'Transfer Bank',
        'Tunai / Cash' => 'Tunai / Cash',
    ];

    protected $fillable = [
        'uuid',
        'refund_number',
        'project_id',
        'unit_id',
        'booking_id',
        'official_document_id',
        'unit_installment_id',
        'previous_unit_status',
        'buyer_name',
        'buyer_nik',
        'buyer_phone',
        'buyer_address',
        'total_paid_amount',
        'deduction_amount',
        'refund_amount',
        'refund_date',
        'estimated_refund_date',
        'estimated_refund_note',
        'letter_city',
        'refund_method',
        'bank_name',
        'account_number',
        'account_holder',
        'reason',
        'notes',
        'record_cashflow',
        'signer_name',
        'signer_position',
        'signed_letter_path',
        'signed_letter_original_name',
        'signed_letter_uploaded_at',
        'signed_letter_uploaded_by',
        'created_by',
    ];

    protected $casts = [
        'refund_date' => 'date',
        'estimated_refund_date' => 'date',
        'total_paid_amount' => 'decimal:2',
        'deduction_amount' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'record_cashflow' => 'boolean',
        'signed_letter_uploaded_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $refund) {
            if (empty($refund->uuid)) {
                $refund->uuid = (string) Str::uuid();
            }

            if (empty($refund->refund_number)) {
                $refund->refund_number = LetterNumberService::generate(
                    LetterNumberService::CODE_REFUND,
                    $refund->refund_date ?? now()
                );
            }
        });
    }

    public static function defaultNotes(): string
    {
        return 'Dengan diterimanya dana pengembalian (refund) tersebut di atas, maka segala bentuk pemesanan, pembayaran, maupun dokumen sebelumnya atas unit dimaksud dinyatakan batal dan tidak berlaku lagi. Hak kepemilikan serta pemasaran atas unit sepenuhnya kembali kepada PT. Atlantik Perkasa Abadi.';
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function officialDocument(): BelongsTo
    {
        return $this->belongsTo(OfficialDocument::class);
    }

    public function unitInstallment(): BelongsTo
    {
        return $this->belongsTo(UnitInstallment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function signedLetterUploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_letter_uploaded_by');
    }

    public function getHasSignedLetterAttribute(): bool
    {
        return filled($this->signed_letter_path);
    }

    public function getSignedLetterViewerTypeAttribute(): string
    {
        $ext = strtolower(pathinfo((string) ($this->signed_letter_path ?: $this->signed_letter_original_name), PATHINFO_EXTENSION));

        return $ext === 'pdf' ? 'pdf' : 'image';
    }

    public function getPreviousStatusLabelAttribute(): string
    {
        return UnitStatus::label($this->previous_unit_status);
    }

    public function getEstimatedRefundLabelAttribute(): ?string
    {
        $dateText = $this->estimated_refund_date ? format_id_full_date($this->estimated_refund_date) : null;
        $noteText = filled($this->estimated_refund_note) ? trim((string) $this->estimated_refund_note) : null;

        if ($dateText && $noteText) {
            return "{$dateText} ({$noteText})";
        }

        return $dateText ?: $noteText;
    }

    public function getSignerShortTitleAttribute(): string
    {
        $pos = trim((string) $this->signer_position);
        if ($pos === '') {
            return 'Admin / Manajemen';
        }

        $cleaned = preg_replace('/\s+PT\.?\s+ATLANTIK\s+PERKASA\s+ABADI.*$/i', '', $pos);
        $cleaned = trim((string) $cleaned);

        return $cleaned !== '' ? $cleaned : $pos;
    }
}

