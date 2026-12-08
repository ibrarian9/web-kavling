<?php

namespace App\Http\Controllers;

use App\Models\EmployeePayrollPayment;
use App\Services\ActivityLogger;
use App\Support\TerbilangHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class EmployeeSalarySlipController extends Controller
{
    public function streamPdf(string $uuid)
    {
        $user = auth()->user();
        if (!$user) {
            abort(403, 'Silakan login terlebih dahulu.');
        }

        $payment = EmployeePayrollPayment::with(['employeeSalary.user', 'employeeSalary.worker', 'creator'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        $salary = $payment->employeeSalary;
        $isOwner = $salary && (
            ($salary->user_id && (int) $salary->user_id === (int) $user->id)
            || (!$salary->user_id && strcasecmp(trim((string) $salary->employee_name), trim((string) $user->name)) === 0)
        );

        if (!$user->isSuperAdmin() && !$user->isFinance() && !$isOwner) {
            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses mengunduh slip gaji karyawan ini.');
        }

        $verifyUrl = route('verify.employee-salary', $payment->uuid);
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);
        $terbilang = TerbilangHelper::rupiah((float) $payment->net_salary);

        $pdf = Pdf::setOption([
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'defaultFont' => 'Helvetica',
        ])->setPaper('a4', 'portrait')->loadView('documents.employee_salary_slip_pdf', [
            'payment' => $payment,
            'salary' => $payment->employeeSalary,
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
            'terbilang' => $terbilang,
        ]);

        $cleanEmpName = preg_replace('/[^A-Za-z0-9_-]/', '-', $payment->employeeSalary->employee_name);
        $fileName = "SLIP_GAJI_{$cleanEmpName}_{$payment->payroll_month}_{$payment->payroll_year}.pdf";

        $userName = auth()->user()->name ?? 'User';
        ActivityLogger::log(
            'PDF_EXPORT_SALARY_SLIP',
            "Pengguna {$userName} mencetak / mengunduh Slip Gaji Karyawan {$payment->employeeSalary->employee_name} (Periode {$payment->payroll_month}/{$payment->payroll_year})."
        );

        return $pdf->stream($fileName);
    }

    public function verify(string $uuid)
    {
        $payment = EmployeePayrollPayment::with(['employeeSalary.user', 'employeeSalary.worker', 'creator'])
            ->where('uuid', $uuid)
            ->firstOrFail();

        return view('documents.verify_employee_salary_public', [
            'payment' => $payment,
            'salary' => $payment->employeeSalary,
            'terbilang' => TerbilangHelper::rupiah((float) $payment->net_salary),
        ]);
    }

    private function generateQrBase64(string $url): string
    {
        $svg = QrCode::format('svg')->size(150)->margin(1)->generate($url);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
