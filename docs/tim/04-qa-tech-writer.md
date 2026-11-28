# Arahan Tugas: QA Engineer & Tech Writer (KosanHub)

> **Untuk:** _isi nama_ (QA Engineer & Tech Writer, GitHub: _isi username_)
> **Dari:** Tech Lead (`bagusardin25`)
> **Deadline:** Senin, 30 November 2026: pengumpulan laporan Tubes 1 + demo seluruh kelompok (minggu ke-12)

Bagianmu memegang nilai Test otomatis 10% + Laporan & demo 10%, plus bukti uji gagal–pulih. Saya juga menunjuk kamu sebagai **perakit laporan PDF**. Semua anggota, termasuk saya, mengirim bahan ke kamu paling lambat Minggu malam.

---

## 0. Konteks Proyek

Baca dulu, lalu berikan juga file ini ke AI agent kamu.

- **KosanHub** adalah studi kasus **K12** Tugas Besar 1 Komputasi Awan kita: platform sewa kos & tagihan bulanan.
- Target tugas: setiap merge ke `main` otomatis lewat pipeline Jenkins **Checkout → Test → Build Image → Push Image → Deploy → Smoke Test**, dipicu GitHub webhook (via Ngrok).
- **Repo:** https://github.com/bagusardin25/KosanHub (publik), branch utama `main`.
- **Stack:** Laravel 13 (PHP 8.3), PHPUnit 12 (test memakai SQLite in-memory), MySQL 8.4, Docker Compose (`app` + `worker` + `db`), Jenkins, Docker Hub.
- **Tantangan DevOps K12:** container `worker` memproses job pembuatan tagihan dari antrean. Smoke Test Jenkins memanggil `POST /api/invoice-runs` lalu menunggu status `DONE`.
- **Kondisi per 28 Nov 2026:**
  - Sudah ada 26 test (lulus di lokal & di dalam container).
  - README teknis sudah ada, tetapi tabel anggota masih `_isi nama_`.
  - Belum ada screenshot, bukti gagal–pulih, maupun laporan PDF.

### Pembagian kepemilikan file yang saya tetapkan

| Area | File / folder | Pemilik |
|---|---|---|
| Aplikasi | `app/`, `routes/`, `database/`, `config/`, `bootstrap/app.php`, `resources/views/` | Tech Lead (saya) |
| Pipeline | `Jenkinsfile` | DevOps Engineer |
| Container | `Dockerfile`, `compose.yaml`, `docker/`, `.dockerignore`, `.env.example` | Container Engineer |
| Test & dokumen | `tests/`, `README.md`, `docs/` | **QA Engineer & Tech Writer (kamu)** |

### Aturan bisnis yang diuji (syarat minimal 2 test aturan bisnis; kita sudah punya banyak)

| Aturan bisnis | Implementasi |
|---|---|
| 1 kamar = 1 kontrak aktif | `app/Services/ContractService.php` |
| Tagihan bulan pertama prorata: harga × (hari ditempati, termasuk tanggal masuk) / jumlah hari bulan itu | `app/Services/BillingCalculator.php::prorate()` |
| Denda 2% per minggu terlambat (dibulatkan ke atas), maks 10% | `BillingCalculator::lateFeePercent()` |
| Tagihan tidak terbit 2× untuk periode yang sama | `app/Services/InvoiceGenerator.php` |

### Daftar test saat ini (bahan bagian 4 laporan)

