# Arahan Tugas: Container Engineer (KosanHub)

> **Untuk:** _isi nama_ (Container Engineer, GitHub: _isi username_)
> **Dari:** Tech Lead (`bagusardin25`)
> **Deadline:** Senin, 30 November 2026: pengumpulan laporan Tubes 1 + demo seluruh kelompok (minggu ke-12)

Bagianmu menyumbang nilai Containerization 15% dan bagian compose dari Tantangan DevOps K12 (container worker). Dockerfile dan compose.yaml sudah saya siapkan dan sudah lolos uji lokal. Tugasmu sekarang: menutup kekurangan yang masih ada, mendokumentasikan desainnya, dan mengumpulkan bukti untuk laporan.

---

## 0. Konteks Proyek

Baca dulu, lalu berikan juga file ini ke AI agent kamu.

- **KosanHub** adalah studi kasus **K12** Tugas Besar 1 Komputasi Awan kita: platform sewa kos & tagihan bulanan.
- Target tugas: setiap merge ke `main` otomatis lewat pipeline Jenkins **Checkout → Test → Build Image → Push Image → Deploy → Smoke Test**, dipicu GitHub webhook (via Ngrok).
- **Repo:** https://github.com/bagusardin25/KosanHub (publik), branch utama `main`.
- **Stack:** Laravel 13 (PHP 8.3), MySQL 8.4, Laravel Queue driver `database`, Docker multi-stage, Docker Compose (`app` + `worker` + `db`), Jenkins, Docker Hub.
- **Tantangan DevOps K12:** compose.yaml memuat container `worker` terpisah (**image yang sama** dengan `app`, perintah berbeda: `php artisan queue:work`) yang memproses job pembuatan tagihan dari antrean (tabel `jobs` di MySQL).
- **Kondisi per 28 Nov 2026:** `Dockerfile`, `compose.yaml`, `docker/entrypoint.sh`, `.dockerignore`, `.env.example` sudah ada. Saya sudah mengujinya lokal 16 Nov: test lulus di dalam container, ketiga service jalan, `/health` 200, worker memproses job.
- **Kekurangan yang saya tugaskan ke kamu:** service `worker` belum punya healthcheck, sehingga `docker compose ps` menampilkan worker hanya `Up`, bukan `healthy`. Padahal laporan wajib memuat screenshot *docker compose ps semua healthy*.

### Pembagian kepemilikan file yang saya tetapkan

| Area | File / folder | Pemilik |
|---|---|---|
| Aplikasi | `app/`, `routes/`, `database/`, `config/`, `bootstrap/app.php`, `resources/views/` | Tech Lead (saya) |
| Pipeline | `Jenkinsfile` | DevOps Engineer |
| Container | `Dockerfile`, `compose.yaml`, `docker/`, `.dockerignore`, `.env.example` | **Container Engineer (kamu)** |
| Test & dokumen | `tests/`, `README.md`, `docs/` (kecuali `docs/container.md` milikmu) | QA Engineer & Tech Writer |

### Ringkasan desain container yang sudah ada

**Dockerfile (multi-stage):**

| Stage | Isi | Kegunaan |
|---|---|---|
| `base` | `php:8.3-cli-alpine` + `pdo_mysql` + composer | Fondasi bersama |
| `deps-dev` | `composer install` lengkap (dengan PHPUnit) | Bahan stage test |
| `test` | Salin kode, buat `.env` sementara, `php artisan test` | Dipakai Jenkins: `docker build --target test`. Test gagal → build gagal |
| `deps-prod` | `composer install --no-dev` | Dependency production saja |
| `runtime` (akhir) | vendor prod + kode, user `www-data`, `APP_VERSION` dari build-arg, entrypoint | Image yang di-push ke Docker Hub, dipakai `app` & `worker` |

**`docker/entrypoint.sh`:** cek `APP_KEY`, lalu `config:cache`/`route:cache`/`view:cache`. Jika `RUN_MIGRATIONS=true` (hanya `app`), jalankan `migrate --force` + `db:seed --force`, lalu `exec` perintah container.

