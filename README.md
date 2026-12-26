# KosanHub

Platform pengelolaan kos-kosan untuk pemilik dengan banyak unit kamar: data properti & kamar, penyewa & kontrak sewa, tagihan bulanan otomatis, pencatatan pembayaran, dan daftar tunggakan.

Tugas Besar 1 Komputasi Awan: DevOps CI/CD Pipeline Jenkins (studi kasus K12).

## Anggota Kelompok

| Nama | NIM | Peran | GitHub |
|---|---|---|---|
| Bagus Ardin Prayoga | 102062400064 | Tech Lead / Backend | `bagusardin25` |
| Saiyidinal Fadhail’Amal | 102062400109 | DevOps Engineer | `SaiyidinaFadhailAmal` |
| Zahwa Aisya Nabila | 102062400046 | Container Engineer | `ZahwaAisyaNabila` |
| Rr Khaila Widyaloka | 102062400066 | QA Engineer & Tech Writer | `khaila766` |

## Stack

- **Aplikasi:** Laravel 13 (PHP 8.3), REST API + antarmuka web Blade
- **Database:** MySQL 8.4 (test otomatis memakai SQLite in-memory)
- **Antrean:** Laravel Queue driver `database`, diproses oleh container worker
- **Container:** Docker multi-stage build, Docker Compose (`app`, `worker`, `db` dengan healthcheck)
- **CI/CD:** Jenkins (Pipeline script from SCM) + GitHub webhook via Ngrok domain statis, image di Docker Hub (`saiyidinal/kosanhub`)

## Arsitektur

### Alur pipeline

```mermaid
flowchart LR
    Dev[Developer] -->|push / merge PR| GH[GitHub]
    GH -->|webhook via Ngrok| J[Jenkins]
    J --> C[Checkout] --> T[Test<br/>docker build --target test] --> B[Build Image<br/>tag build & latest]
    B --> P[Push Image] --> DH[(Docker Hub)]
    P --> D[Deploy<br/>docker compose pull + up]
    DH -.->|pull image| D
    D --> S[Smoke Test<br/>/health + job tagihan]
```

### Arsitektur container

```mermaid
flowchart LR
    U[Browser / curl] -->|port 8000| APP
    subgraph frontend [network frontend]
        APP[app<br/>php artisan serve]
    end
    subgraph backend [network backend - internal]
        APP
        W[worker<br/>php artisan queue:work]
        DB[(db<br/>MySQL 8.4)]
    end
    APP -->|simpan job ke tabel jobs| DB
    W -->|ambil & proses job| DB
    DB --- V[(volume db-data)]
```

`app` dan `worker` memakai **image yang sama** (`saiyidinal/kosanhub:latest`) dengan perintah berbeda. Hanya `app` yang membuka port ke host; `db` dan `worker` hanya ada di network `backend` (`internal: true`). Ketiga service dilengkapi `healthcheck` (`mysqladmin ping` untuk `db`, `/health` untuk `app`, dan `pgrep -f queue:work` untuk `worker`). Dokumentasi container lebih detail tersedia di [`docs/container.md`](docs/container.md).

## Fitur & Endpoint

| Method | Endpoint | Keterangan |
|---|---|---|
| GET | `/health` | Status aplikasi & koneksi database (200 / 503) |
| GET | `/` | Halaman ringkasan: statistik, tunggakan, proses tagihan terakhir |
| CRUD | `/api/properties` | Properti kos |
| CRUD | `/api/rooms` | Kamar (`?property_id=`) |
| CRUD | `/api/tenants` | Penyewa |
| GET/POST | `/api/contracts` | Daftar & buat kontrak sewa |
| POST | `/api/contracts/{id}/end` | Akhiri kontrak |
| POST | `/api/invoice-runs` | Picu pembuatan tagihan bulanan (`{"periode":"2026-12"}`, default bulan ini), diproses worker, balas 202 |
| GET | `/api/invoice-runs/{id}` | Status proses: PENDING → PROCESSING → DONE/FAILED |
| GET | `/api/invoices` | Daftar tagihan (`?periode=`, `?status=`, `?contract_id=`) |
| POST | `/api/invoices/{id}/payments` | Lunasi tagihan (`{"metode":"TRANSFER","tanggal_bayar":"2026-12-05"}`) |
| GET | `/api/arrears` | Daftar tunggakan beserta denda berjalan |
| GET | `/kamar`, `/penyewa`, `/kontrak`, `/tagihan`, `/tunggakan` | Halaman web pengelolaan properti/kamar, penyewa, kontrak, tagihan, dan tunggakan |

## Aturan Bisnis

| Aturan | Implementasi |
|---|---|
| Satu kamar hanya untuk satu kontrak aktif | `ContractService::create()` (lock baris kamar) + index unik `contracts.active_room_id` |
| Tagihan bulan pertama proporsional sesuai tanggal masuk | `BillingCalculator::prorate()`: harga × (hari ditempati, termasuk tanggal masuk) / jumlah hari bulan itu |
| Denda keterlambatan 2% per minggu, maksimal 10% | `BillingCalculator::lateFeePercent()` |
| Tagihan bulanan tidak terbit dua kali untuk periode yang sama | `InvoiceGenerator` (cek + index unik `invoices(contract_id, periode)`) |

