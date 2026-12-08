<?php

namespace App\Http\Controllers;

use App\Models\CashflowTransaction;
use App\Models\Project;
use App\Models\Unit;
use App\Support\VerificationToken;
use Illuminate\Http\Request;

class CashflowVerificationController extends Controller
{
    /**
     * Public Guest Verification Page for Cashflow PDF Reports
     */
    public function verify(Request $request)
    {
        $viewMode = $request->query('view_mode', 'global');
        $projectId = $request->query('project_id');
        $unitId = $request->query('unit_id');
        $month = $request->query('month');

        VerificationToken::verifyOrAbort(
            $request,
            'cashflow',
            VerificationToken::cashflowIdentifier($viewMode, $projectId, $unitId, $month)
        );

        $query = CashflowTransaction::with(['project', 'creator']);

        $project = null;
        $unit = null;

        if ($viewMode === 'project' && $projectId) {
            $query->where('project_id', $projectId);
            $project = Project::find($projectId);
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

        $transactionCount = (clone $query)->count();
        $totalMasuk = (clone $query)->where('type', 'masuk')->sum('amount');
        $totalKeluar = (clone $query)->where('type', 'keluar')->sum('amount');
        $netCashflow = $totalMasuk - $totalKeluar;

        $lastUpdated = (clone $query)->latest('updated_at')->value('updated_at') ?? now();

        return view('cashflow.verify_public', [
            'viewMode' => $viewMode,
            'project' => $project,
            'unit' => $unit,
            'month' => $month,
            'transactionCount' => $transactionCount,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'netCashflow' => $netCashflow,
            'lastUpdated' => $lastUpdated,
        ]);
    }
}
