#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

export PORT="${PORT:-8080}"

# Bind Apache to Render's dynamic $PORT
sed -i "s/\${PORT}/${PORT}/g" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf

# Write Aiven MySQL CA certificate from env var if provided (alternative to Render Secret File)
CA_PATH="/etc/ssl/certs/aiven-ca.pem"
if [ -n "${DB_SSL_CA_PEM:-}" ]; then
    printf '%b\n' "${DB_SSL_CA_PEM}" > "${CA_PATH}"
    chmod 644 "${CA_PATH}"
    export MYSQL_ATTR_SSL_CA="${CA_PATH}"
elif [ -n "${MYSQL_ATTR_SSL_CA:-}" ] && [ -f "${MYSQL_ATTR_SSL_CA}" ] && [ "${MYSQL_ATTR_SSL_CA}" != "${CA_PATH}" ]; then
    # Ensure Apache (www-data) can read a Render Secret File CA certificate
    cp "${MYSQL_ATTR_SSL_CA}" "${CA_PATH}"
    chmod 644 "${CA_PATH}"
    export MYSQL_ATTR_SSL_CA="${CA_PATH}"
fi

# Prepare SQLite database file if sqlite is the active connection
DB_CONN="${DB_CONNECTION:-sqlite}"
DB_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
if [ "${DB_CONN}" = "sqlite" ] && [ "${DB_PATH}" != ":memory:" ]; then
    mkdir -p "$(dirname "${DB_PATH}")"
    touch "${DB_PATH}"
fi

# Run migrations and default category seeding safely
php artisan migrate --force --no-interaction
php artisan db:seed --class=CategorySeeder --force --no-interaction

# Link storage and warm production caches
php artisan storage:link --no-interaction || true
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

# Ensure Apache (www-data) can write to runtime directories and SQLite database/journal files
chown -R www-data:www-data storage bootstrap/cache
if [ "${DB_CONN}" = "sqlite" ] && [ "${DB_PATH}" != ":memory:" ]; then
    chown www-data:www-data "$(dirname "${DB_PATH}")"
    chown www-data:www-data "${DB_PATH}" "${DB_PATH}"-wal "${DB_PATH}"-shm "${DB_PATH}"-journal 2>/dev/null || true
    chmod 775 "$(dirname "${DB_PATH}")"
    chmod 664 "${DB_PATH}"
    chmod 664 "${DB_PATH}"-wal "${DB_PATH}"-shm "${DB_PATH}"-journal 2>/dev/null || true
fi

exec apache2-foreground
