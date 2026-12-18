# Phase 1: Project Scaffolding, Bootstrap Setup & Database Design

## Goal
Establish the Laravel foundation, compile Bootstrap 5.3 + Bootstrap Icons + Chart.js locally via Vite (without CDNs), design the relational database schema with proper foreign keys and indexes, and build models, factories, seeders, and INR currency formatting.

## Workflow & Implementation Details

### 1. Laravel & Auth Scaffolding
- Scaffolded Laravel 12 (`laravel/laravel`) and installed `laravel/ui` (`^4.6`).
- Generated Bootstrap authentication scaffolding (`php artisan ui bootstrap --auth`) providing Login, Register, Logout, and Password Reset flows.
- Configured post-auth redirects in `app/Http/Controllers/Auth/LoginController.php` and `app/Http/Controllers/Auth/RegisterController.php` to `/dashboard`.

### 2. Frontend Asset Pipeline (Vite, No CDN)
- Updated `package.json` to include:
  - `bootstrap` (`^5.3.3`) — required for native `[data-bs-theme="dark"]` support
  - `@popperjs/core` (`^2.11.8`)
  - `bootstrap-icons` (`^1.11.3`)
  - `chart.js` (`^4.4.7`)
  - `sass` and `vite`
- Removed external CDN font imports from `resources/sass/app.scss` and `resources/views/layouts/app.blade.php`, replacing them with a clean system font stack in `resources/sass/_variables.scss`.

### 3. Database Schema & Migrations
All monetary columns use `DECIMAL(12,2)` (never `float`/`double`) to guarantee exact paisa precision.

```mermaid
erDiagram
    USERS ||--o{ CATEGORIES : owns
    USERS ||--o{ EXPENSES : records
    USERS ||--o{ BUDGETS : sets
    USERS ||--o{ RECURRING_EXPENSES : schedules
    CATEGORIES ||--o{ EXPENSES : categorizes
    CATEGORIES ||--o{ BUDGETS : limits
    CATEGORIES ||--o{ RECURRING_EXPENSES : categorizes
    RECURRING_EXPENSES ||--o{ EXPENSES : generates
```

- **`2026_12_18_000001_create_categories_table.php`**
  - `user_id` is nullable (`null` = seeded system default category; non-null = custom per-user category).
  - `color` (`#RRGGBB`), `icon` (`bi-*`), `is_default` flag, and unique constraint on `(user_id, name)`.
- **`2026_12_18_000002_create_recurring_expenses_table.php`**
  - Created before `expenses` so `expenses.recurring_expense_id` can reference it with a foreign key (`nullOnDelete()`).
  - Indexed on `(user_id, is_active)` and `(is_active, next_run_date)` for fast scheduler lookups.
- **`2026_12_18_000003_create_expenses_table.php`**
  - Foreign keys to `users` (`cascadeOnDelete`), `categories` (`restrictOnDelete`), and `recurring_expenses` (`nullOnDelete`).
  - Composite index on `expenses(user_id, date)` for fast dashboard and date-range queries, plus indexes on `(user_id, category_id)` and `(user_id, payment_method)`.
- **`2026_12_18_000004_create_budgets_table.php`**
  - Unique constraint on `(user_id, category_id, year, month)` to prevent duplicate monthly budgets per category.

### 4. Models, Currency Helper, Factories & Seeders
- `app/Support/Currency.php`: `Currency::formatInr()` implements deterministic Indian lakh/crore grouping (`₹1,23,456.78`).
- `app/Models/Category.php`, `Expense.php`, `Budget.php`, `RecurringExpense.php`, `User.php`: define relationships, `$fillable` mass-assignment protection, casts (`amount => 'decimal:2'`, `date => 'date'`), and reusable query scopes (`forUser`, `inMonth`, `filter`, `due`).
- `database/seeders/CategorySeeder.php`: seeds 11 default categories (safe to run repeatedly in production via `firstOrCreate`).
- `database/seeders/DemoDataSeeder.php`: seeds a local demo account (`demo@expensetracker.test` / `password`) with 6 months of realistic INR data (only invoked by `DatabaseSeeder` in `local`/`testing` environments).

## Files Created / Modified
- `package.json`, `resources/sass/_variables.scss`, `resources/sass/app.scss`, `resources/js/app.js`
- `database/migrations/2026_12_18_000001_create_categories_table.php`
- `database/migrations/2026_12_18_000002_create_recurring_expenses_table.php`
- `database/migrations/2026_12_18_000003_create_expenses_table.php`
- `database/migrations/2026_12_18_000004_create_budgets_table.php`
- `app/Support/Currency.php`
- `app/Models/User.php`, `Category.php`, `Expense.php`, `Budget.php`, `RecurringExpense.php`
- `database/factories/CategoryFactory.php`, `ExpenseFactory.php`, `BudgetFactory.php`, `RecurringExpenseFactory.php`
- `database/seeders/CategorySeeder.php`, `DemoDataSeeder.php`, `DatabaseSeeder.php`

## Commands Run
```bash
composer require laravel/ui --no-interaction
php artisan ui bootstrap --auth --no-interaction
npm install
npm run build
php artisan migrate:fresh --seed
```

## How to Verify
1. Confirm `public/build/manifest.json` exists after `npm run build`.
2. Run `php artisan migrate:fresh --seed` and verify all migrations and `CategorySeeder` complete without errors.
3. Run `php artisan test --filter=CurrencyTest` to verify INR formatting.
