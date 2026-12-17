#!/usr/bin/env bash
set -e

PORT_TO_USE="${PORT:-10000}"
sed -i "s/PORT_PLACEHOLDER/${PORT_TO_USE}/g" /etc/nginx/sites-available/default

# Pastikan folder storage dan symlink siap dipakai
mkdir -p /var/www/html/storage/app/public/bukti-dp
mkdir -p /var/www/html/storage/framework/{sessions,views,cache}
rm -rf /var/www/html/public/storage
php artisan storage:link || true
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Jalankan migrasi database ke Neon PostgreSQL
php artisan migrate --force

# Auto-seed 1x otomatis HANYA jika tabel users masih kosong (pengganti shell di Free Tier)
USER_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();")
if [ "$USER_COUNT" = "0" ]; then
    echo "Database baru terdeteksi (0 user). Menjalankan DatabaseSeeder awal..."
    php artisan db:seed --force
fi

# Optimasi cache produksi
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Menyalakan Nginx, PHP-FPM, Queue Worker, dan Scheduler di port ${PORT_TO_USE}..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
