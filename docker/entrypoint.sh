#!/usr/bin/env sh
set -eu

cd /var/www/html

# Jalankan perintah CLI satu kali (misal: php artisan key:generate --show / tinker) langsung tanpa bootstrap server
if [ "${1:-}" != "php-fpm" ]; then
    exec "$@"
fi

# Pastikan direktori writable Laravel tersedia (aman saat volume baru dipasang)
mkdir -p \
    storage/app/private \
    storage/app/public/tickets \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    qr-codes-1080

chown -R www-data:www-data storage bootstrap/cache qr-codes-1080

# Pastikan symlink public/storage -> storage/app/public tersedia
if [ ! -L public/storage ]; then
    rm -rf public/storage
    php artisan storage:link --no-interaction
fi

# Bersihkan cache file config/route/view lama (tanpa menyentuh DB) agar env terbaru dipakai saat startup/migrasi
php artisan config:clear --no-interaction
php artisan route:clear --no-interaction
php artisan view:clear --no-interaction

# Cek APP_KEY wajib terisi agar enkripsi sesi & cookie berjalan aman
if [ -z "${APP_KEY:-}" ]; then
    echo "[ERROR] APP_KEY belum diset! Isi APP_KEY di file .env (jalankan: docker compose run --rm --no-deps app php artisan key:generate --show)." >&2
    exit 1
fi

# Tunggu database siap jika memakai MySQL
if [ "${DB_CONNECTION:-mysql}" = "mysql" ]; then
    DB_HOST_VAL="${DB_HOST:-db}"
    DB_PORT_VAL="${DB_PORT:-3306}"
    echo "[PHQrueue] Menunggu MySQL di ${DB_HOST_VAL}:${DB_PORT_VAL}..."

    ATTEMPTS=0
    until php -r '
        $host = getenv("DB_HOST") ?: "db";
        $port = getenv("DB_PORT") ?: "3306";
        $db   = getenv("DB_DATABASE") ?: "phqrueue";
        $user = getenv("DB_USERNAME") ?: "phqrueue";
        $pass = getenv("DB_PASSWORD") ?: "";
        try {
            new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    '; do
        ATTEMPTS=$((ATTEMPTS + 1))
        if [ "$ATTEMPTS" -ge 30 ]; then
            echo "[ERROR] Tidak dapat terhubung ke MySQL (${DB_HOST_VAL}:${DB_PORT_VAL}) setelah 60 detik." >&2
            exit 1
        fi
        sleep 2
    done
    echo "[PHQrueue] MySQL siap."
fi

# Jalankan migrasi otomatis (default: true)
if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    echo "[PHQrueue] Menjalankan migrasi database..."
    php artisan migrate --force --no-interaction
fi

# Seed 14 kelas resmi hanya jika tabel classes masih kosong (tidak menimpa QR code yang sudah diregenerasi)
if [ "${AUTO_SEED_CLASSES:-true}" = "true" ]; then
    CLASS_COUNT=$(php -r '
        require "/var/www/html/vendor/autoload.php";
        $app = require "/var/www/html/bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo App\Models\SchoolClass::count();
    ' 2>/dev/null || echo "0")

    if [ "$CLASS_COUNT" = "0" ]; then
        echo "[PHQrueue] Tabel classes kosong, menjalankan SchoolClassSeeder (14 kelas resmi)..."
        php artisan db:seed --class=SchoolClassSeeder --force --no-interaction
    fi
fi

# Cache config, route, dan view untuk performa produksi
php artisan optimize --no-interaction

# Pastikan ulang kepemilikan file cache yang baru terbentuk
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
