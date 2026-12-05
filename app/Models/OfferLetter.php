<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class OfferLetter extends Model
{
    use HasFactory;

    public const DEFAULT_COMPANY_NAME = 'PT. ATLANTIK PERKASA ABADI';
    public const DEFAULT_COMPANY_TAGLINE = 'DEVELOPER & GENERAL TRADING';
    public const DEFAULT_COMPANY_ADDRESS = 'Jl. Pekanbaru - Bangkinang KM. 15, Pekanbaru, Riau';
    public const DEFAULT_COMPANY_CONTACT = 'Jl. Pekanbaru - Bangkinang KM. 15, Hp. 0823 8953 2416, 0857 6254 2393';
    public const DEFAULT_COMPANY_PHONE = '0823 8953 2416 / 0857 6254 2393';

    public const CATEGORIES = [
        'kavling' => 'Kavling',
        'tanah_perumahan' => 'Tanah untuk Perumahan',
        'tanah_kavling' => 'Tanah untuk Kavling',
        'rumah' => 'Rumah / Bangunan',
        'kerjasama_lainnya' => 'Kerjasama & Lainnya',
    ];

    protected $fillable = [
        'uuid',
        'letter_number',
        'document_title',
        'category',
        'letter_city',
        'letter_date',
        'attachment',
        'subject',
        'recipient_name',
        'recipient_title',
        'recipient_address',
        'opening_paragraph',
        'closing_paragraph',
        'show_total_row',
        'total_amount',
        'created_by',
        'signer_name',
        'signer_position',
        'signer_phone',
        'notes',
    ];

    protected $casts = [
        'letter_date' => 'date',
        'show_total_row' => 'boolean',
        'total_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $letter) {
            if (empty($letter->uuid)) {
                $letter->uuid = (string) Str::uuid();
            }

            if (empty($letter->letter_number)) {
                $letter->letter_number = self::generateDefaultLetterNumber($letter->letter_date);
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
        $roman = self::romanMonth($month);

        $existingNumbers = static::query()
            ->where(function ($query) use ($year) {
                $query->whereYear('letter_date', $year)
                    ->orWhere('letter_number', 'like', '%/' . $year);
            })
            ->pluck('letter_number');

        $maxSeq = 0;
        foreach ($existingNumbers as $number) {
            if (preg_match('/^(\d+)\//', (string) $number, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $seq = $maxSeq + 1;
        $candidate = sprintf('%03d/SPH/APA/%s/%d', $seq, $roman, $year);

        while (static::where('letter_number', $candidate)->exists()) {
            $seq++;
            $candidate = sprintf('%03d/SPH/APA/%s/%d', $seq, $roman, $year);
        }

        return $candidate;
    }

    public static function resolvePresetKey(string $category): ?string
    {
        $trimmed = trim($category);
        if (array_key_exists($trimmed, self::CATEGORIES)) {
            return $trimmed;
        }

        foreach (self::CATEGORIES as $key => $label) {
            if (strcasecmp($trimmed, $label) === 0) {
                return $key;
            }
        }

        return null;
    }

    public static function defaultSubjectForCategory(string $category): string
    {
        $presetKey = self::resolvePresetKey($category);

        return match ($presetKey) {
            'kavling' => 'Penawaran Harga Unit Kavling',
            'tanah_perumahan' => 'Pengajuan Penawaran Pembelian Tanah untuk Perumahan',
            'tanah_kavling' => 'Pengajuan Penawaran Pembelian Tanah untuk Kavling',
            'rumah' => 'Penawaran Harga Unit Rumah / Bangunan',
            'kerjasama_lainnya' => 'Pengajuan Penawaran Harga & Kerja Sama',
            default => filled(trim($category))
                ? 'Pengajuan Penawaran Harga ' . trim($category)
                : 'Pengajuan Penawaran Harga',
        };
    }

    public static function defaultOpeningForCategory(string $category): string
    {
        $presetKey = self::resolvePresetKey($category);

        return match ($presetKey) {
            'kavling' => 'Melalui surat ini, kami dari PT. Atlantik Perkasa Abadi bermaksud mengajukan penawaran harga unit kavling dengan rincian sebagai berikut:',
            'tanah_perumahan' => 'Melalui surat ini, kami dari PT. Atlantik Perkasa Abadi menindaklanjuti rencana pengembangan kawasan dan bermaksud mengajukan penawaran harga pembelian tanah untuk perumahan dengan rincian sebagai berikut:',
            'tanah_kavling' => 'Melalui surat ini, kami dari PT. Atlantik Perkasa Abadi bermaksud mengajukan penawaran harga terkait pembelian tanah untuk pengembangan kavling dengan rincian sebagai berikut:',
            'rumah' => 'Melalui surat ini, kami dari PT. Atlantik Perkasa Abadi bermaksud mengajukan penawaran harga unit rumah dan bangunan dengan rincian sebagai berikut:',
            'kerjasama_lainnya' => 'Melalui surat ini, kami dari PT. Atlantik Perkasa Abadi bermaksud mengajukan penawaran harga dan kerja sama dengan rincian sebagai berikut:',
            default => filled(trim($category))
                ? 'Melalui surat ini, kami dari PT. Atlantik Perkasa Abadi bermaksud mengajukan penawaran harga terkait ' . trim($category) . ' dengan rincian sebagai berikut:'
                : 'Melalui surat ini, kami dari PT. Atlantik Perkasa Abadi bermaksud mengajukan penawaran harga dengan rincian sebagai berikut:',
        };
    }

    public static function defaultClosing(): string
    {
        return 'Jika Bapak/Ibu memiliki pertanyaan lebih lanjut terkait penawaran ini atau ingin berdiskusi lebih detail, silakan menghubungi kami di nomor 0823 8953 2416 / 0857 6254 2393. Kami akan dengan senang hati membantu. Besar harapan kami penawaran ini dapat menjadi awal kerja sama yang baik. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OfferLetterItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function getCategoryLabelAttribute(): string
    {
        $raw = trim((string) $this->category);
        if ($raw === '') {
            return 'Penawaran';
        }

        return self::CATEGORIES[$raw] ?? $raw;
    }

    public function getSignerShortTitleAttribute(): string
    {
        $pos = trim((string) $this->signer_position);
        if ($pos === '') {
            return 'Direktur';
        }

        $cleaned = preg_replace('/\s+PT\.?\s+ATLANTIK\s+PERKASA\s+ABADI.*$/i', '', $pos);
        $cleaned = trim((string) $cleaned);

        return $cleaned !== '' ? $cleaned : $pos;
    }
}