Asumsi yang kami tetapkan:
- Jatuh tempo = tanggal terbit + 7 hari. Tagihan reguler terbit tanggal 1; tagihan bulan pertama terbit di tanggal masuk.
- Minggu keterlambatan dibulatkan ke atas: telat 1–7 hari = 2%, 8–14 hari = 4%, … maksimal 10%.
- Denda dan total dihitung server saat pembayaran; nilai dari klien diabaikan.
- Pembayaran selalu melunasi satu tagihan penuh.

## Test Otomatis

Jalankan: `php artisan test` (lokal) atau otomatis di stage **Test** Jenkins (`docker build --target test`). Saat ini terdapat **33 method test (38 test dengan data provider, 181 assertion)** yang wajib lulus sebelum image dibangun:

| File | Yang diuji |
|---|---|
| `tests/Unit/BillingCalculatorTest.php` | **Aturan bisnis** prorata & denda 2%/minggu maks 10% (termasuk batas minggu ke-1/ke-2 dan batas maksimal) |
| `tests/Feature/ContractRuleTest.php` | **Aturan bisnis** satu kamar satu kontrak aktif, kamar bisa disewa lagi setelah kontrak diakhiri |
| `tests/Feature/InvoiceGenerationTest.php` | **Aturan bisnis** tagihan tidak terbit dua kali, prorata bulan pertama, job masuk antrean & diproses worker |
| `tests/Feature/PaymentAndArrearsTest.php` | **Aturan bisnis** denda dihitung server, tagihan lunas tidak bisa dibayar ulang, daftar tunggakan |
| `tests/Feature/PropertyRoomApiTest.php` | CRUD & validasi properti/kamar |
| `tests/Feature/HealthCheckTest.php` | `/health` 200 + status database, halaman utama |
| `tests/Feature/Web/HalamanWebTest.php` | Antarmuka web lengkap: beranda, form properti/kamar, penolakan kamar kembar & kontrak ganda, sewa & akhiri kontrak, terbitkan tagihan via worker tanpa duplikasi, pembayaran terlambat dengan denda server, halaman tunggakan, dan integritas data seeder |
| `tests/Feature/AzureAppServiceTest.php` | URL asset memakai `https://` di belakang load balancer App Service (`X-Forwarded-Proto`) dan tetap `http://` di VM |

## Deploy ke Azure (Tugas Besar 2)

Aplikasi yang sama di-deploy dua kali pada **Microsoft Azure** (Kelompok 2, region `East Asia`, resource group `rg-k12-kosanhub`): **IaaS** (Azure VM + Docker Compose, image dari Docker Hub) dan **PaaS** (App Service F1 Publish: Code + Azure Database for MySQL Flexible Server). Tantangan K12: backup otomatis (retensi 7 hari) & *point-in-time restore* Flexible Server.

### Hasil Cek Kesiapan Azure for Students

| Item | Hasil |
|---|---|
| Pemilik langganan | Bagus Ardin Prayoga |
| Region yang diizinkan | Korea Central, Central India, Australia East, India South Central, East Asia |
| Region terpilih | `East Asia` |
| Sisa kredit saat mulai | US$84 dari US$100 (dicek 26 Desember 2026; biaya tercatat ~US$0,94) |
| Ukuran VM | `Standard B2ats v2` (2 vCPU, RAM 1 GiB) |

### Alamat

| Jalur | URL |
|---|---|
| IaaS (VM) | `http://52.175.54.78` |
| PaaS (Web App) | `https://web-k12-kosanhub.azurewebsites.net` |

### Dokumentasi Tugas Besar 2 (Azure)

- Panduan & konfigurasi jalur PaaS (App settings, Startup Command, Deployment Center, migrasi, bukti CI/CD): [`docs/azure-app-service.md`](docs/azure-app-service.md) (file khusus App Service di folder `azure/`).
- Dokumentasi Tantangan Azure K12 (backup & *point-in-time restore* Flexible Server, linimasa WIB/UTC, hasil query): [`docs/azure-tantangan-k12.md`](docs/azure-tantangan-k12.md).
- Perbandingan operasional IaaS vs PaaS, hasil uji 7 aturan bisnis di kedua URL, estimasi biaya Azure Pricing Calculator (2 skenario), dan rekomendasi: [`docs/azure-perbandingan-biaya.md`](docs/azure-perbandingan-biaya.md).

## Menjalankan Secara Lokal