**compose.yaml vs ketentuan B panduan tubes:**

| Ketentuan | Implementasi |
|---|---|
| ≥ 2 service (app + database) | `app`, `worker`, `db` |
| Network backend `internal: true` | `backend` internal; hanya `app` juga di `frontend` dan membuka port 8000 |
| Volume data database | `db-data:/var/lib/mysql` |
| Healthcheck database | `mysqladmin ping` |
| `depends_on` + `condition: service_healthy` | `app` → `db`; `worker` → `db` & `app` |
| `restart: unless-stopped` | Semua service |
| Image dari Docker Hub, bukan `build:` | `${DOCKERHUB_USER}/kosanhub:latest` |
| Rahasia di `.env`, `.env` di `.gitignore`, ada `.env.example` | ✅ |

---

## 1. Initial Setup

Kebutuhan: Git, Docker Desktop, PHP 8.3 + Composer (opsional, untuk menjalankan test tanpa Docker).

```bash
git config --global user.name "Nama Lengkap"
git config --global user.email "email-yang-terdaftar-di-github"
git clone https://github.com/bagusardin25/KosanHub.git
cd KosanHub
git checkout main
git pull origin main
```

### Menjalankan stack lengkap di laptopmu

1. Siapkan `.env` lokal (tidak di-commit):
   ```bash
   cp .env.example .env
   docker run --rm php:8.3-cli-alpine php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
   ```
   Isi `.env`:
   - `APP_KEY=` dengan hasil perintah di atas
   - `DOCKERHUB_USER=kosanhub-local`
   - `DB_PASSWORD`, `DB_ROOT_PASSWORD`: bebas, untuk lokal saja
2. Build & jalankan. Build pertama bisa **lebih dari 10 menit**:
   ```bash
   docker build --target test -t kosanhub-local/kosanhub:test .
   docker build --build-arg APP_VERSION=lokal -t kosanhub-local/kosanhub:latest .
   docker compose up -d --wait
   docker compose ps
   curl http://localhost:8000/health
   ```
3. Cek worker:
   ```bash
   curl -X POST -H "Accept: application/json" http://localhost:8000/api/invoice-runs
   docker compose logs --tail 20 worker
   ```
   Harus ada baris `App\Jobs\GenerateMonthlyInvoices ... DONE`.
4. Matikan setelah selesai: `docker compose down`. Tambahkan `-v` untuk ikut menghapus data DB.

> Di Windows PowerShell, ketik `curl.exe`, bukan `curl` (`curl` di PowerShell 5.1 adalah alias `Invoke-WebRequest`).

> Stack lokal ini dijalankan di laptopmu sendiri, **bukan** di laptop saya yang menjadi host Jenkins. Nama project Compose-nya sama (`kosanhub`), jadi akan bentrok dengan hasil deploy pipeline.

---

## 2. Tugas Kamu & Detailnya

**Tanggung jawab (dari panduan tubes):** Dockerfile, compose.yaml, `.env.example`, healthcheck.
**Bukti di laporan:** isi file, output `docker compose ps`.

### P0: Sabtu 28 Nov

1. **Setup & jalankan stack lokal** (bagian 1) sampai `/health` 200 dan worker memproses job.
2. **PR `feat/healthcheck-worker`.** Tambahkan healthcheck pada service `worker` di `compose.yaml` supaya ketiga service tampil `(healthy)`.
   - Petunjuk dari saya: pakai bentuk `CMD` (bukan `CMD-SHELL`), misalnya `test: ["CMD", "pgrep", "-f", "queue:work"]`. Dengan `CMD-SHELL`, proses shell healthcheck sendiri ikut cocok dengan pola dan hasilnya selalu sehat.
   - Tambahkan `interval`, `timeout`, `retries`, `start_period` seperti service lain.
   - Uji: `docker compose up -d --wait`, lalu `docker compose ps` → `app`, `worker`, `db` semuanya `(healthy)`.
   - Uji juga kasus gagal: `docker compose exec worker pkill -f queue:work` → container restart karena `restart: unless-stopped`, lalu kembali healthy.
