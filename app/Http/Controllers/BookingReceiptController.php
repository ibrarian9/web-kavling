<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\ActivityLogger;
use App\Support\QrCodeHelper;
use App\Support\VerificationToken;
use Barryvdh\DomPDF\Facade\Pdf;

class BookingReceiptController extends Controller
{
    public function streamReceipt($id)
    {
        $user = auth()->user();
        if (!$user || $user->isAdmin() || $user->isMarketing() || $user->isPengawasProject()) {
            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses kuitansi booking.');
        }

        $booking = Booking::with(['project', 'unit', 'creator'])->findOrFail($id);

        $verifyUrl = route('verify.receipt', [
            'id' => $booking->id,
            't' => VerificationToken::make('booking-receipt', $booking->id),
        ]);
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);

        // Convert number to Indonesian written words (Terbilang)
        $terbilang = $this->terbilang((int)$booking->booking_amount) . ' Rupiah';

        $pdf = Pdf::setOption([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'chroot' => public_path(),
        ])->setPaper('a5', 'landscape')->loadView('bookings.receipt_pdf', [
            'booking' => $booking,
            'unit' => $booking->unit,
            'project' => $booking->project,
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
            'terbilang' => ucfirst(trim($terbilang)),
        ]);

        $invoiceNo = 'INV-BKG-' . ($booking->created_at ? $booking->created_at->format('Ym') : date('Ym')) . '-' . str_pad($booking->id, 3, '0', STR_PAD_LEFT);
        
        $userName = auth()->user()->name ?? 'User';
        ActivityLogger::log(
            'PDF_EXPORT_BOOKING_RECEIPT',
            "Pengguna {$userName} mencetak / mengunduh Kuitansi Booking Fee ({$invoiceNo}) untuk pembeli {$booking->buyer_name} (Unit " . ($booking->unit->code ?? '-') . ")."
        );

        return $pdf->stream('Invoice-Pembayaran-' . $invoiceNo . '.pdf')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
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