| File | Test | Menguji |
|---|---|---|
| `tests/Unit/BillingCalculatorTest.php` | `test_tagihan_bulan_pertama_dihitung_proporsional_dari_tanggal_masuk` | **Aturan:** prorata (masuk 21 Nov, Rp1,2 jt → Rp400.000) |
| | `test_masuk_tanggal_satu_membayar_harga_penuh` | **Aturan:** prorata (tanggal 1 & bulan Februari) |
| | `test_denda_keterlambatan_dua_persen_per_minggu_maksimal_sepuluh_persen` (6 kasus) | **Aturan:** denda 0%, 2%, 2%, 4%, 10%, 10% |
| | `test_nominal_denda_dihitung_dari_persen` | Nominal denda |
| `tests/Feature/ContractRuleTest.php` | `test_kamar_hanya_boleh_punya_satu_kontrak_aktif` | **Aturan:** kontrak kedua ditolak 422 |
| | `test_kamar_bisa_disewa_lagi_setelah_kontrak_lama_diakhiri` | **Aturan:** setelah kontrak selesai, kamar bisa disewa |
| | `test_harga_kontrak_mengikuti_harga_kamar_saat_kontrak_dibuat` | Harga kontrak |
| `tests/Feature/InvoiceGenerationTest.php` | `test_tagihan_tidak_terbit_dua_kali_untuk_periode_yang_sama` | **Aturan:** generate 2× → tagihan tetap 2 |
| | `test_tagihan_bulan_pertama_prorata_dan_bulan_berikutnya_penuh` | **Aturan:** prorata lalu harga penuh |
| | `test_kontrak_yang_belum_mulai_tidak_ditagih` | Kontrak masa depan tidak ditagih |
| | `test_api_memasukkan_job_tagihan_ke_antrean_untuk_worker` | **K12:** job masuk antrean (202) |
| | `test_job_tagihan_yang_diproses_worker_mencatat_hasilnya` | **K12:** status `DONE` + jumlah tagihan |
| | `test_format_periode_divalidasi` | Validasi periode |
| `tests/Feature/PaymentAndArrearsTest.php` | `test_pembayaran_terlambat_dikenai_denda_yang_dihitung_server` | **Aturan:** telat 10 hari → 4%, total dihitung server |
| | `test_tagihan_yang_sudah_lunas_tidak_bisa_dibayar_lagi` | Bayar ulang ditolak |
| | `test_daftar_tunggakan_hanya_berisi_tagihan_belum_lunas_yang_lewat_jatuh_tempo` | **Aturan:** tunggakan + denda berjalan |
| `tests/Feature/PropertyRoomApiTest.php` | 3 test | CRUD & validasi properti/kamar |
| `tests/Feature/HealthCheckTest.php` | 2 test | `/health` 200 + DB connected, halaman utama |

---

## 1. Initial Setup

Kebutuhan: Git, PHP 8.3 + Composer (Laragon, ekstensi `pdo_sqlite` & `sqlite3` aktif). Docker Desktop opsional.

```bash
git config --global user.name "Nama Lengkap"
git config --global user.email "email-yang-terdaftar-di-github"
git clone https://github.com/bagusardin25/KosanHub.git
cd KosanHub
git checkout main
git pull origin main
composer install
cp .env.example .env
php artisan key:generate
php artisan test
```

Hasil yang diharapkan: `Tests: 26 passed`. Untuk menjalankan satu file test saja:

```bash
php artisan test --filter=BillingCalculatorTest
```

---

## 2. Tugas Kamu & Detailnya

**Tanggung jawab (dari panduan tubes):** unit/feature test, skenario uji pipeline gagal–pulih, README, diagram alur pipeline, penyusunan laporan.
**Bukti di laporan:** file test, screenshot build merah lalu hijau, README, diagram, laporan PDF.

### P0: Sabtu 28 Nov

1. **Setup & jalankan test** (bagian 1). Pastikan 26 passed.
2. **PR `docs/anggota-tim`.** Isi tabel anggota di `README.md` (nama, NIM, peran, username GitHub). Datanya saya kirim ke kamu.
3. **PR `test/tambah-uji-aturan-bisnis`.** Tambahkan minimal 3 test baru yang bermakna. Ide dari saya (semua perilakunya sudah ada di kode):
   - Tagihan yang **belum** lewat jatuh tempo tidak muncul di `GET /api/arrears`.
   - Pembayaran dengan `tanggal_bayar` sebelum tanggal terbit tagihan ditolak 422 (`PaymentService`).
   - Kontrak berstatus `SELESAI` tidak bisa diakhiri lagi → 422 (`ContractService::end`).
   - Kontrak yang sudah `SELESAI` tidak ikut ditagih pada periode berikutnya (`InvoiceGenerator`).
   - Kamar yang punya riwayat kontrak tidak bisa dihapus → 422 (`RoomController::destroy`).

   Pakai pola dari test yang ada (`RefreshDatabase`, factory `Room`/`Tenant`, `ContractService`, `InvoiceGenerator`, `$this->travelTo()` untuk tanggal). Nama method bahasa Indonesia `test_...`. Jalankan `php artisan test` dan `php vendor/bin/pint` sebelum push.
4. **Siapkan kerangka laporan** (template Laporan Praktikum yang sama dengan modul) dan checklist screenshot (di bawah). Bagikan ke grup supaya semua tahu screenshot apa yang harus diambil.

### P1: Minggu 29 Nov (setelah pipeline hijau)

