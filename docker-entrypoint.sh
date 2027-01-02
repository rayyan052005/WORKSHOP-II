#!/usr/bin/env bash
set -e

# 1. Support dynamic $PORT assigned by Railway / Render (defaults to 80)
PORT="${PORT:-80}"
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost \*:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# 2. Auto-map Railway/Render DATABASE_URL or PG* variables -> DB_* variables expected by UniFood PHP
if [ -n "$DATABASE_URL" ] && [ -z "$DB_HOST" ]; then
    eval "$(php -r '
        $u = parse_url(getenv("DATABASE_URL"));
        if ($u) {
            echo "export DB_HOST=" . escapeshellarg($u["host"] ?? "127.0.0.1") . "\n";
            echo "export DB_PORT=" . escapeshellarg((string)($u["port"] ?? 5432)) . "\n";
            echo "export DB_DATABASE=" . escapeshellarg(ltrim($u["path"] ?? "/unifood", "/")) . "\n";
            echo "export DB_USERNAME=" . escapeshellarg($u["user"] ?? "postgres") . "\n";
            echo "export DB_PASSWORD=" . escapeshellarg($u["pass"] ?? "") . "\n";
        }
    ')"
fi

export DB_HOST="${DB_HOST:-${PGHOST:-127.0.0.1}}"
export DB_PORT="${DB_PORT:-${PGPORT:-5432}}"
export DB_DATABASE="${DB_DATABASE:-${PGDATABASE:-unifood}}"
export DB_USERNAME="${DB_USERNAME:-${PGUSER:-postgres}}"
export DB_PASSWORD="${DB_PASSWORD:-${PGPASSWORD:-123}}"

# Pass DB_* & SMTP_* env vars into Apache workers cleanly
cat > /etc/apache2/conf-enabled/unifood-env.conf <<EOF
SetEnv DB_HOST "${DB_HOST}"
SetEnv DB_PORT "${DB_PORT}"
SetEnv DB_DATABASE "${DB_DATABASE}"
SetEnv DB_USERNAME "${DB_USERNAME}"
SetEnv DB_PASSWORD "${DB_PASSWORD}"
SetEnv SMTP_HOST "${SMTP_HOST:-smtp.gmail.com}"
SetEnv SMTP_PORT "${SMTP_PORT:-587}"
SetEnv SMTP_USER "${SMTP_USER:-rayyan.anuar@gmail.com}"
SetEnv SMTP_PASS "${SMTP_PASS:-}"
SetEnv SMTP_FROM_EMAIL "${SMTP_FROM_EMAIL:-rayyan.anuar@gmail.com}"
SetEnv STRIPE_SECRET_KEY "${STRIPE_SECRET_KEY:-}"
SetEnv STRIPE_PUBLISHABLE_KEY "${STRIPE_PUBLISHABLE_KEY:-}"
SetEnv STRIPE_WEBHOOK_SECRET "${STRIPE_WEBHOOK_SECRET:-}"
EOF

# 3. Auto-seed empty cloud PostgreSQL database on first boot from unifood_backup.sql
if [ -f /var/www/html/unifood_backup.sql ] && [ -n "$DB_HOST" ] && [ "$DB_HOST" != "127.0.0.1" ]; then
    echo "[UniFood] Waiting for PostgreSQL at ${DB_HOST}:${DB_PORT}/${DB_DATABASE}..."
    export PGPASSWORD="${DB_PASSWORD}"
    for i in $(seq 1 15); do
        if psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USERNAME}" -d "${DB_DATABASE}" -c "SELECT 1;" >/dev/null 2>&1; then
            break
        fi
        sleep 2
    done
    HAS_SELLERS=$(psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USERNAME}" -d "${DB_DATABASE}" -tAc "SELECT to_regclass('public.sellers');" 2>/dev/null || echo "")
    if [ "$HAS_SELLERS" != "sellers" ] && [ "$HAS_SELLERS" != "public.sellers" ]; then
        echo "[UniFood] Empty database detected — importing unifood_backup.sql..."
        psql -h "${DB_HOST}" -p "${DB_PORT}" -U "${DB_USERNAME}" -d "${DB_DATABASE}" -f /var/www/html/unifood_backup.sql || true
        echo "[UniFood] Initial database seed completed!"
    else
        echo "[UniFood] Existing schema found — skipping auto-seed."
    fi
fi

# Ensure uploads stays writable
chown -R www-data:www-data /var/www/html/uploads 2>/dev/null || true

exec apache2-foreground
