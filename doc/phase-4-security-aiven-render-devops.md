# Phase 4: Security Hardening, Aiven MySQL SSL, Docker & Render Deployment

## Goal
Harden HTTP security and proxy handling, configure Aiven MySQL TLS/SSL verification, containerize the application with a multi-stage PHP 8.3 + Apache Dockerfile, define the Render Blueprint (`render.yaml`), and automate CI/CD via GitHub Actions.

## Workflow & Implementation Details

### 1. Security Hardening
- **`app/Http/Middleware/SecurityHeaders.php`**:
  - Sets `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `X-XSS-Protection: 0`, and `Content-Security-Policy` (`script-src 'self'` with zero inline scripts).
  - Sets `Strict-Transport-Security` when running in `production` over HTTPS.
- **`bootstrap/app.php` & `app/Providers/AppServiceProvider.php`**:
  - Configures `$middleware->trustProxies(at: '*')` so Laravel recognizes HTTPS requests terminated at Render's load balancer.
  - Calls `URL::forceScheme('https')` in `production` to prevent mixed-content asset or form URLs.
- **Session & Auth Security**:
  - `LoginController` throttles failed attempts (5 attempts / 1 minute lockout via `ThrottlesLogins`).
  - `.env.example` sets `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true` (for production), `SESSION_HTTP_ONLY=true`, and `SESSION_SAME_SITE=lax`.

### 2. Aiven MySQL SSL Configuration (`config/database.php`)
- Configured `connections.mysql.options` to pass:
  - `PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA')`
  - `PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => true` (when `MYSQL_ATTR_SSL_CA` is set)
- **CA Certificate Handling (Zero Secrets in Git)**:
  - Option A (Recommended): Upload Aiven's `ca.pem` as a **Render Secret File** at `/etc/secrets/aiven-ca.pem` and set `MYSQL_ATTR_SSL_CA=/etc/secrets/aiven-ca.pem`.
  - Option B: Store the PEM text in `DB_SSL_CA_PEM` (Render secret env var); `docker/entrypoint.sh` writes it to `/etc/ssl/certs/aiven-ca.pem` at container startup and exports `MYSQL_ATTR_SSL_CA`.
- **Aiven Network Access & Idle Services**:
  - Restrict Aiven IP filters to Render's outbound IPs (or VPC peering on paid tiers).
  - Note: Aiven free-tier services may automatically power off after prolonged inactivity (`0` connections/CPU), causing initial connection timeouts until powered back on in the Aiven Console.

### 3. Multi-Stage Docker & Render Blueprint
- **`Dockerfile`**:
  - **Stage 1 (`node:22-alpine`)**: Runs `npm ci && npm run build` to compile Vite assets into `public/build`.
  - **Stage 2 (`php:8.3-apache`)**: Installs `pdo_mysql`, `bcmath`, `intl`, `zip`, `opcache`, enables `rewrite` and `headers`, installs Composer production dependencies (`--no-dev --optimize-autoloader`), copies `public/build`, and configures Apache + OPcache.
- **`docker/entrypoint.sh`**:
  - Dynamically substitutes Render's `$PORT` into `/etc/apache2/ports.conf` and `/etc/apache2/sites-available/000-default.conf`.
  - Writes `DB_SSL_CA_PEM` if present.
  - Runs `php artisan migrate --force`, `db:seed --class=CategorySeeder --force`, `storage:link`, `config:cache`, `route:cache`, `view:cache`, then starts `apache2-foreground`.
- **`render.yaml`**:
  - Defines the `expense-tracker` Docker Web Service with `healthCheckPath: /up`, `LOG_CHANNEL=stderr`, database-backed `SESSION_DRIVER`/`CACHE_STORE`/`QUEUE_CONNECTION`, and `sync: false` for all secrets.
  - Defines the `expense-tracker-scheduler` Cron Job service running `php artisan schedule:run` daily at `00:05 UTC`.
- **`.github/workflows/ci-cd.yml`**:
  - Runs PHP 8.3 setup, `composer install`, `npm ci && npm run build`, `./vendor/bin/pint --test`, `php artisan test`, and triggers the Render Deploy Hook on `main` pushes when enabled.

## Files Created / Modified
- `app/Http/Middleware/SecurityHeaders.php`
- `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `config/database.php`
- `.env.example`, `.gitattributes`, `.dockerignore`
- `Dockerfile`, `docker/apache/000-default.conf`, `docker/apache/ports.conf`, `docker/php/opcache.ini`, `docker/entrypoint.sh`
- `render.yaml`, `.github/workflows/ci-cd.yml`

## Commands Run
```bash
php artisan config:clear
php artisan test --filter=AuthTest
```
(In Docker environments: `docker build -t expense-tracker .` and `docker run -p 8080:8080 -e PORT=8080 ... expense-tracker`)

## How to Verify
1. Verify `SecurityHeaders` in `AuthTest::test_security_headers_are_applied_to_web_responses`.
2. Inspect `.env.example` to ensure every variable is documented and no credentials exist in Git.
3. On Render, check `/up` returns HTTP `200` and logs stream cleanly via `stderr`.
