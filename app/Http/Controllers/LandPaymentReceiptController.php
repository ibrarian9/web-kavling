<?php

namespace App\Http\Controllers;

use App\Models\ProjectPayment;
use App\Services\ActivityLogger;
use App\Support\QrCodeHelper;
use Barryvdh\DomPDF\Facade\Pdf;

class LandPaymentReceiptController extends Controller
{
    /**
     * Stream official PDF Receipt for Land Purchase Payment
     */
    public function streamReceipt(string $uuid)
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isFinance())) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin mengunduh resi pembayaran lahan.');
        }

        $payment = ProjectPayment::with(['project', 'creator'])->where('uuid', $uuid)->firstOrFail();
        $project = $payment->project;

        $verifyUrl = route('verify.land-payment', $payment->uuid);
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);

        $terbilang = $this->terbilang((int)$payment->amount_paid) . ' Rupiah';

        // Base64 encoding for receipt photo if present to embed cleanly in Dompdf
        $receiptPhotoBase64 = null;
        if ($payment->receipt_photo_path) {
            $fullPath = storage_path('app/public/' . $payment->receipt_photo_path);
            if (file_exists($fullPath)) {
                $type = pathinfo($fullPath, PATHINFO_EXTENSION);
                $data = file_get_contents($fullPath);
                $receiptPhotoBase64 = 'data:image/' . $type . ';base64,' . base64_encode($data);
            }
        }

        $pdf = Pdf::setOption([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'chroot' => public_path(),
        ])->loadView('projects.payment_receipt_pdf', [
            'payment' => $payment,
            'project' => $project,
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
            'terbilang' => ucfirst(trim($terbilang)),
            'receiptPhotoBase64' => $receiptPhotoBase64,
        ]);

        $receiptNo = 'RESI-LAHAN-' . substr($payment->uuid, 0, 8);
        $userName = auth()->user()->name ?? 'User';
        $pName = $project->name ?? '-';

        ActivityLogger::log(
            'PDF_EXPORT_LAND_PAYMENT_RECEIPT',
            "Pengguna {$userName} mencetak / mengunduh Resi Pembayaran Lahan Proyek {$pName} ({$receiptNo}) sebesar Rp " . number_format($payment->amount_paid, 0, ',', '.') . " PDF."
        );

        return $pdf->stream($receiptNo . '.pdf');
    }

    /**
     * Public Guest Verification Page scanned via QR Code
     */
    public function verify(string $uuid)
    {
        $payment = ProjectPayment::with(['project', 'creator'])->where('uuid', $uuid)->firstOrFail();
        $project = $payment->project;

        return view('projects.verify_land_payment', [
            'payment' => $payment,
            'project' => $project,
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
