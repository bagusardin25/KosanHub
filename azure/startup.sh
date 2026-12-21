#!/bin/bash
#
# Startup Command KosanHub di Azure App Service (Linux, PHP 8.x, Publish: Code).
# Isi di Web App -> Configuration -> General settings -> Startup Command:
#
#   bash /home/site/wwwroot/azure/startup.sh
#
# Script ini padanan docker/entrypoint.sh untuk jalur PaaS. Dijalankan setiap kali
# container App Service start (termasuk setelah deploy, restart, atau ganti App settings),
# lalu platform menjalankan php-fpm seperti biasa. Script harus selesai (tidak boleh blocking).
#
# Seluruh konfigurasi (DB_*, APP_KEY, dll.) dibaca dari Environment variables Web App,
# BUKAN dari file .env. Lihat docs/azure-app-service.md.

APP_DIR=/home/site/wwwroot
cd "$APP_DIR" || exit 1

log() { echo "[kosanhub-startup] $*"; }

# 0. Pastikan folder storage Laravel ada. Artefak GitHub Actions (upload-artifact@v4) membuang
#    file tersembunyi seperti storage/framework/views/.gitignore, sehingga foldernya ikut hilang
#    dan Laravel gagal boot dengan "Please provide a valid cache path".
log "Menyiapkan folder storage dan bootstrap/cache"
mkdir -p storage/app/public \
         storage/framework/cache/data \
         storage/framework/sessions \
         storage/framework/views \
         storage/logs \
         bootstrap/cache

# 1. Arahkan nginx ke folder public/ (tanpa ini Laravel menampilkan 404/403).
log "Memasang konfigurasi nginx dari azure/nginx.conf"
cp "$APP_DIR/azure/nginx.conf" /etc/nginx/sites-available/default
if nginx -t; then
    service nginx reload
else
    log "PERINGATAN: azure/nginx.conf tidak valid, nginx tetap memakai konfigurasi lama." >&2
fi

if [ -z "${APP_KEY:-}" ]; then
    log "PERINGATAN: APP_KEY kosong. Isi APP_KEY di Environment variables (php artisan key:generate --show)." >&2
elif [ "${APP_KEY#base64:}" = "$APP_KEY" ]; then
    log "PERINGATAN: APP_KEY tidak diawali 'base64:'. Pakai hasil lengkap php artisan key:generate --show." >&2
fi

# 2. Cache konfigurasi, route, dan view (sama seperti docker/entrypoint.sh).
#    Cache dibuat ulang setiap start, jadi perubahan App settings langsung terbaca setelah restart.
log "Membuat cache konfigurasi, route, dan view"
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 3. Migrasi + seeder ke Azure Database for MySQL Flexible Server.
#    Aktif jika App setting RUN_MIGRATIONS=true. Keduanya aman diulang:
#    migrate hanya menjalankan migrasi baru, seeder dilewati bila data contoh sudah ada.
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    log "Menjalankan migrasi dan seeder"
    if php artisan migrate --force; then
        php artisan db:seed --force || log "PERINGATAN: seeder gagal, cek Log stream." >&2
    else
        log "PERINGATAN: migrasi gagal. Cek DB_HOST, firewall Flexible Server, dan MYSQL_ATTR_SSL_CA." >&2
    fi
else
    log "RUN_MIGRATIONS bukan 'true', migrasi dilewati"
fi

log "Selesai"
