# Phase 5: Automated Testing, Laravel Pint, CI/CD & Pre-Launch Checklist

## Goal
Verify all application behaviors with PHPUnit unit and feature tests, enforce PSR-12 formatting with Laravel Pint, and document the production pre-launch checklist.

## Test Suite Overview

### Unit Tests (`tests/Unit/`)
- **`CurrencyTest`**: Validates Indian numbering format (`₹0.00`, `₹1,234.56`, `₹1,23,456.78`, `₹1,23,45,678.90`, negative values, symbol toggle).
- **`DashboardReportServiceTest`**: Validates monthly totals, month-over-month % change, top category selection, category chart arrays, 6-month trend window, and cross-user isolation.
- **`BudgetServiceTest`**: Validates `< 80%` (`success`), `80%–99.9%` (`warning`), and `>= 100%` (`danger`) threshold calculations.

### Feature Tests (`tests/Feature/`)
- **`AuthTest`**: Guest redirects, registration/logout/login flow, login rate limiting after 5 failed attempts, and `SecurityHeaders` verification.
- **`ExpenseCrudTest`**: Create, filter by category/search, update, and delete expenses.
- **`UserIsolationTest`**: Verifies User A receives `403 Forbidden` (or validation rejection) when attempting to view, edit, update, delete, or attach User B's expenses, custom categories, default categories, budgets, or recurring schedules.
- **`DashboardAndExportTest`**: Verifies dashboard INR output and filtered CSV export with user isolation + formula injection sanitization (`'=SUM(A1:A2)`).
- **`BudgetAndRecurringTest`**: Verifies budget creation, 80% warning badge rendering, and idempotent `app:process-recurring-expenses` execution.

## Commands Run & Results
```bash
php vendor/bin/pint --test
php artisan test
```
Latest verified run:
- Laravel Pint: `passed`
- PHPUnit: `15 passed (121 assertions)`

## Final Pre-Launch Checklist
- [ ] `APP_ENV=production` and `APP_DEBUG=false` set in Render environment
- [ ] Fresh `APP_KEY` generated and stored only in Render secrets
- [ ] `APP_URL` set to `https://...` and `SESSION_SECURE_COOKIE=true`
- [ ] Aiven MySQL CA certificate mounted (`/etc/secrets/aiven-ca.pem`) or set via `DB_SSL_CA_PEM` with `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true`
- [ ] Aiven automated backups enabled & network IP allowlist configured
- [ ] SMTP credentials configured (`MAIL_MAILER=smtp`) so password reset emails work
- [ ] Render health check `/up` passing and `LOG_CHANNEL=stderr` active
- [ ] Cron job service (`expense-tracker-scheduler`) or external cron calling `schedule:run` configured
- [ ] Custom domain DNS CNAME/ALIAS + TLS certificate verified (if applicable)
- [ ] GitHub Actions CI (`pint --test` + `php artisan test`) green on `main`
