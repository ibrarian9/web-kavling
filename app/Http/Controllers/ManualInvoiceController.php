<?php

namespace App\Http\Controllers;

use App\Models\ManualInvoice;
use App\Services\ActivityLogger;
use App\Support\QrCodeHelper;
use Barryvdh\DomPDF\Facade\Pdf;

class ManualInvoiceController extends Controller
{
    /**
     * Stream Official PDF for Manual Invoice (Khusus Founder & Finance)
     */
    public function streamPdf(string $uuid)
    {
        $user = auth()->user();
        $invoice = ManualInvoice::with(['project', 'unit', 'creator'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $canAccess = $user && (
            $user->isSuperAdmin()
            || $user->isFinance()
            || ($invoice->unit && $user->isMarketing() && $user->hasDealtUnit($invoice->unit->id))
        );
        if (!$canAccess) {
            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses mengunduh invoice manual.');
        }

        $verifyUrl = route('verify.manual-invoice', $invoice->uuid);
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);
        $terbilang = ucfirst(trim($this->terbilang((int)$invoice->amount) . ' Rupiah'));

        $pdf = Pdf::setOption([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'chroot' => public_path(),
        ])->loadView('manual_invoices.pdf', [
            'invoice' => $invoice,
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
            'terbilang' => $terbilang,
        ]);

        $cleanInvoiceNo = preg_replace('/[^A-Za-z0-9_-]/', '-', $invoice->invoice_number);
        $fileName = 'Invoice-Manual-' . $cleanInvoiceNo . '.pdf';

        ActivityLogger::log(
            'PDF_EXPORT_MANUAL_INVOICE',
            "Pengguna {$user->name} mencetak / mengunduh Invoice Tagihan Manual ({$invoice->invoice_number}) kepada {$invoice->recipient_name} (Rp " . number_format($invoice->amount, 0, ',', '.') . ")."
        );

        return $pdf->stream($fileName);
    }

    /**
     * Public Guest Verification Page scanned via QR Code (Tanpa Login)
     */
    public function verify(string $uuid)
    {
        $invoice = ManualInvoice::with(['project', 'unit', 'creator'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        return view('manual_invoices.verify_public', [
            'invoice' => $invoice,
        ]);
    }

    private function generateQrBase64(string $url): string
    {
        return QrCodeHelper::svgDataUri($url);
    }

    private function terbilang($number)
    {
        $number = abs($number);
        $words = ["", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas"];
        $temp = "";

        if ($number < 12) {
            $temp = " " . $words[$number];
        } else if ($number < 20) {
            $temp = $this->terbilang($number - 10) . " belas";
        } else if ($number < 100) {
            $temp = $this->terbilang((int)($number / 10)) . " puluh" . $this->terbilang($number % 10);
        } else if ($number < 200) {
            $temp = " seratus" . $this->terbilang($number - 100);
        } else if ($number < 1000) {
            $temp = $this->terbilang((int)($number / 100)) . " ratus" . $this->terbilang($number % 100);
        } else if ($number < 2000) {
            $temp = " seribu" . $this->terbilang($number - 1000);
        } else if ($number < 1000000) {
            $temp = $this->terbilang((int)($number / 1000)) . " ribu" . $this->terbilang($number % 1000);
        } else if ($number < 1000000000) {
            $temp = $this->terbilang((int)($number / 1000000)) . " juta" . $this->terbilang($number % 1000000);
        } else if ($number < 1000000000000) {
            $temp = $this->terbilang((int)($number / 1000000000)) . " milyar" . $this->terbilang(fmod($number, 1000000000));
        }

        return $temp;
    }
}