3. **Bantu DevOps menyusun `.env` production** (credential Jenkins `kosanhub-env`). Jelaskan arti tiap variabel di `.env.example`. File itu **tidak** masuk repo.

### P1: Minggu 29 Nov

4. **PR `docs/penjelasan-container`.** Buat `docs/container.md` berisi penjelasan Dockerfile & compose.yaml (potongan kode + alasan desain). Ini saya pakai langsung untuk bagian 3 laporan. Poin yang perlu ada:
   - Kenapa multi-stage dan ada stage `test`: Jenkins tidak perlu PHP, test jadi quality gate.
   - Kenapa image runtime tanpa dev dependency, user non-root, `APP_VERSION`.
   - Kenapa `app` dan `worker` memakai image yang sama.
   - Kenapa `db` & `worker` hanya di network internal; kenapa migrasi hanya di `app`.
   - Urutan start (`db` healthy → `app` healthy → `worker`) dan perbandingan ukuran image `test` vs `runtime` (`docker images`).
5. **Screenshot** setelah pipeline hijau (username Docker Hub & nama repo harus terlihat):
   - [ ] `docker compose -p kosanhub ps` di laptop saya (host Jenkins): ketiga service `(healthy)`
   - [ ] Halaman Docker Hub repo `kosanhub` → tab *Tags*: ada tag nomor build **dan** `latest`
   - [ ] Isi `Dockerfile`, `compose.yaml`, `.env.example` (bisa dari GitHub)
   - [ ] `docker compose -p kosanhub logs --tail 20 worker`: job tagihan `DONE` *(bukti K12)*
   - [ ] `git ls-files | findstr .env` → hanya `.env.example` (bukti rahasia tidak bocor)
6. **Kirim bahan laporan ke QA/Tech Writer** paling lambat Minggu malam: isi `docs/container.md`, screenshot di atas, kendala & solusi.

### P2: Senin 30 Nov

7. Siap menjelaskan saat demo: alur build multi-stage, isi compose.yaml, cara worker mengambil job, dan bukti `.env` tidak ada di repo.

### Batasan yang saya tetapkan (sesuai ketentuan tubes)

- `image:` app/worker harus dari Docker Hub (`<user>/kosanhub:latest`). **Jangan** ganti ke `build:`.
- Network `backend` harus tetap `internal: true`. Hanya `app` yang membuka port.
- `db` tetap punya volume, healthcheck, dan `restart: unless-stopped`.
- Stage `test` di Dockerfile tetap ada (dipakai Jenkins), dan stage `runtime` tetap stage **terakhir**.

### Definisi selesai (bagianmu)

- [ ] PR healthcheck worker di-merge; `docker compose ps` menampilkan 3 service healthy
- [ ] `docs/container.md` di-merge
- [ ] Screenshot P1 lengkap dan terkirim ke QA/Tech Writer

---

## 3. Instruksi untuk AI Agent Kamu

Tempel blok ini sebagai pesan pertama ke AI agent kamu, lalu lampirkan file ini, `Dockerfile`, `compose.yaml`, dan `docker/entrypoint.sh`.

