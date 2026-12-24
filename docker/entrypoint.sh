#!/usr/bin/env bash
set -euo pipefail

PORT="${PORT:-10000}"

# Configure Apache to listen on Render's assigned $PORT
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Optional: materialize inline or base64 CA certificate (e.g. Aiven MySQL SSL CA)
if [ -n "${DB_SSL_CA_CERT:-}" ]; then
    php -r '
        $raw = trim((string) getenv("DB_SSL_CA_CERT"));
        if (str_contains($raw, "BEGIN CERTIFICATE")) {
            $pem = str_replace("\\n", "\n", $raw);
        } else {
            $decoded = base64_decode($raw, true);
            $pem = ($decoded !== false && str_contains($decoded, "BEGIN CERTIFICATE")) ? $decoded : $raw;
        }
        file_put_contents("/tmp/mysql-ca.pem", trim($pem) . "\n");
    '
    export MYSQL_ATTR_SSL_CA="/tmp/mysql-ca.pem"
fi

# Ensure sandbox database exists on managed MySQL when admin credentials are provided
if [ "${AUTO_CREATE_SANDBOX_DB:-true}" = "true" ] && [ -n "${SANDBOX_DB_DATABASE:-}" ]; then
    php -r '
        $host = getenv("SANDBOX_DB_HOST") ?: getenv("DB_HOST") ?: "127.0.0.1";
        $port = getenv("SANDBOX_DB_PORT") ?: getenv("DB_PORT") ?: "3306";
        $user = getenv("SANDBOX_ADMIN_DB_USERNAME") ?: getenv("DB_USERNAME") ?: "root";
        $pass = getenv("SANDBOX_ADMIN_DB_PASSWORD") !== false && getenv("SANDBOX_ADMIN_DB_PASSWORD") !== ""
            ? getenv("SANDBOX_ADMIN_DB_PASSWORD")
            : (getenv("DB_PASSWORD") ?: "");
        $dbName = (string) getenv("SANDBOX_DB_DATABASE");
        if (! preg_match("/^[A-Za-z0-9_]+$/", $dbName)) {
            fwrite(STDERR, "Invalid SANDBOX_DB_DATABASE identifier.\n");
            exit(1);
        }
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        $ca = getenv("MYSQL_ATTR_SSL_CA");
        if ($ca && is_file($ca)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
        }
        $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, $options);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    '
fi

if [ "${RUN_MIGRATIONS_ON_BOOT:-true}" = "true" ]; then
    php artisan migrate --force
    php artisan db:seed --force
fi

if [ "${SEED_SANDBOX_ON_BOOT:-true}" = "true" ]; then
    if [ "${FORCE_RESEED_SANDBOX:-false}" = "true" ]; then
        php artisan sandbox:seed --connection=mysql_sandbox_admin
    else
        php artisan sandbox:seed --connection=mysql_sandbox_admin --if-missing
    fi
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
