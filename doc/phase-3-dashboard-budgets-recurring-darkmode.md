# Phase 3: Dashboard Analytics, Chart.js, Budgets, Recurring Scheduler & Dark Mode

## Goal
Build the financial dashboard with SQL aggregations and Chart.js visualizations, monthly category budgets with 80%/100% progress alerts, automated recurring expenses via the Laravel Scheduler, and a Bootstrap 5.3 dark mode toggle.

## Workflow & Implementation Details

### 1. Dashboard Analytics (`app/Services/DashboardReportService.php` & `DashboardController.php`)
- Computes all dashboard metrics via scoped SQL queries:
  - **This Month Total** and **Last Month Total** (`SUM(amount)`)
  - **Month-over-Month % Change**
  - **Top Category** (current month `GROUP BY category_id` ordered descending)
  - **Category Donut Chart** (`labels`, `values`, `colors`)
  - **6-Month Spending Trend Bar Chart** using driver-compatible month grouping (`strftime('%Y-%m', date)` on SQLite, `DATE_FORMAT(date, '%Y-%m')` on MySQL)
  - **Recent Transactions** (latest 5 expenses with eager-loaded `category`)
- `resources/js/charts.js` initializes the Chart.js Donut and Bar charts from `data-chart` JSON attributes and re-renders axis/legend colors automatically when `theme:changed` fires.

### 2. Monthly Budgets (`app/Services/BudgetService.php` & `BudgetController.php`)
- `BudgetService::getMonthlyProgress()` fetches budgets for `(year, month)` and aggregates monthly spending per category in a single `GROUP BY category_id` query (zero N+1 queries).
- Threshold classification:
  - `< 80%`: `success` (`On Track`, green progress bar)
  - `80% – 99.9%`: `warning` (`Approaching Limit (80%+)`, yellow progress bar + dashboard alert banner)
  - `>= 100%`: `danger` (`Budget Exceeded`, red progress bar + dashboard alert banner)
- Form requests (`StoreBudgetRequest`, `UpdateBudgetRequest`) enforce one budget per `(user_id, category_id, year, month)`.

### 3. Recurring Expenses & Scheduler (`ProcessRecurringExpenses` + `routes/console.php`)
- `RecurringExpenseController` supports creating, editing, deleting, and pausing/resuming (`PATCH /recurring-expenses/{recurring_expense}/toggle`) schedules across `daily`, `weekly`, `monthly`, and `yearly` frequencies.
- `app/Console/Commands/ProcessRecurringExpenses.php` (`app:process-recurring-expenses`):
  - Accepts `--date=YYYY-MM-DD` (defaults to today).
  - Wraps each due schedule in `DB::transaction()` with `lockForUpdate()` to prevent duplicate expense creation under concurrent runs.
  - Creates linked `Expense` rows (`recurring_expense_id`), updates `last_run_date`, and advances `next_run_date` using overflow-safe Carbon helpers (`addMonthNoOverflow()`, `addYearNoOverflow()`).
- Scheduled daily at `00:05` in `routes/console.php` with `->withoutOverlapping()`.

### 4. Dark Mode Toggle (`resources/js/theme.js`)
- Persists theme choice (`light` or `dark`) in `localStorage`, defaulting to `prefers-color-scheme` on first visit.
- Sets `data-bs-theme` on `<html>` so all Bootstrap 5.3 surfaces, tables, forms, modals, and cards adapt automatically, and dispatches `theme:changed` so Chart.js updates grid/label colors live.

## Files Created / Modified
- `app/Services/DashboardReportService.php`, `BudgetService.php`
- `app/Http/Controllers/DashboardController.php`, `BudgetController.php`, `RecurringExpenseController.php`
- `app/Http/Requests/StoreBudgetRequest.php`, `UpdateBudgetRequest.php`, `StoreRecurringExpenseRequest.php`, `UpdateRecurringExpenseRequest.php`
- `app/Console/Commands/ProcessRecurringExpenses.php`
- `routes/web.php`, `routes/console.php`
- `resources/js/charts.js`, `resources/js/theme.js`
- `resources/views/dashboard.blade.php`
- `resources/views/budgets/{index,create,edit}.blade.php`
- `resources/views/recurring/{index,create,edit}.blade.php`

## Commands Run
```bash
npm run build
php artisan app:process-recurring-expenses
php artisan schedule:list
```

## How to Verify
1. Visit `/dashboard` to inspect KPI cards, Donut Chart, 6-Month Bar Chart, and Recent Transactions.
2. Create a budget on `/budgets` and add expenses exceeding 80% and 100% of the limit to verify progress bar colors and the Dashboard alert banner.
3. Create a recurring schedule with `start_date` = today and run `php artisan app:process-recurring-expenses` — verify an expense is created and `next_run_date` advances.
4. Click the Moon/Sun toggle in the navbar to verify Dark Mode and Chart.js re-theming.
