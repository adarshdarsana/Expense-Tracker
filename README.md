# Expense Tracker (INR)

A production-ready personal Expense Tracker web application built with **Laravel 12**, **Bootstrap 5.3** (via Vite, zero CDN), **Bootstrap Icons**, **Chart.js**, **Aiven Managed MySQL (SSL)**, and **Docker on Render**.

---

## Features

### MVP
- **Authentication**: Registration, Login, Logout, Password Reset (`laravel/ui` Bootstrap scaffolding) with login rate limiting.
- **Strict User Isolation**: Enforced on every route via Eloquent query scopes (`forUser`), Form Request category checks, and Policy authorization.
- **Expense CRUD**: Amount in INR (`DECIMAL(12,2)`), Category, Date, Payment Method (`Cash`, `UPI`, `Card`, `Bank Transfer`), and Note.
- **Categories**: 11 seeded default categories plus custom per-user categories with color picker & Bootstrap icons.
- **Dashboard**: Current month total, month-over-month % comparison, top spending category, recent 5 transactions, Category Donut Chart, and 6-Month Spending Trend Bar Chart.
- **Expense Filtering & CSV Export**: Filter by date range, category, payment method, and keyword search with pagination and sanitized UTF-8 BOM CSV export.

### Phase 2
- **Monthly Budgets**: Per-category monthly spending limits with progress bars (warning at 80%, alert at 100%) and Dashboard alert banner.
- **Recurring Expenses**: Daily, weekly, monthly, and yearly schedules processed automatically by `app:process-recurring-expenses` via the Laravel Scheduler.
- **Dark Mode**: Bootstrap 5.3 `data-bs-theme` toggle persisted in `localStorage` with live Chart.js re-theming.

---

## Project Structure

```text
├── app/
│   ├── Console/Commands/ProcessRecurringExpenses.php
│   ├── Http/
│   │   ├── Controllers/ (Dashboard, Expense, Category, Budget, RecurringExpense, Auth)
│   │   ├── Middleware/SecurityHeaders.php
│   │   └── Requests/ (Store/Update Form Requests)
│   ├── Models/ (User, Category, Expense, Budget, RecurringExpense)
│   ├── Policies/ (ExpensePolicy, CategoryPolicy, BudgetPolicy, RecurringExpensePolicy)
│   ├── Services/ (DashboardReportService, BudgetService, ExpenseExportService)
│   └── Support/Currency.php
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/ (CategorySeeder, DemoDataSeeder, DatabaseSeeder)
├── docker/
│   ├── apache/ (000-default.conf, ports.conf)
│   ├── php/opcache.ini
│   └── entrypoint.sh
├── doc/ (Phase-wise developer workflow & implementation docs)
├── resources/
│   ├── js/ (app.js, charts.js, modals.js, theme.js)
│   ├── sass/ (_variables.scss, app.scss)
│   └── views/ (layouts, components, dashboard, expenses, categories, budgets, recurring, auth)
├── routes/ (web.php, console.php)
├── tests/ (Feature & Unit tests)
├── .env.example
├── Dockerfile
├── render.yaml
└── .github/workflows/ci-cd.yml
```

> Detailed phase-by-phase developer workflow documentation is available in [`doc/README.md`](doc/README.md).

---

## Local Setup

1. **Install dependencies**
   ```bash
   composer install
   npm install
   ```

2. **Configure environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   By default `.env.example` uses SQLite (`DB_CONNECTION=sqlite`). Create an empty SQLite file if needed:
   ```bash
   touch database/database.sqlite
   ```

3. **Run migrations and seeders**
   ```bash
   php artisan migrate --seed
   ```
   *(In `local` environment, `DatabaseSeeder` also seeds `demo@expensetracker.test` with password `password`.)*

4. **Build assets & start dev server**
   ```bash
   npm run build
   php artisan serve
   ```
   Or run Vite HMR in parallel during development: `npm run dev`.

5. **Run tests & code formatter**
   ```bash
   ./vendor/bin/pint --test
   php artisan test
   ```

---

## Aiven MySQL Setup (SSL Required)

