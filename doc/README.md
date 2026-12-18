# Expense Tracker — Developer Documentation

Welcome to the developer documentation for the **Expense Tracker** web application. This folder documents the architecture, engineering workflow, and phase-by-phase implementation of the project.

## Architecture Overview

The application follows a clean, layered Laravel MVC architecture:

- **HTTP Layer (`app/Http/Controllers/`, `app/Http/Requests/`, `app/Http/Middleware/`)**
  - Controllers are kept thin and delegate business/aggregation logic to dedicated Service classes.
  - Validation and category ownership checks live in Form Request classes.
  - `SecurityHeaders` middleware appends defensive HTTP headers to all web responses.
- **Authorization Layer (`app/Policies/`)**
  - `ExpensePolicy`, `CategoryPolicy`, `BudgetPolicy`, and `RecurringExpensePolicy` enforce strict per-user data isolation.
- **Service Layer (`app/Services/`)**
  - `DashboardReportService`: SQL-level monthly totals, month-over-month comparison, top category, 6-month trend, and recent transactions.
  - `BudgetService`: Single-query monthly spending aggregation per category with 80% warning and 100% exceeded status thresholds.
  - `ExpenseExportService`: Memory-safe chunked CSV streaming with UTF-8 BOM and spreadsheet formula sanitization.
- **Domain & Support (`app/Models/`, `app/Support/`, `app/Console/Commands/`)**
  - Eloquent models (`User`, `Category`, `Expense`, `Budget`, `RecurringExpense`) with `DECIMAL(12,2)` money casts, query scopes, and relationships.
  - `App\Support\Currency::formatInr()` for deterministic Indian numbering (`₹1,23,456.78`).
  - `ProcessRecurringExpenses` (`app:process-recurring-expenses`) scheduled daily via `routes/console.php`.
- **Frontend (`resources/sass/`, `resources/js/`, `resources/views/`)**
  - Bootstrap 5.3, Bootstrap Icons, and Chart.js bundled locally through Vite (zero CDN dependencies).
  - Reusable Blade components (`alert`, `stat-card`, `empty-state`, `expense-form`, `delete-modal`).

## Request Lifecycle

```mermaid
flowchart LR
    U[Browser] --> RP[Render Load Balancer HTTPS]
    RP --> TP[TrustProxies + SecurityHeaders]
    TP --> R[routes/web.php]
    R --> A[Auth & Throttle Middleware]
    A --> FR[FormRequest Validation]
    FR --> P[Policy Authorization]
    P --> C[Thin Controller]
    C --> S[Service / Eloquent Scopes]
    S --> DB[(Aiven MySQL SSL / SQLite)]
    C --> V[Blade + Vite Assets]
```

## Phase-Wise Documentation

1. [Phase 1: Project Scaffolding, Bootstrap Setup & Database Design](phase-1-scaffolding-and-database.md)
2. [Phase 2: MVP Features — Auth, Policies, Expense & Category CRUD, Filters & CSV Export](phase-2-mvp-crud-and-export.md)
3. [Phase 3: Dashboard Analytics, Chart.js, Budgets, Recurring Scheduler & Dark Mode](phase-3-dashboard-budgets-recurring-darkmode.md)
4. [Phase 4: Security Hardening, Aiven MySQL SSL, Docker & Render Deployment](phase-4-security-aiven-render-devops.md)
5. [Phase 5: Automated Testing, Laravel Pint, CI/CD & Pre-Launch Checklist](phase-5-testing-ci-and-launch-checklist.md)
