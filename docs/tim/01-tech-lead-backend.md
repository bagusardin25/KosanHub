# Rencana Kerja Saya: Tech Lead / Backend (KosanHub)

> **Pemegang peran:** saya, Tech Lead (GitHub `bagusardin25`)
> **Deadline:** Senin, 30 November 2026: pengumpulan laporan Tubes 1 + demo seluruh kelompok (minggu ke-12)
> **Prinsip saya:** tiga anggota lain baru bisa bekerja setelah langkah P0 di bawah selesai. Jadi P0 saya bereskan **hari ini**, sebelum hal lain.

---

## 0. Konteks Proyek

File ini juga saya berikan ke AI agent saya sebagai konteks.

- **KosanHub** adalah studi kasus **K12** Tugas Besar 1 Komputasi Awan kelompok kami: platform sewa kos & tagihan bulanan.
- Target tugas: setiap merge ke `main` otomatis lewat pipeline Jenkins **Checkout → Test → Build Image → Push Image → Deploy → Smoke Test**, dipicu GitHub webhook (via Ngrok).
- **Repo:** https://github.com/bagusardin25/KosanHub (publik, saya owner-nya), branch utama `main`.
- **Stack:** Laravel 13 (PHP 8.3), MySQL 8.4, Laravel Queue driver `database`, Docker multi-stage, Docker Compose (`app` + `worker` + `db`), Jenkins, Docker Hub.
- **Tantangan DevOps K12:** container `worker` (image sama dengan `app`, perintah `php artisan queue:work`) memproses job pembuatan tagihan dari antrean. Smoke Test memanggil `POST /api/invoice-runs` lalu menunggu status `DONE`.
- **Kondisi per 28 Nov 2026:**
  - Kode aplikasi, 26 test, Dockerfile, compose.yaml, dan Jenkinsfile sudah saya siapkan dan lolos uji lokal, tetapi **masih di PR #1** (`fitur-kosanhub`, belum di-merge).
  - Belum ada: job Jenkins, webhook, image di Docker Hub, screenshot, laporan.
  - Semua commit sejauh ini masih atas nama saya. Karena itu setiap anggota saya beri PR sendiri sesuai perannya.

### Pembagian kepemilikan file yang saya tetapkan

| Area | File / folder | Pemilik |
|---|---|---|
| Aplikasi | `app/`, `routes/`, `database/`, `config/`, `bootstrap/app.php`, `resources/views/` | **Saya (Tech Lead)** |
| Pipeline | `Jenkinsfile` | DevOps Engineer |
| Container | `Dockerfile`, `compose.yaml`, `docker/`, `.dockerignore`, `.env.example` | Container Engineer |
| Test & dokumen | `tests/`, `README.md`, `docs/` | QA Engineer & Tech Writer |

Siapa pun boleh mengubah file milik peran lain, asal mengabari pemiliknya dulu.

---

## 1. Initial Setup

Kebutuhan: Git, PHP 8.3 + Composer (Laragon, ekstensi `pdo_sqlite` & `sqlite3` aktif), GitHub CLI `gh`, Docker Desktop.

Repo sudah ada di laptop saya (folder `kosanhub`). Untuk memastikan semuanya mutakhir setelah PR #1 di-merge:

```bash
git fetch origin
git checkout main
git pull origin main
composer install
php artisan test
```

Hasil yang diharapkan: semua test hijau (26 passed).

---

## 2. Tugas Saya & Detailnya

**Tanggung jawab saya (dari panduan tubes):** struktur project, endpoint, aturan bisnis, migrasi & seeder.
**Bukti di laporan:** kode fitur inti dan pull request yang di-merge.

### P0: Sabtu 28 Nov (memblokir anggota lain)

1. **Undang semua anggota dan akun dosen.** Repo → Settings → Collaborators → *Add people*. Saat ini kolaborator baru saya dan `rizqira11`. Saya ingatkan semua untuk menerima undangan.
2. **Merge PR #1** (https://github.com/bagusardin25/KosanHub/pull/1):
   - Saya minta satu anggota membuka tab *Files changed* → *Review changes* → **Approve** dengan komentar singkat.
   - Merge dengan **Create a merge commit** (bukan *squash*, supaya riwayat commit tetap utuh).
   - Lalu `git checkout main` dan `git pull origin main`.
3. **Proteksi branch `main`** setelah PR #1 masuk. Settings → Branches → *Add classic branch protection rule*:
   - Branch name pattern: `main`
   - ✅ *Require a pull request before merging*, *Required approvals*: 1
   - ✅ *Do not allow bypassing the above settings* (saya sebagai owner pun harus lewat PR)
4. **Kirim info ke tim:**
   - Nama, NIM, dan username GitHub semua anggota ke QA/Tech Writer (untuk README & laporan).
   - Konfirmasi bahwa host Jenkins adalah laptop saya. Jenkins sudah terpasang sebagai Windows service di port 8080 dan Ngrok juga sudah ada, jadi DevOps bekerja bersama saya di laptop ini.
