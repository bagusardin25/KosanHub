# Arahan Tugas: PaaS Engineer (Tubes 2 Azure, KosanHub)

> **Untuk:** Rr Khaila Widyaloka (PaaS Engineer, GitHub: `khaila766`)
> **Dari:** Cloud Lead (`bagusardin25`)
> **Deadline:** _isi_ (lihat [`00-ringkasan.md`](00-ringkasan.md)). Target jalur ini: **Hari 2–5**.

Bagianmu memegang **Jalur PaaS 25%**, bobot terbesar di Tubes 2: CI/CD GitHub Actions berjalan, konfigurasi lewat App settings, serta semua fitur & aturan bisnis berfungsi di `azurewebsites.net`. Pengalamanmu menguji aturan bisnis di Tubes 1 langsung terpakai, karena asprak akan mencoba semua fitur di URL ini. Kalau ada yang macet lebih dari satu jam, langsung kabari saya.

---

## 0. Konteks

Baca dulu [`00-ringkasan.md`](00-ringkasan.md), lalu berikan file itu, file ini, dan [`docs/azure-app-service.md`](../../azure-app-service.md) ke AI agent kamu.

- Target jalur B: kode KosanHub di-deploy ke **App Service F1 (Publish: Code)** oleh **GitHub Actions** dari Deployment Center, dengan database **Azure Database for MySQL Flexible Server B1MS**.
- **Kode sudah saya siapkan dan sudah ada di `main`** (PR #13, di-merge 21 Desember 2026), jadi kamu tidak perlu mengubah kode aplikasi:

  | Kebutuhan App Service | Sudah ditangani oleh |
  |---|---|
  | nginx harus melayani `public/` | `azure/nginx.conf`, dipasang oleh `azure/startup.sh` |
  | Cache config/route/view + migrasi & seeder saat start | `azure/startup.sh` (aktif bila `RUN_MIGRATIONS=true`) |
  | Konfigurasi tanpa `.env` | `azure/appsettings.example.json` (ditempel ke App settings) |
  | HTTPS di belakang load balancer (CSS & form tidak rusak) | `trustProxies` di `bootstrap/app.php` + test `AzureAppServiceTest` |
  | Versi di footer & `/health` untuk bukti CI/CD | file `VERSION` (saat ini `2.0.0`) |
  | Tidak ada proses worker di F1 | App setting `QUEUE_CONNECTION=sync` |

- **Panduan langkah demi langkah sudah lengkap di [`docs/azure-app-service.md`](../../azure-app-service.md).** File ini mengatur urutan, pembagian dengan Cloud Lead, dan bukti yang harus dikumpulkan.
- Jalur ini dimulai setelah akses Contributor aktif (Hari 1, Cloud Lead).

| Nama | Nilai |
|---|---|
| Resource group | `rg-k12-kosanhub` |
| MySQL Flexible Server | `db-k12-kosanhub` (Burstable B1MS, storage minimum), database `kosanhub` |
| App Service Plan | `asp-k12-kosanhub` (Linux, Free F1) |
| Web App | `web-k12-kosanhub` (Publish: Code, PHP 8.3) |
| URL | `https://web-k12-kosanhub.azurewebsites.net` |
| Tag | `kelompok=K12`, `matakuliah=komputasi-awan` |

---

## 1. Initial Setup

- Terima akses Azure dari Cloud Lead dan pastikan `rg-k12-kosanhub` terlihat di Portal.
- Repo lokal mutakhir (PHP 8.3 + Composer di Laragon yang kamu pakai di Tubes 1 sudah cukup):

```bash
git checkout main
git pull origin main
composer install
php artisan test
```

- Siapkan `APP_KEY` khusus Web App di laptop. Nilainya disimpan untuk App settings, **jangan di-commit**:

```bash
php artisan key:generate --show
```

---

## 2. Tugas Kamu & Detailnya

### P0: Database terkelola (Hari 2–3)

1. Buat **Flexible Server** sesuai [`docs/azure-app-service.md`](../../azure-app-service.md) langkah 1. Poin yang sering terlewat:
   - region **sama** dengan resource group;
   - Compute **Burstable B1MS**, storage minimum;
   - **Backup retention tetap 7 hari** (bawaan). Jangan dikurangi, karena tantangan K12 (point-in-time restore) bergantung pada backup ini;
   - Networking **Public access**, centang *Allow public access from any Azure service within Azure to this server*. **Jangan** menambah rentang `0.0.0.0–255.255.255.255`;
   - tag lengkap.
2. Simpan username & password admin di password manager-mu.
   - Bagikan hanya lewat chat pribadi ke Cloud Lead dan Analis Tantangan & Laporan (butuh untuk tantangan K12).
   - Jangan tulis di repo, grup, atau laporan.
3. Setelah server jadi:
   - menu **Databases** → Add → `kosanhub` (charset `utf8mb4`, collation `utf8mb4_unicode_ci`);
   - cek **Server parameters** → `require_secure_transport` = `ON`.
4. Screenshot untuk laporan:
   - Overview (B1MS terlihat);
   - Networking/firewall;
   - daftar Databases;
   - `require_secure_transport`.

### P0: Web App (Hari 3–4)

5. Buat **App Service Plan F1 + Web App** sesuai [`docs/azure-app-service.md`](../../azure-app-service.md) langkah 2. Publish **Code**, runtime **PHP 8.3**, Linux, tag lengkap di keduanya.
6. **Environment variables** (langkah 3):
   - Advanced edit → tempel isi `azure/appsettings.example.json`;
   - ganti `<...>` dengan `APP_KEY` dari langkah setup, serta username & password admin Flexible Server → Apply.
7. **Startup Command** (langkah 3): `bash /home/site/wwwroot/azure/startup.sh` → Save.
   - Sebelum kode ter-deploy, file ini belum ada, jadi wajar kalau situs belum jalan.
8. **Deployment Center bersama Cloud Lead** (langkah 4). Langkah ini butuh role Owner, jadi dikerjakan dari akun Bagus. Kamu mendampingi dan menyiapkan semuanya.
   - Cloud Lead melonggarkan branch protection sementara, menyambungkan GitHub → `bagusardin25/KosanHub` → branch `main` (User-assigned identity), lalu mengembalikan branch protection.
   - Setelah itu `git pull origin main` dan buka file workflow baru di `.github/workflows/` (biasanya `main_web-k12-kosanhub.yml`).
   - Pastikan `php-version: '8.3'`. Kalau berbeda, perbaiki lewat PR `ci: sesuaikan versi php workflow azure`.
9. **Pantau sampai hijau:**
   - tab **Actions** di GitHub sampai run hijau;
   - Web App → **Log stream** sampai muncul baris `[kosanhub-startup] Menjalankan migrasi dan seeder` dan `[kosanhub-startup] Selesai`.
10. **Uji di `https://web-k12-kosanhub.azurewebsites.net`:**
    - `/health` → `{"status":"ok","database":"connected","version":"2.0.0",...}`;
    - beranda tampil dengan CSS dan URL `https://` (bukan halaman default Azure);
    - coba singkat semua menu: properti/kamar, penyewa, kontrak, tagihan, pembayaran, tunggakan. Analis Tantangan & Laporan menguji aturan bisnisnya lebih lengkap.
    - Catatan: di App Service, Proses Tagihan langsung berstatus `DONE` (bukan `PENDING`) karena `QUEUE_CONNECTION=sync`. Ini disengaja dan dijelaskan di `docs/azure-app-service.md`.
    - Kalau error, cek tabel *Troubleshooting khusus KosanHub* di `docs/azure-app-service.md` sebelum mengubah apa pun.
11. **Kabari Analis Tantangan & Laporan** bahwa database PaaS sudah berisi data. Tantangan K12 bisa mulai setelah ini.

### P1: Bukti CI/CD (Hari 5)

12. Screenshot **sebelum**: footer "Versi 2.0.0" dan `/health` berisi `"version":"2.0.0"`.
13. Buat perubahan kecil yang terlihat, lewat PR dari akunmu:

    ```bash
    git checkout main
    git pull origin main
    git checkout -b chore/naikkan-versi-2.0.1
    # ubah isi file VERSION menjadi 2.0.1
    git add VERSION
    git commit -m "chore: naikkan versi aplikasi ke 2.0.1"
    git push -u origin chore/naikkan-versi-2.0.1
    ```

14. Setelah PR di-approve dan **di-merge**, catat:

    | Waktu | Sumber |
    |---|---|
    | Jam merge | halaman PR di GitHub |
    | Jam run Actions mulai & selesai | tab Actions |
    | Jam versi 2.0.1 tampil di Web App | refresh footer & `/health` |

    Selisih jam merge sampai versi baru tampil = **waktu push sampai live** jalur PaaS. Screenshot **sesudah** (footer 2.0.1 + `/health`) dan run Actions yang hijau.

### P1: Bahan perbandingan & laporan (Hari 5–6)

15. Kirim ke Analis Tantangan & Laporan paling lambat Hari 6. Bahan untuk laporan bagian 5–6:
    - konfigurasi App Service Plan (F1 Linux);
    - Overview Web App;
    - **Environment variables** dengan nilai tersembunyi (jangan klik *Show value*);
    - Startup Command;
    - Deployment Center + run Actions hijau;
    - Flexible Server + firewall;
    - aplikasi di `azurewebsites.net`;
    - `/health`;
    - Log stream `[kosanhub-startup]`;
    - bukti CI/CD sebelum/sesudah + tabel waktu.

    Bahan untuk tabel perbandingan:

    | Aspek | Isi dari kamu |
    |---|---|
    | Komponen yang dikelola tim | kode, App settings, startup script, konfigurasi nginx. Platform mengurus OS, runtime PHP, TLS/HTTPS, patch & backup database |
    | Jumlah langkah deploy | langkah awal (sekali) vs langkah setiap rilis (cukup merge PR) |
    | Waktu push sampai live | angka dari langkah 14 |
    | Cara melihat log | Log stream, log run GitHub Actions, SSH console App Service |
    | Cara scaling | naik tier App Service Plan (F1 → B1/S1). F1 tidak bisa menambah instance |
    | Kendala | yang kamu temui, mis. izin Deployment Center, kuota CPU F1 |

16. **PR dokumentasi:** perbarui `docs/azure-app-service.md` dengan hal yang ternyata berbeda di lapangan (kendala & solusi, tanpa nilai rahasia), lewat branch `docs/...` dari akunmu.

### P2: Hemat kredit & penilaian (Hari 7)

17. Setelah tantangan K12 dan bukti CI/CD selesai:
    - **Stop** Flexible Server dari Portal bila tidak dipakai lebih dari sehari. Server otomatis menyala lagi setelah 30 hari.
    - Selama server berhenti, `/health` Web App akan `503 database: disconnected`. Itu normal.
18. Hindari uji beban ke Web App. Kuota CPU F1 hanya 60 menit/hari, dan bila habis situs menampilkan 403 sampai reset harian.
19. Hari penilaian: **Start** Flexible Server sekitar 30 menit sebelumnya, lalu cek `/health`.

### Definisi selesai (bagian kamu)

- [ ] `db-k12-kosanhub` (B1MS, backup 7 hari, firewall hanya layanan Azure, TLS wajib) + database `kosanhub`
- [ ] `asp-k12-kosanhub` (F1 Linux) + `web-k12-kosanhub` (Code, PHP 8.3), tag lengkap
- [ ] Semua konfigurasi lewat App settings, tidak ada `.env` produksi di repo
- [ ] Deployment Center tersambung, workflow di repo, run Actions hijau
- [ ] Migrasi & seeder jalan (Log stream), semua fitur & `/health` OK di `azurewebsites.net`
- [ ] Bukti CI/CD 2.0.0 → 2.0.1 + waktu push sampai live
- [ ] Bahan laporan & data perbandingan terkirim ke Analis Tantangan & Laporan
- [ ] PR dokumentasi dari akunmu

---

## 3. Instruksi untuk AI Agent Kamu

```text
Kamu membantu saya sebagai PaaS Engineer di proyek KosanHub
(Tugas Besar 2 Komputasi Awan: deploy ke Azure, studi kasus K12).
Tugas saya: jalur B – PaaS, yaitu Azure App Service F1 (Publish: Code, PHP 8.3) yang di-deploy
GitHub Actions dari Deployment Center, dengan Azure Database for MySQL Flexible Server B1MS.

Baca dulu: docs/tim/tubes2/00-ringkasan.md, docs/tim/tubes2/03-paas-engineer.md,
docs/azure-app-service.md, azure/startup.sh, azure/nginx.conf, dan azure/appsettings.example.json.
Repo: https://github.com/bagusardin25/KosanHub (publik), branch utama main.

Aturan kerja:
1. Ikuti "2. Tugas Kamu & Detailnya" berurutan. Pandu saya langkah demi langkah di Azure Portal.
2. Nama resource wajib asp-k12-kosanhub, web-k12-kosanhub, dan db-k12-kosanhub di resource group
   rg-k12-kosanhub, dengan tag kelompok=K12 dan matakuliah=komputasi-awan.
3. Semua konfigurasi lewat Environment variables Web App. Jangan membuat atau meng-commit .env berisi
   kredensial produksi, dan jangan meminta atau menampilkan password, APP_KEY, atau connection string.
4. Firewall Flexible Server hanya mengizinkan layanan Azure. Jangan membuka 0.0.0.0–255.255.255.255.
   Jangan mengurangi backup retention (dibutuhkan untuk tantangan point-in-time restore).
5. Kode aplikasi sudah disiapkan untuk App Service. Sebelum mengubah kode, cek dulu tabel
   troubleshooting di docs/azure-app-service.md dan tanyakan ke saya.
6. Perubahan repo lewat branch + pull request, commit "<tipe>: <ringkasan>" bahasa Indonesia.
   Jangan push ke main.
```
