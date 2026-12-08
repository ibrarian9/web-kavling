<?php

namespace App\Http\Controllers;

use App\Models\GeneralReceipt;
use App\Services\ActivityLogger;
use App\Support\QrCodeHelper;
use App\Support\TerbilangHelper;
use Barryvdh\DomPDF\Facade\Pdf;

class GeneralReceiptPdfController extends Controller
{
    public function streamPdf(string $uuid)
    {
        $user = auth()->user();
        if (!$user || (!$user->isAdminOrFounder() && !$user->isFinance())) {
            abort(403, 'Akses ditolak. Dokumen Kwitansi Pembayaran Umum hanya dapat diakses oleh Founder, Supervisor, Admin, dan Finance.');
        }

        $receipt = GeneralReceipt::with(['project', 'unit', 'creator'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $verifyUrl = route('verify.general-receipt', $receipt->uuid);
        $qrCodeUrl = QrCodeHelper::svgDataUri($verifyUrl);
        $logoDataUri = $this->buildLetterheadLogoDataUri();
        $terbilang = TerbilangHelper::rupiah((float) $receipt->amount);

        $pdf = Pdf::setOption([
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'defaultFont' => 'Helvetica',
        ])->setPaper('a4', 'portrait')->loadView('general_receipts.pdf', [
            'receipt' => $receipt,
            'terbilang' => $terbilang,
            'logoDataUri' => $logoDataUri,
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
        ]);

        $cleanNo = preg_replace('/[^A-Za-z0-9_-]/', '-', $receipt->receipt_number ?: $receipt->uuid);
        $cleanNo = trim(preg_replace('/-+/', '-', (string) $cleanNo), '-');
        $fileName = 'Kwitansi-Pembayaran-' . ($cleanNo ?: $receipt->id) . '.pdf';

        ActivityLogger::log(
            'PDF_EXPORT_GENERAL_RECEIPT',
            "Pengguna {$user->name} mencetak / mengunduh Kwitansi Pembayaran ({$receipt->receipt_number}) atas nama {$receipt->party_name} sebesar Rp " . number_format((float) $receipt->amount, 0, ',', '.') . '.'
        );

        return $pdf->stream($fileName);
    }

    public function verify(string $uuid)
    {
        $receipt = GeneralReceipt::with(['project', 'unit', 'creator'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        return view('general_receipts.verify_public', [
            'receipt' => $receipt,
            'terbilang' => TerbilangHelper::rupiah((float) $receipt->amount),
        ]);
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

