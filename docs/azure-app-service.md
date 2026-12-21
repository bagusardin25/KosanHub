# Jalur PaaS: KosanHub di Azure App Service + MySQL Flexible Server

Panduan untuk **PaaS Engineer** (Tugas Besar 2, K12). Kode di repo sudah disiapkan supaya KosanHub
bisa berjalan di App Service **Publish: Code** tanpa mengubah jalur Docker/VM.

## Nama resource (wajib pola `k12-kosanhub`)

| Resource | Nama | Catatan |
|---|---|---|
| Resource group | `rg-k12-kosanhub` | Dibuat Cloud Lead |
| App Service Plan | `asp-k12-kosanhub` | Linux, **Free F1** |
| Web App | `web-k12-kosanhub` | Publish: **Code**, runtime **PHP 8.3** |
| MySQL Flexible Server | `db-k12-kosanhub` | **Burstable B1MS**, storage minimum |
| Database di dalam server | `kosanhub` | utf8mb4 / utf8mb4_unicode_ci |

Semua resource diberi tag `kelompok=K12` dan `matakuliah=komputasi-awan`, di region yang sama dengan resource group.

## Yang berbeda dari Docker Compose (jalur IaaS)

Tabel ini juga bisa dipakai untuk bagian perbandingan IaaS vs PaaS di laporan.

| Aspek | VM + Docker Compose | App Service (Publish: Code) | File di repo |
|---|---|---|---|
| Web server | `php artisan serve` di container `app` | nginx + php-fpm milik platform, root diarahkan ke `public/` | `azure/nginx.conf` |
| Perintah saat start | `docker/entrypoint.sh` | Startup Command menjalankan `azure/startup.sh` | `azure/startup.sh` |
| Konfigurasi | File `.env` di VM | Web App → Environment variables (App settings), **tanpa `.env`** | `azure/appsettings.example.json` |
| Host database | `db` (nama service Compose) | `db-k12-kosanhub.mysql.database.azure.com`, wajib TLS | `MYSQL_ATTR_SSL_CA` |
| Antrean tagihan | Container `worker` (`queue:work`) | `QUEUE_CONNECTION=sync`: job dijalankan langsung di request, karena F1 tidak punya proses worker terpisah maupun Always On | – |
| HTTPS | Tidak ada (akses `http://<IP>`) | Diputus di load balancer Azure, aplikasi percaya header `X-Forwarded-Proto` | `bootstrap/app.php` |
| Versi di footer & `/health` | Nomor build Jenkins (`APP_VERSION`) | Isi file `VERSION` | `VERSION` |

> Konsekuensi `sync`: `POST /api/invoice-runs` (dan tombol Proses Tagihan) langsung mengembalikan status
> `DONE`, bukan `PENDING`. Aturan bisnisnya tetap sama karena memakai `InvoiceGenerator` yang sama.

## Langkah di Azure Portal

### 1. Azure Database for MySQL Flexible Server

1. Create → **Azure Database for MySQL Flexible Server**, nama `db-k12-kosanhub`, resource group `rg-k12-kosanhub`.
2. Workload type: *For development or hobby projects*. Compute: **Burstable B1MS**. Storage: minimum.
   Backup retention biarkan default (7 hari): dipakai untuk tantangan point-in-time restore.
3. Authentication: MySQL authentication. Simpan username & password admin di tempat aman, **jangan di repo atau laporan**.
4. Networking: **Public access**, centang **Allow public access from any Azure service within Azure to this server**.
   Jangan menambahkan rentang `0.0.0.0–255.255.255.255`. Tambahkan IP laptop hanya sementara bila perlu.
5. Tags, lalu Create.
6. Setelah jadi: menu **Databases** → Add → nama `kosanhub`.
7. **Server parameters**: biarkan `require_secure_transport` = `ON`.

### 2. App Service Plan + Web App

1. Create → **Web App**, nama `web-k12-kosanhub`, Publish: **Code**, Runtime stack: **PHP 8.3**, OS: Linux.
2. Pricing plan: buat baru `asp-k12-kosanhub`, tier **Free F1**.
3. Tags, lalu Create (Deployment Center diatur di langkah 4).

### 3. Environment variables + Startup Command

1. Web App → **Settings → Environment variables → App settings → Advanced edit**.
2. Tempel isi [`azure/appsettings.example.json`](../azure/appsettings.example.json), lalu ganti nilai `<...>`:
   - `APP_KEY`: hasil `php artisan key:generate --show` di laptop.
   - `DB_USERNAME` / `DB_PASSWORD`: admin Flexible Server.
   - `APP_URL`: sesuaikan jika nama Web App berbeda.
