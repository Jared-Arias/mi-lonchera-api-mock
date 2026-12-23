#!/bin/sh
set -e

cd /var/www/html

export PORT="${PORT:-10000}"

if [ ! -f .env ]; then
    if [ -f .env.example ]; then
        cp .env.example .env
    else
        printf "APP_NAME=MiLonchera\nAPP_ENV=production\nAPP_KEY=\n" > .env
    fi
fi

if [ -z "${APP_KEY}" ] && ! grep -q "^APP_KEY=base64:" .env 2>/dev/null; then
    php artisan key:generate --force --no-interaction
fi

mkdir -p database storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
touch database/database.sqlite

php artisan migrate --force --no-interaction

USER_COUNT=$(php -r "try { \$pdo = new PDO('sqlite:database/database.sqlite'); echo (int)\$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(); } catch (Throwable \$e) { echo 0; }")
if [ "${USER_COUNT}" = "0" ]; then
    php artisan db:seed --force --no-interaction
fi

php artisan config:clear --no-interaction
php artisan route:clear --no-interaction

chown -R www-data:www-data storage bootstrap/cache database

envsubst '${PORT}' < /etc/nginx/http.d/default.conf.template > /etc/nginx/http.d/default.conf

exec /usr/bin/supervisord -c /etc/supervisord.conf
