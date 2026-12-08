<?php

namespace App\Services;

use App\Models\GeneralReceipt;
use App\Models\OfferLetter;
use App\Models\OfficialDocument;
use App\Models\UnitRefund;
use App\Models\WorkerUnitPayroll;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Penomoran surat terpadu lintas seluruh surat resmi perusahaan (SPH, SPP, SPK, SPJB).
 * Nomor urut melanjutkan jumlah/urutan tertinggi seluruh surat pada tahun berjalan,
 * dan otomatis reset kembali ke 001 setiap memasuki awal tahun baru (1 Januari).
 */
class LetterNumberService
{
    public const COMPANY_CODE = 'APA';

    public const CODE_OFFER_LETTER = 'SPH';
    public const CODE_SPP = 'SPP';
    public const CODE_SPJB = 'SPJB';
    public const CODE_SPK = 'SPK';
    public const CODE_REFUND = 'RFD';
    public const CODE_KWITANSI = 'KWT';

    public static function romanMonth(int $month): string
    {
        $map = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];

        return $map[$month] ?? 'I';
    }

    /**
     * Menghitung nomor urut surat berikutnya untuk tahun dari tanggal yang diberikan.
     * Menggunakan max(jumlah seluruh surat tahun tersebut, nomor urut terpadu tertinggi tahun tersebut) + 1
     * sehingga nomor surat selalu melanjutkan seluruh surat yang sudah terbit pada tahun berjalan,
     * tidak bentrok jika ada surat yang dihapus, dan otomatis reset ke 1 di awal tahun baru.
     */
    public static function nextSequenceForYear(int $year): int
    {
        $dateStart = sprintf('%04d-01-01', $year);
        $dateEnd = sprintf('%04d-12-31', $year);
        $dtStart = $dateStart . ' 00:00:00';
        $dtEnd = $dateEnd . ' 23:59:59';

        $offerCount = OfferLetter::query()
            ->whereBetween('letter_date', [$dateStart, $dateEnd])
            ->count();

        $sppCount = OfficialDocument::query()
            ->where(function ($query) use ($dtStart, $dtEnd) {
                $query->where(function ($sub) use ($dtStart, $dtEnd) {
                    $sub->whereNotNull('issued_at')->whereBetween('issued_at', [$dtStart, $dtEnd]);
                })->orWhere(function ($sub) use ($dtStart, $dtEnd) {
                    $sub->whereNull('issued_at')->whereBetween('created_at', [$dtStart, $dtEnd]);
                });
            })
            ->count();

        $spkCount = WorkerUnitPayroll::query()
            ->whereBetween('created_at', [$dtStart, $dtEnd])
            ->count();

        $refundCount = UnitRefund::query()
            ->whereBetween('refund_date', [$dateStart, $dateEnd])
            ->count();

        $receiptCount = GeneralReceipt::query()
            ->whereBetween('receipt_date', [$dateStart, $dateEnd])
            ->count();

        $totalLettersInYear = $offerCount + $sppCount + $spkCount + $refundCount + $receiptCount;

        $maxSeq = 0;
        $maxSeq = max($maxSeq, self::extractMaxSequence(
            OfferLetter::query()
                ->where(function ($query) use ($year, $dateStart, $dateEnd) {
                    $query->whereBetween('letter_date', [$dateStart, $dateEnd])
                        ->orWhere('letter_number', 'like', '%/' . $year);
                })
                ->pluck('letter_number'),
            $year
        ));

        $maxSeq = max($maxSeq, self::extractMaxSequence(
            OfficialDocument::query()
                ->where(function ($query) use ($year, $dtStart, $dtEnd) {
                    $query->where(function ($sub) use ($dtStart, $dtEnd) {
                        $sub->whereNotNull('issued_at')->whereBetween('issued_at', [$dtStart, $dtEnd]);
                    })->orWhere(function ($sub) use ($dtStart, $dtEnd) {
                        $sub->whereNull('issued_at')->whereBetween('created_at', [$dtStart, $dtEnd]);
                    })->orWhere('document_number', 'like', '%/' . $year);
                })
                ->pluck('document_number'),
            $year
        ));

        $maxSeq = max($maxSeq, self::extractMaxSequence(
            WorkerUnitPayroll::query()
                ->whereNotNull('spk_number')
                ->where(function ($query) use ($year, $dtStart, $dtEnd) {
                    $query->whereBetween('created_at', [$dtStart, $dtEnd])
                        ->orWhere('spk_number', 'like', '%/' . $year);
                })
                ->pluck('spk_number'),
            $year
        ));

        $maxSeq = max($maxSeq, self::extractMaxSequence(
            UnitRefund::query()
                ->where(function ($query) use ($year, $dateStart, $dateEnd) {
                    $query->whereBetween('refund_date', [$dateStart, $dateEnd])
                        ->orWhere('refund_number', 'like', '%/' . $year);
                })
                ->pluck('refund_number'),
            $year
        ));

        $maxSeq = max($maxSeq, self::extractMaxSequence(
            GeneralReceipt::query()
                ->where(function ($query) use ($year, $dateStart, $dateEnd) {
                    $query->whereBetween('receipt_date', [$dateStart, $dateEnd])
                        ->orWhere('receipt_number', 'like', '%/' . $year);
                })
                ->pluck('receipt_number'),
            $year
        ));

        return max($totalLettersInYear, $maxSeq) + 1;
    }

    /**
     * Eksekusi pembangkitan + penyimpanan nomor surat di dalam mutex tahunan agar bebas race condition.
     */
    public static function withLock($date, callable $callback): mixed
    {
        $year = (int) ($date ? Carbon::parse($date) : now())->format('Y');

        return Cache::lock("letter_number_seq_{$year}", 5)->block(5, $callback);
    }

    /**
     * Membuat nomor surat terpadu dengan format: NNN/{KODE}/APA/{BULAN_ROMAWI}/{TAHUN}.
     */
    public static function generate(string $code, $date = null): string
    {
        $carbon = $date ? Carbon::parse($date) : now();
        $year = (int) $carbon->format('Y');
        $month = (int) $carbon->format('n');
        $roman = self::romanMonth($month);
        $cleanCode = strtoupper(trim($code));

        $seq = self::nextSequenceForYear($year);
        $candidate = self::formatNumber($seq, $cleanCode, $roman, $year);

        while (self::numberExists($candidate)) {
            $seq++;
            $candidate = self::formatNumber($seq, $cleanCode, $roman, $year);
        }

        return $candidate;
    }

    /**
     * Menurunkan nomor SPJB dari OfficialDocument (SPP) dengan nomor urut tahunan yang sama
     * jika dokumen menggunakan format terpadu, atau fallback aman untuk dokumen lama.
     */
    public static function deriveSpjbNumber(OfficialDocument $doc): string
    {
        $docNumber = trim((string) $doc->document_number);
        if (preg_match('/^(\d+)\/SPP\/' . self::COMPANY_CODE . '\/([IVX]+)\/(\d{4})$/i', $docNumber, $matches)) {
            return sprintf('%s/%s/%s/%s/%s', $matches[1], self::CODE_SPJB, self::COMPANY_CODE, strtoupper($matches[2]), $matches[3]);
        }

        $date = $doc->issued_at ?? $doc->created_at ?? now();
        $projectCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) ($doc->unit?->project?->name ?? 'PRJ')), 0, 4));
        $unitCode = strtoupper((string) ($doc->unit?->code ?? 'UNIT'));

        return 'SPJB/' . self::COMPANY_CODE . '/' . $projectCode . '/' . $unitCode . '/' . Carbon::parse($date)->format('Y/m') . '/' . str_pad((string) $doc->id, 4, '0', STR_PAD_LEFT);
    }

    private static function formatNumber(int $seq, string $code, string $romanMonth, int $year): string
    {
        return sprintf('%03d/%s/%s/%s/%d', $seq, $code, self::COMPANY_CODE, $romanMonth, $year);
    }

    private static function extractMaxSequence(iterable $numbers, int $year): int
    {
        $max = 0;
        $pattern = '/^(\d+)\/(?:SPH|SPP|SPJB|SPK|RFD|KWT)\/' . self::COMPANY_CODE . '\/[IVX]+\/' . $year . '$/i';

        foreach ($numbers as $number) {
            if (preg_match($pattern, trim((string) $number), $matches)) {
                $val = (int) $matches[1];
                if ($val > $max) {
                    $max = $val;
                }
            }
        }

        return $max;
    }

    private static function numberExists(string $candidate): bool
    {
        if (OfferLetter::where('letter_number', $candidate)->exists()) {
            return true;
        }

        if (OfficialDocument::where('document_number', $candidate)->exists()) {
            return true;
        }

        if (WorkerUnitPayroll::where('spk_number', $candidate)->exists()) {
            return true;
        }

        if (UnitRefund::where('refund_number', $candidate)->exists()) {
            return true;
        }

        if (GeneralReceipt::where('receipt_number', $candidate)->exists()) {
            return true;
        }

        return false;
    }
}