3. **Apply**. Nilai penting lainnya:
   - `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`: bundel sertifikat CA bawaan platform App Service, dipakai untuk koneksi TLS ke Flexible Server.
   - `QUEUE_CONNECTION=sync`: lihat tabel di atas.
   - `RUN_MIGRATIONS=true`: migrasi & seeder otomatis saat start.
4. **Settings → Configuration → General settings → Startup Command**:

   ```bash
   bash /home/site/wwwroot/azure/startup.sh
   ```

   Save. Setiap start, script ini menyalin `azure/nginx.conf`, membuat cache config/route/view,
   lalu menjalankan migrasi + seeder.

### 4. Deployment Center (GitHub Actions)

1. Web App → **Deployment Center** → Source: **GitHub** → organization `bagusardin25`, repo `KosanHub`, branch **`main`**.
2. Authentication type: **User-assigned identity**.
   **Langkah ini dilakukan pemilik langganan (Owner).** Role Contributor tidak punya izin membuat
   role assignment dan managed identity, sehingga muncul error *You do not have sufficient permissions...*.
3. Branch `main` kita diproteksi (wajib lewat PR), sedangkan Deployment Center meng-commit file workflow
   langsung ke `main`. Saat menekan **Save**, nonaktifkan sementara aturan proteksi branch
   (atau izinkan admin bypass), lalu aktifkan kembali setelah file workflow masuk.
4. Pastikan file workflow di `.github/workflows/` memakai `php-version: '8.3'`, lalu cek tab **Actions** di GitHub sampai hijau.

## Migrasi & seeder (penjelasan untuk laporan)

- **Otomatis (dipakai):** `azure/startup.sh` menjalankan `php artisan migrate --force` lalu `php artisan db:seed --force`
  setiap container start bila `RUN_MIGRATIONS=true`. Keduanya aman diulang: migrate hanya menjalankan migrasi yang belum ada,
  seeder dilewati jika data contoh sudah ada. Bukti: baris `[kosanhub-startup]` di **Log stream**.
- **Manual (cadangan):** Web App → **Development Tools → SSH** → `cd /home/site/wwwroot && php artisan migrate --force && php artisan db:seed --force`.

## Uji setelah deploy

1. `https://web-k12-kosanhub.azurewebsites.net/health` → `{"status":"ok","database":"connected","version":"2.0.0",...}`.
2. Coba semua fitur & aturan bisnis lewat web: properti/kamar, penyewa, kontrak (satu kamar satu kontrak aktif),
   proses tagihan (prorata bulan pertama, tidak terbit dua kali), pembayaran (denda 2%/minggu maks 10%), tunggakan.

## Bukti CI/CD (push → live tanpa langkah manual)

1. Ubah isi file `VERSION`, misalnya `2.0.0` → `2.0.1`, lewat PR, lalu merge ke `main`. Catat jam merge.
2. Pantau run GitHub Actions sampai hijau.
3. Refresh Web App: footer menampilkan **Versi 2.0.1** dan `/health` menampilkan `"version":"2.0.1"`. Catat jamnya.
   Selisih jam merge → live adalah "waktu dari push sampai live" untuk tabel perbandingan.

## Troubleshooting khusus KosanHub

| Gejala | Penyebab | Solusi |
|---|---|---|
| Halaman default Azure / 404 / 403 | Startup Command kosong atau salah path | Isi `bash /home/site/wwwroot/azure/startup.sh`, restart, cek Log stream `[kosanhub-startup]` |
| `/health` 503 `database: disconnected` | Firewall, host, atau TLS | Centang *Allow Azure services*, `DB_HOST` pakai FQDN `.mysql.database.azure.com`, cek `MYSQL_ATTR_SSL_CA` |
| 500 *No application encryption key* | `APP_KEY` kosong | Isi `APP_KEY` di App settings |
| Tampilan tanpa CSS / form gagal | URL `http://` di halaman HTTPS | Sudah ditangani `trustProxies` di `bootstrap/app.php`; pastikan `APP_URL` memakai `https://` |
| Perubahan App settings tidak terbaca | Cache konfigurasi lama | Simpan App settings memicu restart, dan startup script membuat ulang cache. Bila perlu, Restart manual |
| 403 *Site disabled* setelah dipakai lama | Kuota CPU F1 60 menit/hari habis | Tunggu reset harian; jangan uji beban ke App Service F1 |
| Deployment Center gagal menyimpan | Izin Contributor atau proteksi branch | Lihat langkah 4 |
