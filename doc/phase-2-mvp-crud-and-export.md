# Phase 2: MVP Features — Auth, Policies, Expense & Category CRUD, Filters & CSV Export

## Goal
Implement strict per-user authorization, Expense and Category CRUD with Form Request validation, multi-criteria filtering + search + pagination, reusable Blade UI components, and filtered CSV export.

## Workflow & Implementation Details

### 1. Authorization & User Isolation (`app/Policies/`)
- **`ExpensePolicy`**: `view`, `update`, and `delete` strictly require `$expense->user_id === $user->id`.
- **`CategoryPolicy`**: `view` permits system defaults (`user_id === null`) or user-owned categories (`$category->user_id === $user->id`). `update` and `delete` strictly require `$category->user_id !== null && $category->user_id === $user->id` so users cannot modify or delete shared default categories or other users' categories.
- **`BudgetPolicy` & `RecurringExpensePolicy`**: strictly enforce `$model->user_id === $user->id`.

### 2. Validation (`app/Http/Requests/`)
- **`StoreExpenseRequest` & `UpdateExpenseRequest`**:
  - Validates `amount` (`numeric|min:0.01|max:999999999.99`), `date`, `payment_method` (`cash`, `upi`, `card`, `bank`), and `note` (`max:500`).
  - Validates `category_id` using `Rule::exists('categories', 'id')->where(...)` scoped to `user_id = auth()->id() OR user_id IS NULL`. This prevents cross-tenant category ID injection.
- **`StoreCategoryRequest` & `UpdateCategoryRequest`**:
  - Validates hex color (`/^#[0-9A-Fa-f]{6}$/`), Bootstrap icon class (`/^bi-[a-z0-9-]+$/`), and per-user unique name (ignoring the edited model on update).

### 3. Thin Controllers & Eager Loading
- **`ExpenseController`** (`app/Http/Controllers/ExpenseController.php`):
  - `index()` applies `forUser($user)->filter($filters)` and eager-loads `with('category')` to eliminate N+1 queries while paginating 15 rows per page with `withQueryString()`.
  - `export()` delegates directly to `ExpenseExportService::streamCsv()`.
- **`CategoryController`** (`app/Http/Controllers/CategoryController.php`):
  - Lists custom categories and default categories separately with `withCount(['expenses' => fn ($q) => $q->where('user_id', $user->id)])`.
  - Prevents deleting categories referenced by existing expenses or recurring schedules.

### 4. CSV Export (`app/Services/ExpenseExportService.php`)
- Streams filtered, user-scoped expenses in chunks of 500 rows (`chunk(500)`) directly to `php://output` using `response()->streamDownload()`.
- Writes a UTF-8 BOM (`\xEF\xBB\xBF`) so Excel opens INR/Unicode text cleanly.
- Neutralizes CSV formula injection (`=`, `+`, `-`, `@`, `\t`, `\r`) by prefixing a single quote `'`.

### 5. Reusable Blade Components (`resources/views/components/`)
- `<x-alert />`: Displays `success`, `error`, `status` flash messages and validation error lists.
- `<x-stat-card />`: KPI summary card with icon and trend subtitle.
- `<x-empty-state />`: Friendly empty-state placeholder with call-to-action button.
- `<x-expense-form />`: Shared create/edit expense form with INR prefix.
- `<x-delete-modal />`: Bootstrap 5 confirmation modal wired via `resources/js/modals.js` (no inline JavaScript).

## Files Created / Modified
- `app/Policies/ExpensePolicy.php`, `CategoryPolicy.php`, `BudgetPolicy.php`, `RecurringExpensePolicy.php`
- `app/Http/Requests/StoreExpenseRequest.php`, `UpdateExpenseRequest.php`, `StoreCategoryRequest.php`, `UpdateCategoryRequest.php`
- `app/Services/ExpenseExportService.php`
- `app/Http/Controllers/ExpenseController.php`, `CategoryController.php`
- `resources/views/layouts/app.blade.php`, `resources/views/welcome.blade.php`
- `resources/views/components/{alert,stat-card,empty-state,expense-form,delete-modal}.blade.php`
- `resources/views/expenses/{index,create,edit}.blade.php`
- `resources/views/categories/{index,create,edit}.blade.php`
- `resources/js/modals.js`

## Commands Run
```bash
php artisan route:list --except-vendor
npm run build
```

## How to Verify
1. Start the local server (`php artisan serve`) and register two users (User A and User B).
2. Create expenses and a custom category as User A, filter by date/category/payment method/search, and click **Export CSV**.
3. Copy an edit URL (`/expenses/{id}/edit`) from User A and attempt to visit it while logged in as User B — verify HTTP `403 Forbidden`.
4. Run `php artisan test --filter=ExpenseCrudTest` and `php artisan test --filter=UserIsolationTest`.
