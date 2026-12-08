<?php

namespace App\Http\Controllers;

use App\Models\CashflowTransaction;
use App\Models\Project;
use App\Models\Unit;
use App\Services\ActivityLogger;
use App\Support\QrCodeHelper;
use App\Support\VerificationToken;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashflowReportController extends Controller
{
    public function exportPdf(Request $request)
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isFinance())) {
            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses mengunduh laporan arus kas.');
        }

        $viewMode = $request->query('view_mode', 'global');
        $projectId = $request->query('project_id');
        $unitId = $request->query('unit_id');
        $month = $request->query('month'); // format YYYY-MM

        $query = CashflowTransaction::with(['project', 'creator']);

        $project = null;
        $unit = null;

        if ($viewMode === 'project' && $projectId) {
            if ($projectId === 'non_project') {
                $query->whereNull('project_id');
            } else {
                $query->where('project_id', $projectId);
                $project = Project::find($projectId);
            }
        }

        if ($unitId) {
            $unit = Unit::with('project')->find($unitId);
            if ($unit) {
                $query->forUnit($unit);
            }
        }

        if ($month) {
            $parts = explode('-', $month);
            if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                $mStart = \Carbon\Carbon::createFromDate((int) $parts[0], (int) $parts[1], 1)->startOfMonth()->toDateString();
                $mEnd = \Carbon\Carbon::createFromDate((int) $parts[0], (int) $parts[1], 1)->endOfMonth()->toDateString();
                $query->whereBetween('transaction_date', [$mStart, $mEnd]);
            }
        }

        $transactions = (clone $query)->latest('transaction_date')->latest('id')->get();
        $totalMasuk = (clone $query)->where('type', 'masuk')->sum('amount');
        $totalKeluar = (clone $query)->where('type', 'keluar')->sum('amount');
        $netCashflow = $totalMasuk - $totalKeluar;

        $cfToken = VerificationToken::make(
            'cashflow',
            VerificationToken::cashflowIdentifier($viewMode, $projectId, $unitId, $month)
        );
        $verifyUrl = route('verify.cashflow', array_filter([
            'view_mode' => $viewMode,
            'project_id' => $projectId,
            'unit_id' => $unitId,
            'month' => $month,
            't' => $cfToken,
        ], fn ($v) => $v !== null && $v !== ''));
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);

        $pdf = Pdf::setOption([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'chroot' => public_path(),
        ])->loadView('cashflow.report_pdf', [
            'transactions' => $transactions,
            'viewMode' => $viewMode,
            'project' => $project,
            'unit' => $unit,
            'month' => $month,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'netCashflow' => $netCashflow,
            'printedBy' => $user->name,
            'printedAt' => now()->translatedFormat('d F Y H:i'),
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
        ]);

        $fileName = 'Laporan-Arus-Kas-' . ($month ?: date('Y-m')) . '.pdf';
        
        ActivityLogger::log(
            'PDF_EXPORT_CASHFLOW_REPORT',
            "Pengguna {$user->name} mencetak / mengunduh Laporan Arus Kas Global ({$fileName}) PDF."
        );

        return $pdf->stream($fileName);
    }

    private function generateQrBase64(string $url): string
    {
        return QrCodeHelper::svgDataUri($url);
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isFinance())) {
            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses mengunduh laporan arus kas.');
        }

        $viewMode = $request->query('view_mode', 'global');
        $projectId = $request->query('project_id');
        $unitId = $request->query('unit_id');
        $month = $request->query('month');

        $query = CashflowTransaction::with(['project', 'creator']);

        if ($viewMode === 'project' && $projectId) {
            $query->where('project_id', $projectId);
        }

        if ($unitId) {
            $unit = Unit::find($unitId);
            if ($unit) {
                $query->forUnit($unit);
            }
        }

        if ($month) {
            $parts = explode('-', $month);
            if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                $mStart = \Carbon\Carbon::createFromDate((int) $parts[0], (int) $parts[1], 1)->startOfMonth()->toDateString();
                $mEnd = \Carbon\Carbon::createFromDate((int) $parts[0], (int) $parts[1], 1)->endOfMonth()->toDateString();
                $query->whereBetween('transaction_date', [$mStart, $mEnd]);
            }
        }

        $transactions = $query->latest('transaction_date')->latest('id')->get();
        $fileName = 'Laporan-Arus-Kas-' . ($month ?: date('Y-m')) . '.csv';

        ActivityLogger::log(
            'EXCEL_EXPORT_CASHFLOW_REPORT',
            "Pengguna {$user->name} mengunduh data Ekspor Arus Kas CSV/Excel ({$fileName})."
        );

        $response = new StreamedResponse(function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            // Add UTF-8 BOM for Microsoft Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header row
            fputcsv($handle, [
                'No',
                'Tanggal Mutasi',
                'Nama Proyek',
                'Tipe Transaksi',
                'Kategori',
                'Keterangan / Deskripsi',
                'Nominal (Rp)',
                'Petugas Pencatat',
            ]);

            $no = 1;
            foreach ($transactions as $trx) {
                fputcsv($handle, [
                    $no++,
                    $trx->transaction_date ? $trx->transaction_date->format('d/m/Y') : '-',
                    $trx->project->name ?? 'Global',
                    $trx->type === 'masuk' ? 'Pemasukan (Masuk)' : 'Pengeluaran (Keluar)',
                    str_replace('_', ' ', ucfirst($trx->category)),
                    $trx->description,
                    ($trx->type === 'masuk' ? '' : '-') . (float)$trx->amount,
                    $trx->creator->name ?? 'System',
                ]);
            }

            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $fileName . '"');

        return $response;
    }
}
