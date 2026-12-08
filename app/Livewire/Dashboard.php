<?php

namespace App\Livewire;

use App\Models\Booking;
use App\Models\CashflowTransaction;
use App\Models\DailyActivityReport;
use App\Models\EmployeeSalary;
use App\Models\PriceProposal;
use App\Models\Project;
use App\Models\Unit;
use App\Models\Worker;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();
        $isExecutiveFinance = !$user->isMarketing() && !$user->isAdmin() && !$user->isPengawasProject();

        // 1. Core KPIs (batched aggregate queries instead of repeated full-table counts)
        $totalProjects = Project::where('status', 'aktif')->count();

        $unitStats = Unit::query()
            ->selectRaw("
                COUNT(*) as total_units,
                SUM(CASE WHEN status = 'tersedia' THEN 1 ELSE 0 END) as available_units,
                SUM(CASE WHEN status IN ('booked', 'booking', 'dibooking', 'menunggu_persetujuan') THEN 1 ELSE 0 END) as booked_units,
                SUM(CASE WHEN status IN ('terjual', 'disetujui', 'converted', 'lunas') THEN 1 ELSE 0 END) as sold_units
            ")
            ->first();
        $totalUnits = (int) ($unitStats->total_units ?? 0);
        $availableUnits = (int) ($unitStats->available_units ?? 0);
        $bookedUnits = (int) ($unitStats->booked_units ?? 0);
        $soldUnits = (int) ($unitStats->sold_units ?? 0);

        $pendingProposalsCount = 0;
        $approvedProposalsCount = 0;
        if ($user->isFounder() || $user->isSupervisor()) {
            $proposalStats = PriceProposal::query()
                ->selectRaw("
                    SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as pending_count,
                    SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as approved_count
                ")
                ->first();
            $pendingProposalsCount = (int) ($proposalStats->pending_count ?? 0);
            $approvedProposalsCount = (int) ($proposalStats->approved_count ?? 0);
        }

        // 2. Financial Metrics (only queried for Founder / Finance / Supervisor)
        $totalCashIn = 0.0;
        $totalCashOut = 0.0;
        $netCashflow = 0.0;
        $totalBookingAmount = 0.0;
        $totalBookingsCount = 0;
        $chartLabels = [];
        $chartMasuk = [];
        $chartKeluar = [];

        if ($isExecutiveFinance) {
            $cashStats = CashflowTransaction::query()
                ->selectRaw("
                    COALESCE(SUM(CASE WHEN type = 'masuk' THEN amount ELSE 0 END), 0) as total_in,
                    COALESCE(SUM(CASE WHEN type = 'keluar' THEN amount ELSE 0 END), 0) as total_out
                ")
                ->first();
            $totalCashIn = (float) ($cashStats->total_in ?? 0);
            $totalCashOut = (float) ($cashStats->total_out ?? 0);
            $netCashflow = $totalCashIn - $totalCashOut;

            $bookingStats = Booking::query()
                ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(booking_amount), 0) as total_amount')
                ->first();
            $totalBookingAmount = (float) ($bookingStats->total_amount ?? 0);
            $totalBookingsCount = (int) ($bookingStats->total_count ?? 0);

            $sixMonthsAgo = now()->subMonths(5)->startOfMonth()->toDateString();
            $monthlySums = CashflowTransaction::where('transaction_date', '>=', $sixMonthsAgo)
                ->selectRaw('YEAR(transaction_date) as year_num, MONTH(transaction_date) as month_num, type, SUM(amount) as total')
                ->groupBy('year_num', 'month_num', 'type')
                ->get();

            for ($i = 5; $i >= 0; $i--) {
                $date = now()->subMonths($i);
                $month = (int)$date->month;
                $year = (int)$date->year;

                $chartLabels[] = $date->translatedFormat('M Y');

                $mMasuk = $monthlySums->first(fn($item) => (int)$item->year_num === $year && (int)$item->month_num === $month && $item->type === 'masuk')?->total ?? 0;
                $mKeluar = $monthlySums->first(fn($item) => (int)$item->year_num === $year && (int)$item->month_num === $month && $item->type === 'keluar')?->total ?? 0;

                $chartMasuk[] = (float)$mMasuk;
                $chartKeluar[] = (float)$mKeluar;
            }
        }

        // 3. Worker & Field Metrics (only queried for Admin & Pengawas Project)
        $activeWorkersCount = ($user->isAdmin() || $user->isPengawasProject())
            ? Worker::where('status', 'active')->count()
            : 0;

        // 4. Marketing Specific Metrics (only queried for Marketing)
        $marketingDailyReportCount = 0;
        $marketingHotDealsCount = 0;
        if ($user->isMarketing()) {
            $hotStagesPlaceholders = implode(',', array_fill(0, count(DailyActivityReport::HOT_DEAL_STAGES), '?'));
            $darQuery = DailyActivityReport::query()
                ->where('user_id', $user->id)
                ->selectRaw("COUNT(*) as total_count, SUM(CASE WHEN lead_stage IN ({$hotStagesPlaceholders}) THEN 1 ELSE 0 END) as hot_count", DailyActivityReport::HOT_DEAL_STAGES)
                ->first();
            $marketingDailyReportCount = (int) ($darQuery->total_count ?? 0);
            $marketingHotDealsCount = (int) ($darQuery->hot_count ?? 0);
        }

        // 5. Recent Data Feeds (scoped strictly to what the active role renders)
        $recentDailyReports = collect();
        if ($user->isMarketing() || $user->isAdmin() || $user->isFounder()) {
            $recentDailyReports = DailyActivityReport::with(['user', 'project', 'unit'])
                ->when($user->isMarketing(), fn ($q) => $q->where('user_id', $user->id))
                ->latest('report_date')
                ->latest('id')
                ->take(5)
                ->get();
        }

        $recentProposals = $isExecutiveFinance
            ? PriceProposal::with(['unit.project', 'proposer', 'approvals.approver'])
                ->latest()
                ->take(5)
                ->get()
            : collect();

        $recentUnits = Unit::with('project')
            ->latest()
            ->take(5)
            ->get();

        // Total Selling Price Inventory (only rendered on Admin KPI card)
        $totalUnitsSellingPrice = $user->isAdmin()
            ? (float) DB::table('units')
                ->leftJoin('projects', 'units.project_id', '=', 'projects.id')
                ->where('units.category', '!=', 'infrastruktur')
                ->selectRaw('COALESCE(SUM(CASE WHEN units.hpp > 0 THEN units.hpp ELSE COALESCE(projects.base_price, 0) + COALESCE(units.excess_cost, 0) END), 0) as total_selling_price')
                ->value('total_selling_price')
            : 0.0;

        // 7. Employee Salary Info for Non-Founder and Non-Admin Users
        $userSalary = null;
        $latestSalaryPayment = null;
        if (!$user->isFounder() && !$user->isAdmin()) {
            $userSalary = EmployeeSalary::with(['payrollPayments' => fn($q) => $q->latest('payment_date')])
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                      ->orWhere('employee_name', $user->name);
                })
                ->first();

            if ($userSalary) {
                $latestSalaryPayment = $userSalary->payrollPayments->first();
            }
        }

        // 8. Field & Operational Metrics (only rendered for Pengawas Project)
        $recentMaterialPurchases = $user->isPengawasProject()
            ? \App\Models\WeeklyMaterialPurchase::with(['project', 'unit.project'])
                ->latest('purchase_date')
                ->take(5)
                ->get()
            : collect();

        $totalMaterialPurchasesThisMonth = $user->isPengawasProject()
            ? (float) \App\Models\WeeklyMaterialPurchase::whereBetween('purchase_date', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])->sum('total_price')
            : 0.0;

        $activeWorkerAssignments = collect();

        $pageTitle = 'Dashboard Executive & Keuangan';
        if ($user->isAdmin() || $user->isPengawasProject()) {
            $pageTitle = 'Dashboard Operasional & Lapangan';
        } elseif ($user->isMarketing()) {
            $pageTitle = 'Dashboard Aktivitas Sales & Marketing';
        }

        return view('livewire.dashboard', [
            'user' => $user,
            'userSalary' => $userSalary,
            'latestSalaryPayment' => $latestSalaryPayment,
            'totalProjects' => $totalProjects,
            'totalUnits' => $totalUnits,
            'availableUnits' => $availableUnits,
            'bookedUnits' => $bookedUnits,
            'soldUnits' => $soldUnits,
            'pendingProposalsCount' => $pendingProposalsCount,
            'approvedProposalsCount' => $approvedProposalsCount,
            'totalCashIn' => $totalCashIn,
            'totalCashOut' => $totalCashOut,
            'netCashflow' => $netCashflow,
            'totalBookingAmount' => $totalBookingAmount,
            'totalBookingsCount' => $totalBookingsCount,
            'activeWorkersCount' => $activeWorkersCount,
            'marketingDailyReportCount' => $marketingDailyReportCount,
            'marketingHotDealsCount' => $marketingHotDealsCount,
            'recentProposals' => $recentProposals,
            'recentUnits' => $recentUnits,
            'recentDailyReports' => $recentDailyReports,
            'recentMaterialPurchases' => $recentMaterialPurchases,
            'totalMaterialPurchasesThisMonth' => $totalMaterialPurchasesThisMonth,
            'totalUnitsSellingPrice' => $totalUnitsSellingPrice,
            'activeWorkerAssignments' => $activeWorkerAssignments,
            'chartLabels' => $chartLabels,
            'chartMasuk' => $chartMasuk,
            'chartKeluar' => $chartKeluar,
        ])->layout('components.layouts.app', ['title' => $pageTitle]);
    }
}

