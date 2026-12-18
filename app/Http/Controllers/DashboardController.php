<?php

namespace App\Http\Controllers;

use App\Services\BudgetService;
use App\Services\DashboardReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardReportService $reportService,
        private readonly BudgetService $budgetService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $now = now();

        $summary = $this->reportService->getSummary($user, $now);
        $budgetProgress = $this->budgetService->getMonthlyProgress($user, (int) $now->year, (int) $now->month);
        $budgetAlerts = $budgetProgress->filter(fn (array $item) => $item['percentage'] >= 80.0)->values();

        return view('dashboard', [
            'summary' => $summary,
            'budgetProgress' => $budgetProgress,
            'budgetAlerts' => $budgetAlerts,
        ]);
    }
}