```text
Kamu membantu saya sebagai Container Engineer di proyek KosanHub
(Tugas Besar 1 Komputasi Awan: CI/CD pipeline Jenkins, studi kasus K12 sewa kos & tagihan bulanan).
Tugas saya ditetapkan oleh Tech Lead tim (GitHub bagusardin25) di docs/tim/03-container-engineer.md.

Baca dulu: docs/tim/03-container-engineer.md (arahan tugas saya), README.md, Dockerfile, compose.yaml,
docker/entrypoint.sh, .env.example.
Repo: https://github.com/bagusardin25/KosanHub, branch utama main.
Stack: Laravel 13 / PHP 8.3 (image php:8.3-cli-alpine), MySQL 8.4, Laravel Queue driver database.
compose.yaml: app (port 8000) + worker (image sama, php artisan queue:work) + db (MySQL), network backend internal.
Deadline pengumpulan & demo: Senin 30 November 2026.

Aturan kerja:
1. Kerjakan tugas di bagian "2. Tugas Kamu & Detailnya" sesuai urutan prioritas (P0 → P1 → P2).
2. File milik saya: Dockerfile, compose.yaml, docker/, .dockerignore, .env.example, docs/container.md.
   Jangan ubah app/, tests/, Jenkinsfile, README.md tanpa bertanya ke saya dulu.
3. Patuhi "Batasan yang saya tetapkan" di arahan: image dari Docker Hub (bukan build:), network backend internal,
   volume + healthcheck + restart untuk db, stage test tetap ada dan stage runtime tetap terakhir.
4. Jangan pernah commit .env atau password; .env.example hanya berisi placeholder.
5. Jangan push langsung ke main. Ikuti "4. Git Workflow": branch feat/... atau docs/..., commit "<tipe>: <ringkasan>", lalu PR.
6. Setiap perubahan compose/Dockerfile harus diuji: docker build --target test, docker build, docker compose up -d --wait,
   docker compose ps (semua healthy), curl http://localhost:8000/health.
7. Minta konfirmasi saya sebelum menjalankan perintah yang menghapus volume/image (misal `down -v`) atau push ke GitHub.
8. Gunakan bahasa Indonesia dalam penjelasan, commit message, dan deskripsi PR.

Tugas pertama: bantu saya menjalankan stack lokal (bagian 1 arahan), lalu buat PR feat/healthcheck-worker
sampai docker compose ps menampilkan app, worker, db semuanya healthy.
```

---

## 4. Git Workflow

Aturan Git yang saya tetapkan untuk semua anggota.

### Sekali saja: identitas Git

```bash
git config --global user.name "Nama Lengkap"
git config --global user.email "email-yang-terdaftar-di-github"
```

Email **harus sama** dengan email akun GitHub-mu. Kalau berbeda, commit tidak tercatat sebagai kontribusimu di GitHub, padahal dosen menilai kontribusi dari riwayat ini.

### Aturan

- `main` hanya berubah lewat **pull request**. Jangan pernah `git push origin main`.
- Satu branch = satu tujuan kecil. Format nama: `<tipe>/<deskripsi-kebab-case>`.
  - Tipe: `feat/`, `fix/`, `test/`, `docs/`, `ci/`, `chore/`, `refactor/`
  - Contoh untuk bagianmu: `feat/healthcheck-worker`, `docs/penjelasan-container`
- Format commit message: `<tipe>: <ringkasan singkat bahasa Indonesia>`, huruf kecil, tanpa titik di akhir.
  - Contoh: `feat: tambah healthcheck untuk service worker`
- Jangan commit `.env`, `vendor/`, atau screenshot.
- Setiap merge ke `main` memicu Jenkins, yang men-deploy compose.yaml terbaru. Uji dulu di lokal.

### Langkah membuat PR

```bash
git checkout main
git pull origin main
git checkout -b feat/healthcheck-worker
# ... ubah compose.yaml, uji dengan docker compose ...
git add compose.yaml
git commit -m "feat: tambah healthcheck untuk service worker"
git push -u origin feat/healthcheck-worker
```

1. Buka PR: GitHub → *Compare & pull request* (atau `gh pr create --base main --fill`).
2. Deskripsi PR: apa yang diubah, kenapa, cara mengecek, plus screenshot `docker compose ps`.
3. Minta review ke saya atau anggota lain. Setelah **Approve**, merge dengan **Create a merge commit**, lalu hapus branch-nya.
4. Cek build Jenkins yang otomatis jalan. Kalau merah, segera perbaiki lewat PR `fix/...`.

### Kalau `main` berubah saat kamu masih bekerja

```bash
git checkout main
git pull origin main
git checkout feat/nama-branch
git merge main
# selesaikan conflict jika ada, lalu:
git push
```
