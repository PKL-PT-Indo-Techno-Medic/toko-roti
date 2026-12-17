#!/usr/bin/env bash
set -e

mkdir -p /tmp/nginx_client_body /tmp/nginx_proxy /tmp/nginx_fastcgi /tmp/nginx_uwsgi /tmp/nginx_scgi
mkdir -p /var/www/html/storage/app/public/bukti-dp
mkdir -p /var/www/html/storage/framework/sessions /var/www/html/storage/framework/views /var/www/html/storage/framework/cache

rm -rf /var/www/html/public/storage
php artisan storage:link || true

# Jalankan migrasi database ke Neon PostgreSQL
php artisan migrate --force

# Auto-seed 1x otomatis HANYA jika tabel users masih kosong
USER_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();")
if [ "$USER_COUNT" = "0" ]; then
    echo "Database baru terdeteksi (0 user). Menjalankan DatabaseSeeder awal..."
    php artisan db:seed --force
fi

# Optimasi cache produksi
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Menyalakan Nginx, PHP-FPM, Queue Worker, dan Scheduler di port 7860..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
