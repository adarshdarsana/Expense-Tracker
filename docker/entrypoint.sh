#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

export PORT="${PORT:-8080}"

# Bind Apache to Render's dynamic $PORT
sed -i "s/\${PORT}/${PORT}/g" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf

# Write Aiven MySQL CA certificate from env var if provided (alternative to Render Secret File)
if [ -n "${DB_SSL_CA_PEM:-}" ]; then
    CA_PATH="/etc/ssl/certs/aiven-ca.pem"
    printf '%b\n' "${DB_SSL_CA_PEM}" > "${CA_PATH}"
    chmod 644 "${CA_PATH}"
    export MYSQL_ATTR_SSL_CA="${CA_PATH}"
fi

# Run migrations and default category seeding safely
php artisan migrate --force --no-interaction
php artisan db:seed --class=CategorySeeder --force --no-interaction

# Link storage and warm production caches
php artisan storage:link --no-interaction || true
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

exec apache2-foreground
