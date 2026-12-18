<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardReportService
{
    /**
     * Build dashboard KPIs, category breakdown, 6-month trend, and recent transactions.
     *
     * @return array<string, mixed>
     */
    public function getSummary(User $user, ?Carbon $referenceDate = null): array
    {
        $now = ($referenceDate ?? now())->copy();
        $lastMonth = $now->copy()->subMonthNoOverflow();

        $thisMonthTotal = (float) Expense::query()
            ->forUser($user)
            ->inMonth($now->year, $now->month)
            ->sum('amount');

        $lastMonthTotal = (float) Expense::query()
            ->forUser($user)
            ->inMonth($lastMonth->year, $lastMonth->month)
            ->sum('amount');

        $monthChangePercent = null;
        if ($lastMonthTotal > 0) {
            $monthChangePercent = round((($thisMonthTotal - $lastMonthTotal) / $lastMonthTotal) * 100, 1);
        }

        $categoryRows = Expense::query()
            ->forUser($user)
            ->inMonth($now->year, $now->month)
            ->join('categories', 'expenses.category_id', '=', 'categories.id')
            ->groupBy('categories.id', 'categories.name', 'categories.color', 'categories.icon')
            ->select([
                'categories.id',
                'categories.name',
                'categories.color',
                'categories.icon',
                DB::raw('SUM(expenses.amount) as total'),
            ])
            ->orderByDesc('total')
            ->get();

        $topCategory = $categoryRows->first();

        $categoryChart = [
            'labels' => $categoryRows->pluck('name')->values()->all(),
            'values' => $categoryRows->pluck('total')->map(fn ($v) => round((float) $v, 2))->values()->all(),
            'colors' => $categoryRows->pluck('color')->values()->all(),
        ];

        $sixMonthTrend = $this->buildSixMonthTrend($user, $now);

        $recentTransactions = Expense::query()
            ->with('category')
            ->forUser($user)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return [
            'currentMonthLabel' => $now->format('F Y'),
            'lastMonthLabel' => $lastMonth->format('F Y'),
            'thisMonthTotal' => $thisMonthTotal,
            'lastMonthTotal' => $lastMonthTotal,
            'monthChangePercent' => $monthChangePercent,
            'topCategory' => $topCategory,
            'categoryBreakdown' => $categoryRows,
            'categoryChart' => $categoryChart,
            'sixMonthTrend' => $sixMonthTrend,
            'recentTransactions' => $recentTransactions,
        ];
    }

    /**
     * Aggregate monthly totals for the trailing 6 months (including current month).
     *
     * @return array{labels: array<int, string>, values: array<int, float>}
     */
    private function buildSixMonthTrend(User $user, Carbon $now): array
    {
        $startMonth = $now->copy()->startOfMonth()->subMonths(5);
        $endMonth = $now->copy()->endOfMonth();

        $driver = DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', date)"
            : "DATE_FORMAT(date, '%Y-%m')";

        $monthlyTotals = Expense::query()
            ->forUser($user)
            ->whereDate('date', '>=', $startMonth->toDateString())
            ->whereDate('date', '<=', $endMonth->toDateString())
            ->select([
                DB::raw("{$monthExpr} as ym"),
                DB::raw('SUM(amount) as total'),
            ])
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $labels = [];
        $values = [];

        for ($i = 0; $i < 6; $i++) {
            $cursor = $startMonth->copy()->addMonths($i);
            $ym = $cursor->format('Y-m');
            $labels[] = $cursor->format('M Y');
            $values[] = round((float) ($monthlyTotals[$ym] ?? 0), 2);
        }

        return [
            'labels' => $labels,
            'values' => $values,
        ];
    }
}
