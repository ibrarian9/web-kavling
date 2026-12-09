<?php

namespace App\Http\Controllers;

use App\Models\UnitRefund;
use App\Services\ActivityLogger;
use App\Support\QrCodeHelper;
use App\Support\TerbilangHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class UnitRefundPdfController extends Controller
{
    public function streamPdf(string $uuid)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdminOrFounder()) {
            abort(403, 'Akses ditolak. Dokumen Surat Refund Unit hanya dapat diakses oleh Founder, Admin, dan Supervisor.');
        }

        $refund = UnitRefund::with(['project', 'unit', 'booking', 'officialDocument', 'unitInstallment', 'creator'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $verifyUrl = route('verify.unit-refund', $refund->uuid);
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);
        $logoDataUri = $this->buildLetterheadLogoDataUri();
        $terbilang = TerbilangHelper::rupiah((float) $refund->refund_amount);

        $pdf = Pdf::setOption([
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'defaultFont' => 'Helvetica',
        ])->setPaper('a4', 'portrait')->loadView('unit_refunds.pdf', [
            'refund' => $refund,
            'terbilang' => $terbilang,
            'logoDataUri' => $logoDataUri,
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
        ]);

        $cleanNo = preg_replace('/[^A-Za-z0-9_-]/', '-', $refund->refund_number ?: $refund->uuid);
        $cleanNo = trim(preg_replace('/-+/', '-', (string) $cleanNo), '-');
        $fileName = 'Surat-Refund-Unit-' . ($cleanNo ?: $refund->id) . '.pdf';

        ActivityLogger::log(
            'PDF_EXPORT_UNIT_REFUND',
            "Pengguna {$user->name} mencetak / mengunduh Surat Refund Unit ({$refund->refund_number}) untuk Unit {$refund->unit?->code} atas nama {$refund->buyer_name} senilai Rp " . number_format((float) $refund->refund_amount, 0, ',', '.') . '.'
        );

        return $pdf->stream($fileName);
    }

    /**
     * Stream berkas Surat Refund yang telah ditandatangani Pihak Kedua secara privat (hanya Founder/Admin/Supervisor).
     */
    public function streamSignedLetter(string $uuid)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdminOrFounder()) {
            abort(403, 'Akses ditolak. Arsip Surat Refund bertanda tangan hanya dapat diakses oleh Founder, Admin, dan Supervisor.');
        }

        $refund = UnitRefund::where('uuid', $uuid)->firstOrFail();

        if (!filled($refund->signed_letter_path) || !Storage::disk('local')->exists($refund->signed_letter_path)) {
            abort(404, 'Berkas surat refund yang telah ditandatangani belum diunggah atau tidak ditemukan.');
        }

        $fullPath = Storage::disk('local')->path($refund->signed_letter_path);
        $mimeType = Storage::disk('local')->mimeType($refund->signed_letter_path) ?: 'application/octet-stream';
        $ext = strtolower(pathinfo($refund->signed_letter_path, PATHINFO_EXTENSION) ?: 'pdf');

        $cleanNo = preg_replace('/[^A-Za-z0-9_-]/', '-', $refund->refund_number ?: $refund->uuid);
        $cleanNo = trim(preg_replace('/-+/', '-', (string) $cleanNo), '-');
        $downloadName = 'Surat-Refund-TTD-' . ($cleanNo ?: $refund->id) . '.' . $ext;

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . $downloadName . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Halaman verifikasi publik keabsahan Surat Refund Unit melalui scan QR Code (tanpa login).
     */
    public function verify(string $uuid)
    {
        $refund = UnitRefund::with(['project', 'unit', 'officialDocument', 'creator'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        return view('unit_refunds.verify_public', [
            'refund' => $refund,
            'terbilang' => TerbilangHelper::rupiah((float) $refund->refund_amount),
        ]);
    }

    private function generateQrBase64(string $url): string
    {
        return QrCodeHelper::svgDataUri($url);
    }

    private function buildLetterheadLogoDataUri(): string
    {
        $svg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 96" width="100" height="96">
  <g fill="#6b3f8a">
    <path d="M8 58 C18 46, 30 33, 46 13 C50 9, 53 7, 56 6 C41 28, 28 45, 16 61 Z"/>
    <path d="M13 70 C25 54, 40 37, 58 15 C62 11, 65 9, 68 8 C52 32, 36 52, 22 72 Z"/>
    <path d="M21 81 C35 63, 52 44, 71 20 C75 16, 78 14, 81 13 C63 39, 46 61, 30 82 Z"/>
    <path d="M33 88 C47 71, 64 53, 83 30 C86 26, 89 24, 92 23 C75 48, 58 68, 42 88 Z"/>
  </g>
</svg>
SVG;

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}

