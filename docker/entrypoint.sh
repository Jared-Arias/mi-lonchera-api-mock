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

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    touch "${DB_DATABASE:-database/database.sqlite}"
fi

php artisan migrate --force --no-interaction

USER_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); try { echo (int) Illuminate\Support\Facades\DB::table('users')->count(); } catch (Throwable \$e) { echo 0; }")
if [ "${USER_COUNT}" = "0" ]; then
    php artisan db:seed --force --no-interaction
else
    php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if (! Illuminate\Support\Facades\DB::table('users')->where('role', 'super_admin')->exists()) { App\Models\User::updateOrCreate(['email' => env('SUPER_ADMIN_EMAIL', 'superadmin@milonchera.app')], ['name' => 'Administrador SaaS', 'username' => 'superadmin', 'password' => Illuminate\Support\Facades\Hash::make(env('SUPER_ADMIN_PASSWORD', 'SuperAdmin2027!')), 'role' => 'super_admin', 'institution_id' => 'demo-school', 'institution_name' => 'Mi Lonchera SaaS', 'is_active' => true]); }"
fi

php artisan config:clear --no-interaction
php artisan route:clear --no-interaction

chown -R www-data:www-data storage bootstrap/cache database

envsubst '${PORT}' < /etc/nginx/http.d/default.conf.template > /etc/nginx/http.d/default.conf

exec /usr/bin/supervisord -c /etc/supervisord.conf
