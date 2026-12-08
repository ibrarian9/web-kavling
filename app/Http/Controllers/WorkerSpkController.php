<?php

namespace App\Http\Controllers;

use App\Models\WorkerUnitPayroll;
use App\Services\ActivityLogger;
use App\Support\QrCodeHelper;
use App\Support\VerificationToken;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class WorkerSpkController extends Controller
{
    public function streamSpk(int $id)
    {
        $user = auth()->user();
        if (!$user || !$user->canViewWorkerWages()) {
            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses mencetak SPK borongan pekerja.');
        }

        $payroll = WorkerUnitPayroll::with([
            'worker',
            'project',
            'unit',
            'creator'
        ])->findOrFail($id);

        if ($user->isPengawasProject() && !$user->canAccessProject($payroll->project_id)) {
            abort(403, 'Akses ditolak. SPK pekerja ini bukan bagian dari proyek pengawasan Anda.');
        }

        $worker = $payroll->worker;
        $project = $payroll->project;
        $unit = $payroll->unit;
        $creator = $payroll->creator;

        $spkNumber = $payroll->effective_spk_number;

        $verifyUrl = route('verify.worker-spk', [
            'id' => $payroll->id,
            't' => VerificationToken::make('worker-spk', $payroll->id),
        ]);
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);

        $terbilang = $this->terbilang((int)$payroll->agreed_salary) . ' Rupiah';

        $pdf = Pdf::setOption([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'chroot' => public_path(),
        ])->loadView('units.spk_pdf', [
            'payroll' => $payroll,
            'worker' => $worker,
            'project' => $project,
            'unit' => $unit,
            'creator' => $creator,
            'spkNumber' => $spkNumber,
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
            'terbilang' => ucfirst(trim($terbilang)),
        ]);

        $cleanUnitCode = preg_replace('/[^A-Za-z0-9_-]/', '-', $unit->code);
        $cleanWorkerName = preg_replace('/[^A-Za-z0-9_-]/', '-', $worker->name);
        $fileName = 'SPK-BORONGAN-' . $cleanUnitCode . '-' . $cleanWorkerName . '.pdf';

        $userName = auth()->user()->name ?? 'User';
        ActivityLogger::log(
            'PDF_EXPORT_WORKER_SPK',
            "Pengguna {$userName} mencetak / mengunduh Surat Perintah Kerja ({$spkNumber}) untuk mandor/tukang {$worker->name} (Unit {$unit->code}, Proyek: {$project->name})."
        );

        return $pdf->stream($fileName);
    }

    public function verify(Request $request, int $id)
    {
        VerificationToken::verifyOrAbort($request, 'worker-spk', $id);

        $payroll = WorkerUnitPayroll::with([
            'worker',
            'project',
            'unit',
            'creator'
        ])->findOrFail($id);

        $spkNumber = $payroll->effective_spk_number;

        return view('units.verify_spk_public', [
            'payroll' => $payroll,
            'worker' => $payroll->worker,
            'project' => $payroll->project,
            'unit' => $payroll->unit,
            'creator' => $payroll->creator,
            'spkNumber' => $spkNumber,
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
