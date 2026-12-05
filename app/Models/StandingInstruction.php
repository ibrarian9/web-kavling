<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class StandingInstruction extends Model
{
    use HasFactory;

    public const DEFAULT_COMPANY_NAME = 'PT. ATLANTIK PERKASA ABADI';
    public const DEFAULT_SOURCE_BANK_NAME = 'PT. Bank Tabungan Negara ( Persero ) Cabang Syariah Pekanbaru';
    public const DEFAULT_SOURCE_ACCOUNT_NUMBER = '7541000346';
    public const DEFAULT_SOURCE_ACCOUNT_NAME = 'PT. ATLANTIK PERKASA ABADI';
    public const DEFAULT_PURPOSE = 'pengurangan pokok kredit';
    public const DEFAULT_DEST_ACCOUNT_NAME = 'PT. ATLANTIK PERKASA ABADI';
    public const DEFAULT_DEST_BANK_NAME = 'Bank BTN';
    public const DEFAULT_DEST_ACCOUNT_NUMBER = '3901320011504';
    public const DEFAULT_APPROVER_1_INSTITUTION = "PT. BANK BTN ( Persero )\nCabang Syariah Pekanbaru";
    public const DEFAULT_APPROVER_1_TITLE = 'Branch Manager';
    public const DEFAULT_APPROVER_2_INSTITUTION = "PT. BANK BTN ( Persero )\nCabang Pekanbaru";
    public const DEFAULT_APPROVER_2_NAME = 'SYAFARUDDIN HARAHAP';
    public const DEFAULT_APPROVER_2_TITLE = 'Branch Manager';

    protected $fillable = [
        'uuid',
        'letter_number',
        'letter_city',
        'letter_date',
        'created_by',
        'signer_name',
        'signer_position',
        'signer_address',
        'source_bank_name',
        'source_account_number',
        'source_account_name',
        'use_custom_paragraph_amount',
        'paragraph_amount',
        'total_amount',
        'purpose_description',
        'dest_account_name',
        'dest_bank_name',
        'dest_account_number',
        'approver_1_institution',
        'approver_1_name',
        'approver_1_title',
        'approver_2_institution',
        'approver_2_name',
        'approver_2_title',
        'notes',
    ];

    protected $casts = [
        'letter_date' => 'date',
        'use_custom_paragraph_amount' => 'boolean',
        'paragraph_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $instruction) {
            if (empty($instruction->uuid)) {
                $instruction->uuid = (string) Str::uuid();
            }

            if (empty($instruction->letter_number)) {
                $instruction->letter_number = self::generateDefaultLetterNumber($instruction->letter_date);
            }
        });
    }

    public static function romanMonth(int $month): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];

        return $map[$month] ?? 'I';
    }

    public static function generateDefaultLetterNumber($date = null): string
    {
        $carbon = $date ? Carbon::parse($date) : now();
        $year = (int) $carbon->format('Y');
        $month = (int) $carbon->format('n');
        $seq = static::whereYear('letter_date', $year)->count() + 1;

        return sprintf('%03d/APA/BTNS/%s/%d', $seq, self::romanMonth($month), $year);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StandingInstructionItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function getEffectiveParagraphAmountAttribute(): float
    {
        if ($this->use_custom_paragraph_amount) {
            return (float) $this->paragraph_amount;
        }

        return (float) $this->total_amount;
    }

    /**
     * Extract short title for signature footer (e.g. "Direktur Utama PT. Atlantik Perkasa Abadi" -> "Direktur Utama").
     */
    public function getSignerShortTitleAttribute(): string
    {
        $pos = trim((string) $this->signer_position);
        if ($pos === '') {
            return 'Direktur';
        }

        // Remove trailing company name if already printed above signature
        $cleaned = preg_replace('/\s+PT\.?\s+ATLANTIK\s+PERKASA\s+ABADI.*$/i', '', $pos);
        $cleaned = trim((string) $cleaned);

        return $cleaned !== '' ? $cleaned : $pos;
    }
}