5. **Pasang webhook** setelah DevOps menyiapkan URL Ngrok. Di repo pribadi hanya owner yang bisa mengubah Settings, jadi saya yang memasangnya:
   - Settings → Webhooks → *Add webhook*
   - Payload URL: `https://<domain-ngrok>/github-webhook/` (garis miring di akhir wajib)
   - Content type: `application/json`, event: *Just the push event*, ✅ Active
   - Cek tab *Recent Deliveries*: harus status 200. Screenshot-nya saya kirim ke DevOps.

### P1: Sabtu–Minggu

6. **Review PR anggota secepatnya** (target saya < 2 jam). Yang saya cek:
   - tidak ada `.env`, token, atau password;
   - `php artisan test` hijau;
   - perubahan sesuai peran.
7. **Siap menjelaskan backend saat demo.** Peta yang saya pegang:

   | Aturan bisnis | Implementasi | Test |
   |---|---|---|
   | 1 kamar = 1 kontrak aktif | `app/Services/ContractService.php` (lock baris kamar) + index unik `contracts.active_room_id` | `tests/Feature/ContractRuleTest.php` |
   | Tagihan bulan pertama prorata | `app/Services/BillingCalculator.php::prorate()` | `tests/Unit/BillingCalculatorTest.php`, `InvoiceGenerationTest` |
   | Denda 2%/minggu, maks 10% | `BillingCalculator::lateFeePercent()`, dipakai `PaymentService` | `BillingCalculatorTest`, `PaymentAndArrearsTest` |
   | Tagihan tidak terbit 2× per periode | `app/Services/InvoiceGenerator.php` + index unik `invoices(contract_id, periode)` | `InvoiceGenerationTest` |
   | Worker memproses job tagihan (K12) | `app/Jobs/GenerateMonthlyInvoices.php`, `Api/InvoiceRunController.php` | `InvoiceGenerationTest` |

   Asumsi tim yang saya tetapkan:
   - Jatuh tempo = tanggal terbit + 7 hari.
   - Minggu keterlambatan dibulatkan ke atas.
   - Denda dihitung di server, bukan dikirim klien.

8. **(Opsional, hanya jika P0–P1 beres) satu PR backend kecil** + test-nya:
   - `feat: tambah perintah artisan tagihan:generate`: membuat `InvoiceRun` lalu dispatch job, memudahkan demo lewat terminal; atau
   - `feat: tambah endpoint ubah kontrak`: `PATCH /api/contracts/{id}`, hanya harga/tanggal, kontrak aktif saja.

   Aturan bisnis yang sudah ada tidak saya ubah tanpa memperbarui test.
9. **Bahan laporan dari saya untuk QA/Tech Writer** (paling lambat Minggu malam):
   - identitas kelompok & pembagian peran;
   - penjelasan aplikasi: fitur, entitas properti → kamar → kontrak → tagihan → pembayaran, `invoice_runs`;
   - aturan bisnis + asumsi;
   - kendala & solusi dari sisi saya.

### P2: Minggu malam / Senin pagi

10. **Gladi demo.** Alur demo:
    1. Buka repo GitHub.
    2. Tunjukkan PR yang di-merge.
    3. Login Jenkins via Ngrok dengan akun dosen.
    4. Merge satu PR kecil → build otomatis → 6 stage hijau.
    5. Buka `http://localhost:8000` dan `/health` (`version` = nomor build).
    6. `POST /api/invoice-runs` → status `DONE` → `GET /api/arrears`.
11. **Cek akhir sebelum laporan dikumpulkan:**
    - semua anggota punya PR yang di-merge;
    - `main` terproteksi;
    - akun dosen bisa login;
    - Jenkins + Ngrok + Docker Desktop di laptop saya menyala selama masa penilaian.

### Definisi selesai (bagian saya)

- [ ] PR #1 di-merge ke `main` dan `main` terproteksi
- [ ] Semua anggota + akun dosen sudah jadi kolaborator
- [ ] Webhook terpasang, *Recent Deliveries* 200
- [ ] Semua PR anggota sudah saya review & merge
- [ ] Bahan laporan bagian saya terkirim ke QA/Tech Writer
- [ ] Siap menjelaskan aturan bisnis & memimpin alur demo

---

## 3. Instruksi untuk AI Agent Saya

Blok ini saya tempel sebagai pesan pertama ke AI agent saya, lalu saya lampirkan file ini dan `README.md`.

