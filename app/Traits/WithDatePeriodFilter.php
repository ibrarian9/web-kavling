<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

trait WithDatePeriodFilter
{
    public string $datePeriod = 'all'; // 'all', 'today', 'yesterday', 'this_week', 'this_month', 'last_month', 'this_year', 'custom'
    public string $startDate = '';
    public string $endDate = '';

    public function setDatePeriod(string $period): void
    {
        $this->datePeriod = $period;
        if ($period !== 'custom') {
            $this->startDate = '';
            $this->endDate = '';
        }
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    public function updatedDatePeriod(): void
    {
        if ($this->datePeriod !== 'custom') {
            $this->startDate = '';
            $this->endDate = '';
        }
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    public function updatedStartDate(): void
    {
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    public function updatedEndDate(): void
    {
        if (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    /**
     * Apply date period filter to an Eloquent query builder.
     * Supports custom period, startDate, and endDate parameters for multi-tab support.
     */
    public function applyDatePeriodFilter(
        Builder $query,
        string $column = 'created_at',
        ?string $period = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): Builder {
        $activePeriod = $period ?? $this->datePeriod;
        $activeStart = $startDate ?? $this->startDate;
        $activeEnd = $endDate ?? $this->endDate;

        $isDateTime = $column === 'created_at' || $column === 'updated_at' || str_ends_with($column, '_at');
        $range = static function (Carbon $start, Carbon $end) use ($isDateTime): array {
            return $isDateTime
                ? [$start->copy()->startOfDay()->toDateTimeString(), $end->copy()->endOfDay()->toDateTimeString()]
                : [$start->toDateString(), $end->toDateString()];
        };

        switch ($activePeriod) {
            case 'today':
                return $query->whereBetween($column, $range(Carbon::today(), Carbon::today()));

            case 'yesterday':
                return $query->whereBetween($column, $range(Carbon::yesterday(), Carbon::yesterday()));

            case 'this_week':
                return $query->whereBetween($column, $range(Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()));

            case 'this_month':
                return $query->whereBetween($column, $range(Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()));

            case 'last_month':
                $lastMonth = Carbon::now()->subMonth();
                return $query->whereBetween($column, $range($lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()));

            case 'this_year':
                return $query->whereBetween($column, $range(Carbon::now()->startOfYear(), Carbon::now()->endOfYear()));

            case 'custom':
                if (!empty($activeStart) && !empty($activeEnd)) {
                    $s = Carbon::parse(min($activeStart, $activeEnd));
                    $e = Carbon::parse(max($activeStart, $activeEnd));
                    return $query->whereBetween($column, $range($s, $e));
                } elseif (!empty($activeStart)) {
                    $s = Carbon::parse($activeStart);
                    return $query->where($column, '>=', $isDateTime ? $s->startOfDay()->toDateTimeString() : $s->toDateString());
                } elseif (!empty($activeEnd)) {
                    $e = Carbon::parse($activeEnd);
                    return $query->where($column, '<=', $isDateTime ? $e->endOfDay()->toDateTimeString() : $e->toDateString());
                }
                return $query;

            case 'all':
            default:
                return $query;
        }
    }
}