5. **Uji gagal–pulih (quality gate).** Skenario ini sudah saya setujui sebagai pemilik file aplikasi. Lakukan bersama DevOps yang memantau Jenkins.
   1. Catat versi yang sedang jalan: buka `http://localhost:8000/health` di laptop saya (host Jenkins). Field `version` = nomor build terakhir yang hijau.
   2. **PR A `test/uji-gagal-prorata`:** di `app/Services/BillingCalculator.php`, ubah
      `$hariDitempati = $hariDalamBulan - $tanggalMasuk->day + 1;` menjadi `$hariDitempati = $hariDalamBulan - $tanggalMasuk->day;`
      - Jalankan `php artisan test` lokal: test prorata harus **gagal**.
      - Deskripsi PR: "Skenario uji gagal–pulih (disengaja)".
      - Saya approve, lalu merge.
   3. Jenkins otomatis build → **merah di stage Test**; Build Image, Push Image, Deploy, Smoke Test *skipped*. Console log menunjukkan test prorata yang gagal.
   4. Buka lagi `/health` → `version` **masih** nomor build lama (aplikasi lama tetap berjalan).
   5. **PR B `fix/kembalikan-rumus-prorata`:** kembalikan `+ 1`, merge → build **hijau** → `/health` menampilkan nomor build baru.
   6. Screenshot setiap langkah: Stage View merah, console log test gagal, `/health` versi lama, Stage View hijau, `/health` versi baru.
6. **Diagram:**
   - Alur pipeline: GitHub → webhook → Jenkins → Docker Hub → deploy.
   - Arsitektur container.

   Keduanya sudah ada sebagai Mermaid di `README.md`. Buka https://mermaid.live, tempel kodenya, export PNG untuk laporan.
7. **Kumpulkan bahan dari semua anggota** (batas Minggu malam):
   - Saya: aplikasi & aturan bisnis.
   - DevOps: Jenkinsfile, setup, link Ngrok + akun dosen.
   - Container Engineer: `docs/container.md` + screenshot.
8. **Data kontribusi** (bagian 9 laporan):
   ```bash
   git checkout main
   git pull origin main
   git shortlog -sn --no-merges main
   gh pr list --repo bagusardin25/KosanHub --state merged --json number,title,author --limit 50
   ```

### P2: Senin 30 Nov

9. **Finalisasi laporan PDF** dengan nama `Kelompok<No>_KosanHub_TugasDevOps.pdf`, unggah ke LMS. Sebelum diunggah, saya ikut mengecek link repo, link Ngrok, dan akun dosen.
10. Saat demo: tunjukkan console log stage Test (atau `php artisan test`) dan jelaskan daftar test & aturan bisnisnya.

### Struktur laporan (wajib, dari panduan tubes)

| No | Isi | Sumber |
|---|---|---|
| 1 | Identitas kelompok, studi kasus K12 KosanHub, pembagian peran, link repo | Saya (Tech Lead) |
| 2 | Diagram alur pipeline & arsitektur container | Kamu (Mermaid README) |
| 3 | Penjelasan Dockerfile, compose.yaml, Jenkinsfile (potongan kode + alasan desain) | Container Engineer (`docs/container.md`), DevOps |
| 4 | Daftar test & aturan bisnis yang diuji | Kamu (tabel di atas + test baru) |
| 5 | Screenshot bukti (lihat checklist) | Semua |
| 6 | Bukti uji gagal–pulih (merah di Test lalu hijau) | Kamu |
| 7 | Bukti tantangan DevOps K12 (worker memproses job tagihan) | DevOps, Container Engineer |
| 8 | Link Ngrok Jenkins, username & password akun dosen | DevOps |
| 9 | Kontribusi tiap anggota (peran, PR, jumlah commit), kendala & solusi | Kamu (data git) + semua |

### Checklist screenshot (setiap screenshot harus memperlihatkan username Jenkins/Docker Hub & nama repo kelompok)

| Screenshot | Penanggung jawab | ✓ |
|---|---|---|
| GitHub webhook → *Recent Deliveries* sukses | Saya / DevOps | ☐ |
| Jenkins Credentials (nilai tersembunyi) | DevOps | ☐ |
| Konfigurasi job (trigger webhook + Pipeline from SCM) | DevOps | ☐ |
| Stage View dengan 6 stage hijau | DevOps | ☐ |
| Console log push image ke Docker Hub | DevOps | ☐ |
| Tag image di Docker Hub (nomor build + `latest`) | Container Engineer | ☐ |
| `docker compose ps` semua healthy | Container Engineer | ☐ |
| Aplikasi di browser (`http://localhost:8000`) | Kamu | ☐ |
| Respons `/health` (200, `database: connected`, `version`) | Kamu | ☐ |
| Build merah di stage Test lalu hijau | Kamu | ☐ |
| Bukti K12: console log Smoke Test (`DONE`) + log worker + tabel "Penerbitan tagihan terakhir" di Beranda / halaman proses tagihan (Antrean → Diproses worker → Selesai) | DevOps / Container Engineer / Kamu | ☐ |
| PR yang di-merge dari setiap anggota | Kamu | ☐ |

### Definisi selesai (bagianmu)