```text
Kamu membantu saya sebagai Tech Lead / Backend di proyek KosanHub
(Tugas Besar 1 Komputasi Awan: CI/CD pipeline Jenkins, studi kasus K12 sewa kos & tagihan bulanan).
Saya owner repo (GitHub bagusardin25) dan yang mengatur pembagian tugas tim.

Baca dulu: docs/tim/01-tech-lead-backend.md (rencana kerja saya) dan README.md.
Repo: https://github.com/bagusardin25/KosanHub, branch utama main.
Stack: Laravel 13 / PHP 8.3, MySQL 8.4 (test pakai SQLite in-memory), Laravel Queue driver database,
Docker Compose (app + worker + db), Jenkins (Windows service di laptop saya).
Deadline pengumpulan & demo: Senin 30 November 2026.

Aturan kerja:
1. Kerjakan tugas di bagian "2. Tugas Saya & Detailnya" sesuai urutan prioritas (P0 → P1 → P2).
2. Area kode milik saya: app/, routes/, database/, config/, bootstrap/app.php, resources/views/.
   Jangan ubah Jenkinsfile, Dockerfile, compose.yaml, tests/, README.md tanpa bertanya ke saya dulu
   (file-file itu milik anggota lain).
3. Jangan pernah commit .env, token, password, atau file database/*.sqlite.
4. Jangan push langsung ke main. Ikuti "4. Git Workflow": buat branch feat/..., fix/..., dll.,
   commit kecil dengan format "<tipe>: <ringkasan>", lalu buat pull request.
5. Sebelum push: jalankan `php artisan test` (harus hijau) dan `php vendor/bin/pint`.
6. Setiap perubahan aturan bisnis wajib disertai/diperbarui test-nya.
7. Minta konfirmasi saya sebelum: merge PR, mengubah setting repo GitHub, menghapus file, atau push.
8. Untuk langkah di UI GitHub (undang kolaborator, branch protection, webhook), pandu saya langkah demi langkah.
   Jangan meminta atau mengetik token/password saya.
9. Gunakan bahasa Indonesia dalam penjelasan, commit message, dan deskripsi PR.

Tugas pertama: bantu saya menyelesaikan P0 nomor 1–3 (undang anggota, merge PR #1, proteksi branch main),
lalu cek `git log --oneline main` untuk memastikan semua commit PR #1 sudah ada di main.
```

---

## 4. Git Workflow

Aturan ini saya tetapkan untuk semua anggota, termasuk saya sendiri.

### Sekali saja: identitas Git

```bash
git config --global user.name "Nama Lengkap"
git config --global user.email "email-yang-terdaftar-di-github"
```

Email **harus sama** dengan email akun GitHub. Kalau berbeda, commit tidak tercatat sebagai kontribusi di GitHub, padahal dosen menilai kontribusi dari riwayat ini.

### Aturan

- `main` hanya berubah lewat **pull request**. Tidak ada yang `git push origin main`.
- Satu branch = satu tujuan kecil. Format nama: `<tipe>/<deskripsi-kebab-case>`.
  - Tipe: `feat/`, `fix/`, `test/`, `docs/`, `ci/`, `chore/`, `refactor/`
  - Contoh untuk bagian saya: `feat/perintah-generate-tagihan`, `fix/validasi-kontrak`
- Format commit message: `<tipe>: <ringkasan singkat bahasa Indonesia>`, huruf kecil, tanpa titik di akhir.
  - Contoh: `feat: tambah perintah artisan tagihan:generate`, `fix: tolak tanggal selesai sebelum tanggal mulai`
- Commit kecil dan sering. Jangan commit `vendor/`, `.env`, `database/*.sqlite`, atau screenshot.
- Sebelum push: `php artisan test` hijau dan `php vendor/bin/pint` (merapikan format kode).

### Langkah membuat PR

```bash
git checkout main
git pull origin main
git checkout -b feat/nama-task
# ... ubah kode ...
php artisan test
php vendor/bin/pint
git add <file-yang-diubah>
git commit -m "feat: ringkasan perubahan"
git push -u origin feat/nama-task
```

1. Buka PR: GitHub → *Compare & pull request* (atau `gh pr create --base main --fill`).
2. Deskripsi PR: apa yang diubah, kenapa, cara mengecek, dan screenshot bila relevan.
3. Minta review ke satu anggota lain. Setelah **Approve**, merge dengan **Create a merge commit**, lalu hapus branch-nya.
4. Setelah merge, Jenkins otomatis build `main`. Cek Stage View. Kalau merah, segera perbaiki lewat PR `fix/...`.

### Kalau `main` berubah saat masih bekerja

```bash
git checkout main
git pull origin main
git checkout feat/nama-task
git merge main
# selesaikan conflict jika ada, lalu:
git push
```

### Standar review saya (dan yang saya harapkan dari reviewer lain)

- Cek *Files changed*: tidak ada rahasia, perubahan sesuai judul, test ikut diperbarui.
- Beri komentar yang bermakna, bukan cuma "ok". Komentar review juga bukti kolaborasi.