### Tanpa Docker (untuk development & test)

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan test
```

### Dengan Docker Compose

```bash
cp .env.example .env
# isi APP_KEY (php artisan key:generate --show), DOCKERHUB_USER, dan password database di .env
docker build -t saiyidinal/kosanhub:latest .
docker compose up -d
docker compose ps
curl http://localhost:8000/health
```

Biasanya image tidak perlu di-build manual: pipeline Jenkins yang membangun dan mem-push image ke Docker Hub, lalu `docker compose pull`.

Perintah berguna:

```bash
docker compose logs -f worker        # lihat worker memproses job tagihan
curl -X POST http://localhost:8000/api/invoice-runs -H "Accept: application/json"
curl http://localhost:8000/api/arrears
```

## Setup Jenkins

1. Jalankan Jenkins sesuai Modul 2 (di host Windows berjalan sebagai Windows service di port `8080` dengan akun user yang memiliki akses Docker Desktop), pastikan agent bisa menjalankan `docker`, `docker compose`, dan `git`.
2. Plugin wajib (Manage Jenkins → Plugins → Installed): **Git**, **GitHub**, **Pipeline**, **Credentials Binding**, dan **Pipeline: Stage View**.
3. **Keamanan Jenkins** (Manage Jenkins → Security — wajib sebelum diekspos Ngrok):
   - *Security Realm*: **Jenkins' own user database**
   - *Authorization*: **Logged-in users can do anything**
   - Nonaktifkan (*uncheck*) **Allow anonymous read access** agar dashboard tidak terbuka tanpa login.
4. **Credentials** (Manage Jenkins → Credentials → System → Global):
   - `dockerhub-credentials`: *Username with password* (username Docker Hub `saiyidinal` + Personal Access Token izin **Repo Read & Write**)
   - `kosanhub-env`: *Secret file* berisi `.env` production (format seperti `.env.example`, disimpan di luar repo)
   - `github-credentials`: *Username with password* (username GitHub + PAT), hanya jika repo private
5. Pastikan `DOCKERHUB_USER` di `Jenkinsfile` sudah sesuai username Docker Hub kelompok (`saiyidinal`, sehingga image yang di-push adalah `saiyidinal/kosanhub:<BUILD_NUMBER>` dan `saiyidinal/kosanhub:latest`).
6. Buat job **Pipeline** (`kosanhub-pipeline`) → *General*: centang *GitHub project* → *Triggers*: centang **GitHub hook trigger for GITScm polling** → *Pipeline script from SCM* → Git → URL repo, branch `*/main`, Script Path `Jenkinsfile`.
7. Jalankan Ngrok dengan domain statis gratis (`ngrok http 8080 --url=https://<domain-statis>`) lalu atur **Jenkins URL** di *Manage Jenkins → System* menjadi `https://<domain-statis>/`. Di GitHub repo → Settings → Webhooks → Payload URL `https://<domain-statis>/github-webhook/`, content type `application/json`, event *Just the push event*.
8. Buat akun Jenkins khusus dosen (Manage Jenkins → Users), cantumkan kredensialnya hanya di laporan PDF (jangan pernah di-commit ke repo).
9. Jika Jenkins berjalan di dalam container, ganti `SMOKE_URL` di `Jenkinsfile` menjadi `http://host.docker.internal:8000`.

### Ringkasan Stage di `Jenkinsfile`

| Stage | Ringkasan Proses |
|---|---|
| **Checkout** | Menarik commit terbaru `main` via `checkout(scm)` dan menyimpan short commit SHA (`GIT_SHORT`). |
| **Test** | Menjalankan 38 test otomatis di dalam container (`docker build --target test`) sebagai *quality gate*; gagal jika ada test merah. |
| **Build Image** | Membangun image runtime multi-stage dengan dua tag (`saiyidinal/kosanhub:<BUILD_NUMBER>` dan `:latest`) serta `APP_VERSION=<BUILD_NUMBER>`. |
| **Push Image** | Login aman via `dockerhub-credentials` (`--password-stdin`) lalu push kedua tag ke Docker Hub. |
| **Deploy** | Menyalin Secret file `kosanhub-env` menjadi `.env`, lalu menjalankan `docker compose pull app worker`, `docker compose up -d --remove-orphans`, dan `docker compose ps`. |
| **Smoke Test** | Memastikan `GET /health` mengembalikan `200`, memicu `POST /api/invoice-runs`, menunggu status job `DONE` dari container `worker`, dan menampilkan log worker. |
| **`post`** | Mencetak ringkasan status `SUKSES`/`GAGAL`, menghapus `.env` dari workspace, dan menjalankan `docker logout`. |

## Uji Gagal–Pulih (Quality Gate)

1. Buat branch, ubah rumus di `BillingCalculator::prorate()` (misalnya hapus `+ 1`), buka PR, lalu merge.
2. Pipeline berhenti merah di stage **Test**; stage Deploy tidak jalan sehingga aplikasi versi lama tetap melayani (`/health` masih menampilkan versi build sebelumnya).
3. Kembalikan rumusnya lewat PR baru; pipeline hijau lagi dan versi baru ter-deploy.

## Alur Kolaborasi

- Branch `main` diproteksi: hanya bisa diubah lewat pull request (Settings → Branches → *Require a pull request before merging*).
- Nama branch: `feat/<fitur>`, `fix/<masalah>`, `test/<area>`, `docs/<bagian>`, `ci/<perubahan>`.
- Setiap PR di-review minimal satu anggota lain sebelum di-merge.
- Jangan pernah commit `.env`, token, atau password. Jika terlanjur, segera rotasi token tersebut.
