<?php

namespace App\Http\Controllers;

use App\Models\OfficialDocument;
use App\Services\ActivityLogger;
use App\Services\LetterNumberService;
use App\Support\QrCodeHelper;
use App\Support\VerificationToken;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class DocumentPdfController extends Controller
{
    public function streamPdf($id)
    {
        $user = auth()->user();
        if (!$user || $user->isAdmin() || $user->isPengawasProject()) {
            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses mencetak dokumen SPP.');
        }

        $doc = OfficialDocument::with(['unit.project', 'proposal.approvals.approver', 'proposal.proposer', 'issuer'])->findOrFail($id);

        $verifyUrl = route('verify.document', [
            'id' => $doc->id,
            't' => VerificationToken::make('official-document', $doc->id),
        ]);
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);

        $pdf = Pdf::setOptions([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'chroot' => public_path(),
        ])->loadView('documents.pdf', [
            'doc' => $doc,
            'unit' => $doc->unit,
            'project' => $doc->unit->project,
            'proposal' => $doc->proposal,
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
        ]);

        $cleanUnitCode = preg_replace('/[^A-Za-z0-9_-]/', '-', $doc->unit->code);
        $userName = auth()->user()->name ?? 'User';
        ActivityLogger::log(
            'PDF_EXPORT_SPP_DOCUMENT',
            "Pengguna {$userName} mencetak / mengunduh Surat Pemesanan Properti (SPP) Dokumen {$doc->document_number} (Unit {$doc->unit->code})."
        );

        return $pdf->stream('Surat-Tanda-Jadi-Pembayaran-' . $cleanUnitCode . '.pdf');
    }

    public function streamSpjbPdf($id)
    {
        $user = auth()->user();
        if (!$user || $user->isAdmin() || $user->isPengawasProject()) {
            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses mencetak dokumen SPJB.');
        }

        $doc = OfficialDocument::with(['unit.project', 'proposal.approvals.approver', 'proposal.proposer', 'issuer'])->findOrFail($id);

        $unit = $doc->unit;
        $project = $unit->project;
        $proposal = $doc->proposal;

        $spjbNumber = LetterNumberService::deriveSpjbNumber($doc);

        $agreedPrice = $proposal ? $proposal->proposed_price : ($unit->final_selling_price ?: 0);
        $paymentScheme = $unit->installment ? 'Cicilan ' . $unit->installment->installment_count . ' Bulan' : 'Tunai / Cash';
        $dpAmount = $unit->installment ? $unit->installment->down_payment : $agreedPrice;

        $terbilang = ucfirst(trim($this->terbilang((int)$agreedPrice))) . ' Rupiah';

        $verifyUrl = route('verify.spjb', [
            'id' => $doc->id,
            't' => VerificationToken::make('spjb', $doc->id),
        ]);
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);

        $pdf = Pdf::setOptions([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'chroot' => public_path(),
        ])->loadView('documents.spjb_pdf', [
            'doc' => $doc,
            'unit' => $unit,
            'project' => $project,
            'proposal' => $proposal,
            'spjbNumber' => $spjbNumber,
            'agreedPrice' => $agreedPrice,
            'paymentScheme' => $paymentScheme,
            'dpAmount' => $dpAmount,
            'terbilang' => $terbilang,
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
        ]);

        $cleanUnitCode = preg_replace('/[^A-Za-z0-9_-]/', '-', $unit->code);
        $cleanBuyerName = preg_replace('/[^A-Za-z0-9_-]/', '-', $doc->buyer_name);
        $userName = auth()->user()->name ?? 'User';

        ActivityLogger::log(
            'PDF_EXPORT_SPJB_DOCUMENT',
            "Pengguna {$userName} mencetak / mengunduh Surat Perjanjian Jual Beli ({$spjbNumber}) untuk pembeli {$doc->buyer_name} (Unit {$unit->code})."
        );

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="SPJB-Perjanjian-Jual-Beli-' . $cleanUnitCode . '-' . $cleanBuyerName . '.pdf"',
        ]);
    }

    public function verifySpjb(Request $request, $id)
    {
        VerificationToken::verifyOrAbort($request, 'spjb', (int) $id);

        $doc = OfficialDocument::with(['unit.project', 'proposal.approvals.approver', 'issuer'])->findOrFail($id);

        $unit = $doc->unit;
        $project = $unit->project;
        $proposal = $doc->proposal;

        $spjbNumber = LetterNumberService::deriveSpjbNumber($doc);

        $agreedPrice = $proposal ? $proposal->proposed_price : ($unit->final_selling_price ?: 0);

        return view('documents.verify_spjb_public', [
            'doc' => $doc,
            'unit' => $unit,
            'project' => $project,
            'proposal' => $proposal,
            'spjbNumber' => $spjbNumber,
            'agreedPrice' => $agreedPrice,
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