- [ ] README berisi data anggota (PR di-merge)
- [ ] ≥ 3 test baru di-merge, semua test hijau di pipeline
- [ ] Bukti gagal–pulih lengkap (merah → hijau, `/health` versi lama → baru)
- [ ] Diagram pipeline & arsitektur dalam bentuk gambar
- [ ] Laporan PDF lengkap 9 bagian, terunggah ke LMS sebelum demo

---

## 3. Instruksi untuk AI Agent Kamu

Tempel blok ini sebagai pesan pertama ke AI agent kamu, lalu lampirkan file ini, `README.md`, dan folder `tests/`.

```text
Kamu membantu saya sebagai QA Engineer & Tech Writer di proyek KosanHub
(Tugas Besar 1 Komputasi Awan: CI/CD pipeline Jenkins, studi kasus K12 sewa kos & tagihan bulanan).
Tugas saya ditetapkan oleh Tech Lead tim (GitHub bagusardin25) di docs/tim/04-qa-tech-writer.md.

Baca dulu: docs/tim/04-qa-tech-writer.md (arahan tugas saya), README.md, semua file di tests/,
dan app/Services/ (tempat aturan bisnis).
Repo: https://github.com/bagusardin25/KosanHub, branch utama main.
Stack: Laravel 13 / PHP 8.3, PHPUnit 12, test memakai SQLite in-memory (lihat phpunit.xml) dan QUEUE_CONNECTION=sync.
Deadline pengumpulan laporan & demo: Senin 30 November 2026.

Aturan kerja:
1. Kerjakan tugas di bagian "2. Tugas Kamu & Detailnya" sesuai urutan prioritas (P0 → P1 → P2).
2. File milik saya: tests/, README.md, docs/. Jangan ubah app/, Dockerfile, compose.yaml, Jenkinsfile
   tanpa bertanya ke saya dulu. Pengecualian: perubahan sementara di BillingCalculator untuk skenario uji gagal–pulih
   yang sudah disetujui Tech Lead, dan itu pun hanya setelah saya konfirmasi.
3. Test baru harus menguji perilaku nyata (aturan bisnis/validasi), memakai pola test yang sudah ada
   (RefreshDatabase, factory, ContractService, InvoiceGenerator, travelTo), dengan nama method bahasa Indonesia test_....
   Jangan mengubah kode aplikasi supaya test lulus. Jika test menemukan bug, laporkan ke saya.
4. Sebelum push: `php artisan test` hijau dan `php vendor/bin/pint`.
5. Jangan push langsung ke main. Ikuti "4. Git Workflow": branch test/..., docs/..., fix/..., commit "<tipe>: <ringkasan>", lalu PR.
6. Jangan pernah menulis password akun dosen, token, atau isi .env ke file di repo. Info itu hanya untuk laporan PDF.
7. Untuk laporan, ikuti tabel "Struktur laporan" dan "Checklist screenshot". Tulis dalam bahasa Indonesia baku yang runtut.
8. Minta konfirmasi saya sebelum merge PR atau push.

Tugas pertama: jalankan test yang ada, lalu bantu saya membuat PR test/tambah-uji-aturan-bisnis
berisi minimal 3 test baru dari daftar ide di arahan.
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
  - Contoh untuk bagianmu: `docs/anggota-tim`, `test/tambah-uji-aturan-bisnis`, `test/uji-gagal-prorata`, `fix/kembalikan-rumus-prorata`
- Format commit message: `<tipe>: <ringkasan singkat bahasa Indonesia>`, huruf kecil, tanpa titik di akhir.
  - Contoh: `test: tambah uji pembayaran sebelum tanggal terbit ditolak`, `docs: isi data anggota kelompok`
- Jangan commit `.env`, screenshot, file laporan PDF, atau data akun dosen.
- Sebelum push: `php artisan test` hijau dan `php vendor/bin/pint`. Pengecualian: PR A uji gagal–pulih memang sengaja merah.

### Langkah membuat PR

```bash
git checkout main
git pull origin main
git checkout -b test/tambah-uji-aturan-bisnis
# ... tambah test ...
php artisan test
php vendor/bin/pint
git add tests/
git commit -m "test: tambah uji aturan bisnis tagihan dan kontrak"
git push -u origin test/tambah-uji-aturan-bisnis
```

1. Buka PR: GitHub → *Compare & pull request* (atau `gh pr create --base main --fill`).
2. Deskripsi PR: apa yang diubah, kenapa, cara mengecek (misal output `php artisan test`).
3. Minta review ke saya atau anggota lain. Setelah **Approve**, merge dengan **Create a merge commit**, lalu hapus branch-nya.
4. Cek build Jenkins yang otomatis jalan setelah merge.

### Kalau `main` berubah saat kamu masih bekerja

```bash
git checkout main
git pull origin main
git checkout test/nama-branch
git merge main
# selesaikan conflict jika ada, lalu:
git push
```
