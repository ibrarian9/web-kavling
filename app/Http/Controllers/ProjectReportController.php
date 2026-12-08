<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Unit;
use App\Support\QrCodeHelper;
use App\Support\VerificationToken;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ProjectReportController extends Controller
{
    /**
     * Export PDF Rekapitulasi Pembayaran Lahan Proyek ke Penjual
     */
    public function exportLandPaymentsPdf(int $projectId)
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isFinance())) {
            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses laporan pembayaran lahan proyek.');
        }

        $project = Project::with(['creator', 'payments.creator'])->findOrFail($projectId);
        $payments = $project->payments()->with('creator')->latest('payment_date')->latest('id')->get();

        if ($payments->isEmpty()) {
            return redirect()->route('projects.show', $project->id)->with('error', 'Belum ada data pembayaran lahan untuk proyek ini untuk digenerate PDF.');
        }

        $verifyUrl = route('verify.project-land-payments', [
            'id' => $project->id,
            't' => VerificationToken::make('project-land-payments', $project->id),
        ]);
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);

        $totalPaid = $payments->sum('amount_paid');
        $remaining = max(0, (float)$project->total_project_price - $totalPaid);

        $pdf = Pdf::setOption([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'chroot' => public_path(),
        ])->loadView('projects.land_payments_pdf', [
            'project' => $project,
            'payments' => $payments,
            'totalPaid' => $totalPaid,
            'remaining' => $remaining,
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
            'printedBy' => auth()->user()->name,
            'printedAt' => now()->translatedFormat('d F Y H:i'),
        ]);

        $cleanProjectName = preg_replace('/[^A-Za-z0-9_-]/', '-', strtoupper($project->name));
        $fileName = 'REKAP-PEMBAYARAN-LAHAN-' . $cleanProjectName . '.pdf';
        \App\Services\ActivityLogger::log('PDF_EXPORT_LAND_PAYMENTS', "Pengguna " . auth()->user()->name . " mencetak / mengunduh Rekapitulasi Pembayaran Lahan Proyek {$project->name} PDF.");
        return $pdf->stream($fileName);
    }

    /**
     * Export PDF Rekapitulasi Penjualan & Profit Per Unit Proyek
     */
    public function exportSalesProfitPdf(int $projectId)
    {
        $user = auth()->user();
        if (!$user || (!$user->isSuperAdmin() && !$user->isFinance())) {
            abort(403, 'Akses ditolak. Anda tidak memiliki hak akses laporan penjualan dan profit proyek.');
        }

        $project = Project::findOrFail($projectId);
        $allUnits = Unit::with([
            'proposals',
            'officialDocument.proposal',
            'installment.payments',
            'activeBooking',
            'bookings',
        ])->where('project_id', $project->id)->get();

        if ($allUnits->isEmpty()) {
            return redirect()->route('projects.show', $project->id)->with('error', 'Belum ada data unit kavling pada proyek ini untuk digenerate PDF.');
        }

        $unitPerformances = [];
        $totalSalesRevenue = 0;
        $totalPaidRevenue = 0;
        $totalOutstandingReceivable = 0;
        $totalHppSold = 0;
        $soldCount = 0;

        foreach ($allUnits as $unit) {
            $hpp = (float)$unit->hpp;
            $sellingPrice = 0;
            $paidAmount = 0;
            $buyerName = '-';
            $isSold = in_array($unit->status, ['disetujui', 'booked', 'terjual', 'converted']);

            if ($unit->installment) {
                $sellingPrice = (float)$unit->installment->total_price;
                $paidAmount = (float)$unit->installment->down_payment + (float)$unit->installment->payments->sum('amount_paid');
            } elseif ($unit->final_selling_price > 0) {
                $sellingPrice = (float)$unit->final_selling_price;
            } elseif ($unit->officialDocument) {
                $sellingPrice = (float)($unit->officialDocument->proposal->proposed_price ?? 0);
            } elseif ($prop = $unit->proposals->where('status', 'disetujui')->first()) {
                $sellingPrice = (float)$prop->proposed_price;
            } elseif ($prop = $unit->proposals->first()) {
                $sellingPrice = (float)$prop->proposed_price;
            }

            $booking = $unit->activeBooking ?? $unit->bookings->whereIn('status', ['active', 'converted'])->sortByDesc('id')->first();
            if ($booking) {
                if ($buyerName === '-') {
                    $buyerName = $booking->buyer_name;
                }
                if (!$unit->installment) {
                    if ($sellingPrice <= 0) {
                        $sellingPrice = (float)($booking->total_price ?? $booking->booking_amount);
                    }
                    $paidAmount = (float)$booking->booking_amount + (float)$booking->dp_amount;
                }
            }

            if ($unit->officialDocument && $buyerName === '-') {
                $buyerName = $unit->officialDocument->buyer_name;
            }

            if (!$isSold) {
                $buyerName = '-';
                $paidAmount = 0;
            }

            $remainingAmount = max(0, $sellingPrice - $paidAmount);
            $profit = 0;

            if ($isSold && $sellingPrice > 0) {
                $profit = $sellingPrice - $hpp;
                $totalSalesRevenue += $sellingPrice;
                $totalPaidRevenue += $paidAmount;
                $totalOutstandingReceivable += $remainingAmount;
                $totalHppSold += $hpp;
                $soldCount++;
            }

            $unitPerformances[] = (object)[
                'code' => $unit->code,
                'category' => $unit->category ?? $unit->type,
                'land_area' => $unit->land_area,
                'status' => $unit->status,
                'buyer_name' => $buyerName,
                'selling_price' => $sellingPrice,
                'paid_amount' => $paidAmount,
                'remaining_amount' => $remainingAmount,
                'hpp' => $hpp,
                'profit' => $profit,
                'is_sold' => $isSold,
            ];
        }

        $verifyUrl = route('verify.project-sales-profit', [
            'id' => $project->id,
            't' => VerificationToken::make('project-sales-profit', $project->id),
        ]);
        $qrCodeUrl = $this->generateQrBase64($verifyUrl);

        $pdf = Pdf::setOption([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'chroot' => public_path(),
        ])->loadView('projects.sales_profit_pdf', [
            'project' => $project,
            'unitPerformances' => $unitPerformances,
            'totalUnits' => count($allUnits),
            'soldCount' => $soldCount,
            'totalSalesRevenue' => $totalSalesRevenue,
            'totalPaidRevenue' => $totalPaidRevenue,
            'totalOutstandingReceivable' => $totalOutstandingReceivable,
            'totalHppSold' => $totalHppSold,
            'verifyUrl' => $verifyUrl,
            'qrCodeUrl' => $qrCodeUrl,
            'printedBy' => auth()->user()->name,
            'printedAt' => now()->translatedFormat('d F Y H:i'),
        ]);

        $cleanProjectName = preg_replace('/[^A-Za-z0-9_-]/', '-', strtoupper($project->name));
        $fileName = 'REKAP-PENJUALAN-PROFIT-' . $cleanProjectName . '.pdf';
        \App\Services\ActivityLogger::log('PDF_EXPORT_SALES_PROFIT', "Pengguna " . auth()->user()->name . " mencetak / mengunduh Rekapitulasi Penjualan & Profit Proyek {$project->name} PDF.");
        return $pdf->stream($fileName);
    }

    public function verifyLandPayments(Request $request, int $projectId)
    {
        VerificationToken::verifyOrAbort($request, 'project-land-payments', $projectId);

        $project = Project::with(['payments.creator'])->findOrFail($projectId);
        $payments = $project->payments;

        return view('projects.verify_land_payments_public', [
            'project' => $project,
            'payments' => $payments,
            'totalPaid' => $payments->sum('amount_paid'),
        ]);
    }

    public function verifySalesProfit(Request $request, int $projectId)
    {
        VerificationToken::verifyOrAbort($request, 'project-sales-profit', $projectId);

        $project = Project::with('units')->findOrFail($projectId);

        return view('projects.verify_sales_profit_public', [
            'project' => $project,
            'totalUnits' => $project->units->count(),
            'soldUnits' => $project->units->whereIn('status', ['disetujui', 'booked', 'terjual', 'converted'])->count(),
        ]);
    }

    private function generateQrBase64(string $url): string
    {
        return QrCodeHelper::svgDataUri($url);
    }
}