1. **Create Aiven MySQL Service**
   - Sign in to [Aiven Console](https://console.aiven.io/) and click **Create service**.
   - Select **MySQL**, choose your cloud provider/region (close to your Render region, e.g., Singapore/Mumbai), and select the **Free** plan (if available in your region) or Startup plan.
2. **Collect Connection Credentials**
   - Open your service **Overview** tab and copy:
     - `Host` -> `DB_HOST`
     - `Port` -> `DB_PORT` (Aiven uses a non-standard port, e.g., `21456`)
     - `Database name` -> `DB_DATABASE` (typically `defaultdb`)
     - `User` -> `DB_USERNAME` (typically `avnadmin`)
     - `Password` -> `DB_PASSWORD`
   - Click **Download CA Certificate** (`ca.pem`). **Never commit `ca.pem` or credentials to Git.**
3. **Configure SSL in Laravel**
   - `config/database.php` already configures `PDO::MYSQL_ATTR_SSL_CA` (`MYSQL_ATTR_SSL_CA`) and `PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT` (`MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true`).
   - On Render, either:
     - Upload `ca.pem` as a **Render Secret File** named `/etc/secrets/aiven-ca.pem` and set `MYSQL_ATTR_SSL_CA=/etc/secrets/aiven-ca.pem`, **OR**
     - Paste the contents of `ca.pem` into the `DB_SSL_CA_PEM` Render environment variable (`docker/entrypoint.sh` writes it to `/etc/ssl/certs/aiven-ca.pem` at boot).
4. **Restrict Network Access**
   - In Aiven **Service settings -> Network -> Allowed IP addresses**, replace `0.0.0.0/0` with your Render service's static outbound IP addresses (available in Render Dashboard -> Connect -> Outbound) and your own admin IP for migrations/inspection.
5. **Idle Free-Tier Power-Off Note**
   - Aiven free-tier MySQL services automatically power off after prolonged inactivity. When powered off, the app will return connection errors until the service is powered back on in the Aiven Console (or upgraded to a paid plan for always-on availability).

---

## Render Deployment (Docker)

1. Push this repository to GitHub.
2. In Render Dashboard, click **New + -> Blueprint** and connect your repository (uses `render.yaml`), or create a **Web Service** with **Docker** runtime.
3. Add all `sync: false` secrets in Render **Environment** (including `APP_KEY` generated via `php artisan key:generate --show`, `APP_URL`, `DB_*`, `MAIL_*`, and Aiven CA secret file or `DB_SSL_CA_PEM`).
4. On container start, `docker/entrypoint.sh` automatically:
   - Binds Apache to Render's `$PORT`
   - Writes `DB_SSL_CA_PEM` (if set)
   - Runs `php artisan migrate --force` and `php artisan db:seed --class=CategorySeeder --force`
   - Caches config, routes, and views (`config:cache`, `route:cache`, `view:cache`)
   - Starts `apache2-foreground`
5. **Scheduler for Recurring Expenses**:
   - `render.yaml` includes a `cron` service (`expense-tracker-scheduler`) running `php artisan schedule:run` daily at `00:05 UTC`.
   - Note: Render Cron Jobs require a paid cron tier; on a 100% free setup you can either trigger a secure endpoint/CLI via GitHub Actions scheduled workflow or upgrade the cron service.
6. **Free-Tier Cold Starts**:
   - Render Free Web Services spin down after 15 minutes of inactivity, causing ~30–50s cold starts on the first request. Upgrade the Web Service plan to **Starter** (or higher) for zero spin-down and static outbound IPs.

---

## Environment Variables Reference

| Variable | Example / Default | Purpose |
| :--- | :--- | :--- |
| `APP_NAME` | `"Expense Tracker"` | Application display name |
| `APP_ENV` | `production` | Runtime environment (`local`, `testing`, `production`) |
| `APP_KEY` | `base64:...` | Encryption key (generate with `php artisan key:generate --show`) |
| `APP_DEBUG` | `false` | Must be `false` in production |
| `APP_URL` | `https://your-app.onrender.com` | Canonical HTTPS URL |
| `LOG_CHANNEL` | `stderr` | Log to container stderr on Render |
| `LOG_LEVEL` | `warning` | Minimum log severity |
| `DB_CONNECTION` | `mysql` | `sqlite` locally, `mysql` on Aiven |
| `DB_HOST` | `mysql-xxxx.aivencloud.com` | Aiven MySQL host |
| `DB_PORT` | `21456` | Aiven MySQL port |
| `DB_DATABASE` | `defaultdb` | Target MySQL database |
| `DB_USERNAME` | `avnadmin` | Database user |
| `DB_PASSWORD` | `(secret)` | Database password |
| `MYSQL_ATTR_SSL_CA` | `/etc/secrets/aiven-ca.pem` | Path to Aiven CA certificate |
| `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT` | `true` | Enforce strict TLS server cert verification |
| `DB_SSL_CA_PEM` | `(optional secret)` | Raw PEM content if not using Render Secret File |
| `SESSION_DRIVER` | `database` | Persist sessions across ephemeral container restarts |
| `SESSION_SECURE_COOKIE` | `true` | Send cookies only over HTTPS |
| `SESSION_HTTP_ONLY` | `true` | Block JS access to session cookies |
| `CACHE_STORE` | `database` | Database-backed cache (no Redis required) |
| `QUEUE_CONNECTION` | `database` | Database-backed queue |
| `MAIL_MAILER` | `smtp` | Mail transport for password resets |

---

## Troubleshooting

| Issue | Likely Cause | Fix |
| :--- | :--- | :--- |
| **SSL / TLS connection error (`PDOException`)** | Missing or wrong `MYSQL_ATTR_SSL_CA` path, or Aiven IP restriction blocking Render | Confirm `/etc/secrets/aiven-ca.pem` exists (or `DB_SSL_CA_PEM` is set) and verify Aiven Allowed IPs |
| **HTTP 500 on Render** | Missing `APP_KEY`, invalid `DB_*` credentials, or stale cached config | Check Render Logs (`LOG_CHANNEL=stderr`), verify `APP_KEY` and `DB_*` env vars |
| **Mixed content / CSS & JS not loading** | `APP_URL` is `http://` or proxy headers not trusted | Set `APP_URL=https://...`, ensure `APP_ENV=production`, and verify `trustProxies(at: '*')` in `bootstrap/app.php` |
| **Migration failures at deploy** | Aiven service powered off (free tier idle) or insufficient DB privileges | Power on Aiven MySQL service in Aiven Console and redeploy |
| **Slow first page load (30–50s)** | Render free-tier web service spun down after 15m idle | Normal free-tier behavior; upgrade Render plan to Starter for always-on instances |

---

## Final Pre-Launch Checklist

- [ ] `APP_ENV=production` and `APP_DEBUG=false`
- [ ] `APP_KEY` generated and stored securely in Render env
- [ ] `APP_URL` uses `https://` and `SESSION_SECURE_COOKIE=true`
- [ ] Aiven MySQL SSL CA configured with `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true`
- [ ] Aiven backups enabled & Allowed IP addresses restricted
- [ ] `MAIL_MAILER=smtp` configured and tested for password resets
- [ ] `/up` health check returns `200 OK`
- [ ] `php artisan schedule:run` cron configured for recurring expenses
- [ ] `./vendor/bin/pint --test` and `php artisan test` pass in GitHub Actions
- [ ] Custom domain & TLS verified (if configured)
