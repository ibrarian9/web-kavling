<?php

namespace App\Http\Controllers;

use App\Models\StandingInstruction;
use App\Services\ActivityLogger;
use App\Support\TerbilangHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class StandingInstructionPdfController extends Controller
{
    public function streamPdf(string $uuid)
    {
        $user = auth()->user();
        if (!$user || !$user->isFounder()) {
            abort(403, 'Akses ditolak. Dokumen Surat Pemindahbukuan hanya dapat diakses oleh Founder (Admin Utama).');
        }

        $instruction = StandingInstruction::with(['items', 'creator'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $totalAmount = (float) $instruction->items->sum('transfer_amount');
        if ($totalAmount <= 0 && (float) $instruction->total_amount > 0) {
            $totalAmount = (float) $instruction->total_amount;
        }

        $effectiveParagraphAmount = $instruction->use_custom_paragraph_amount
            ? (float) $instruction->paragraph_amount
            : $totalAmount;

        $paragraphTerbilang = TerbilangHelper::rupiah($effectiveParagraphAmount);
        $logoDataUri = $this->buildLetterheadLogoDataUri();
        $verifyUrl = route('verify.standing-instruction', $instruction->uuid);
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);

        $pdf = Pdf::setOption([
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'defaultFont' => 'Helvetica',
        ])->setPaper('a4', 'portrait')->loadView('standing_instructions.pdf', [
            'instruction' => $instruction,
            'totalAmount' => $totalAmount,
            'effectiveParagraphAmount' => $effectiveParagraphAmount,
            'paragraphTerbilang' => $paragraphTerbilang,
            'logoDataUri' => $logoDataUri,
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
        ]);

        $cleanNo = preg_replace('/[^A-Za-z0-9_-]/', '-', $instruction->letter_number ?: $instruction->uuid);
        $cleanNo = trim(preg_replace('/-+/', '-', (string) $cleanNo), '-');
        $fileName = 'Surat-Pemindahbukuan-' . ($cleanNo ?: $instruction->id) . '.pdf';

        ActivityLogger::log(
            'PDF_EXPORT_STANDING_INSTRUCTION',
            "Pengguna {$user->name} mencetak / mengunduh Surat Pemindahbukuan ({$instruction->letter_number}) dengan {$instruction->items->count()} konsumen akad (Total Rp " . number_format($totalAmount, 0, ',', '.') . ")."
        );

        return $pdf->stream($fileName);
    }

    /**
     * Halaman verifikasi publik keabsahan surat melalui scan QR Code (tanpa login).
     */
    public function verify(string $uuid)
    {
        $instruction = StandingInstruction::with(['items', 'creator'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $totalAmount = (float) $instruction->items->sum('transfer_amount');
        if ($totalAmount <= 0 && (float) $instruction->total_amount > 0) {
            $totalAmount = (float) $instruction->total_amount;
        }

        $effectiveParagraphAmount = $instruction->use_custom_paragraph_amount
            ? (float) $instruction->paragraph_amount
            : $totalAmount;

        return view('standing_instructions.verify_public', [
            'instruction' => $instruction,
            'totalAmount' => $totalAmount,
            'effectiveParagraphAmount' => $effectiveParagraphAmount,
            'paragraphTerbilang' => TerbilangHelper::rupiah($effectiveParagraphAmount),
        ]);
    }

    private function generateQrBase64(string $url): string
    {
        $svg = QrCode::format('svg')->size(150)->margin(1)->generate($url);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Generate crisp vector SVG matching PT. Atlantik Perkasa Abadi's purple wave-ribbon emblem.
     */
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
