<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Collection;

class BudgetService
{
    /**
     * Compute monthly budget progress for all budgets belonging to a user in a period.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getMonthlyProgress(User $user, int $year, int $month): Collection
    {
        $budgets = Budget::query()
            ->with('category')
            ->forUser($user)
            ->forPeriod($year, $month)
            ->get()
            ->sortBy(fn (Budget $b) => $b->category?->name ?? '')
            ->values();

        if ($budgets->isEmpty()) {
            return collect();
        }

        $spentByCategory = Expense::query()
            ->forUser($user)
            ->inMonth($year, $month)
            ->whereIn('category_id', $budgets->pluck('category_id'))
            ->groupBy('category_id')
            ->selectRaw('category_id, SUM(amount) as spent')
            ->pluck('spent', 'category_id');

        return $budgets->map(function (Budget $budget) use ($spentByCategory) {
            $limit = (float) $budget->amount;
            $spent = (float) ($spentByCategory[$budget->category_id] ?? 0);
            $percentage = $limit > 0 ? round(($spent / $limit) * 100, 1) : 0.0;
            $remaining = max(0.0, $limit - $spent);

            if ($percentage >= 100.0) {
                $status = 'danger';
                $statusLabel = 'Budget Exceeded';
            } elseif ($percentage >= 80.0) {
                $status = 'warning';
                $statusLabel = 'Approaching Limit (80%+)';
            } else {
                $status = 'success';
                $statusLabel = 'On Track';
            }

            return [
                'budget' => $budget,
                'limit' => $limit,
                'spent' => $spent,
                'remaining' => $remaining,
                'percentage' => $percentage,
                'progressWidth' => min(100, (int) round($percentage)),
                'status' => $status,
                'statusLabel' => $statusLabel,
            ];
        });
    }
}
