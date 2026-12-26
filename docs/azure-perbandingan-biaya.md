# Perbandingan IaaS vs PaaS & Estimasi Biaya Azure (KosanHub K12)

Dokumen perbandingan operasional, hasil uji aturan bisnis di kedua jalur, estimasi biaya bulanan pada **Azure Pricing Calculator** (2 skenario), serta rekomendasi arsitektur untuk aplikasi **KosanHub** (Kelompok 2, Tugas Besar 2 Komputasi Awan).

- **Penyusun:** Saiyidinal Fadhail’Amal (`SaiyidinaFadhailAmal`) — Analis Tantangan & Laporan
- **Sumber data operasional:** Bagus Ardin Prayoga (Cloud Lead), Zahwa Aisya Nabila (IaaS Engineer), Rr Khaila Widyaloka (PaaS Engineer), dan pengujian langsung pada kedua URL (26 Desember 2026)
- **URL IaaS:** `http://52.175.54.78` (`vm-k12-kosanhub`, Standard B2ats v2, Ubuntu 24.04 LTS + Docker Compose)
- **URL PaaS:** `https://web-k12-kosanhub.azurewebsites.net` (`asp-k12-kosanhub` Linux F1 + `db-k12-kosanhub` MySQL Flexible Server B1ms)
- **Region acuan:** `East Asia`

---

## 1. Hasil Uji 7 Aturan Bisnis pada Kedua Jalur

Seluruh aturan bisnis dari Tugas Besar 1 diuji ulang secara langsung pada URL IaaS dan URL PaaS pada 26 Desember 2026:

| No | Uji & Aturan Bisnis | Harapan | Hasil IaaS (`http://52.175.54.78`) | Hasil PaaS (`https://web-k12-kosanhub.azurewebsites.net`) |
|---|---|---|---|---|
| 1 | `/health` | `status: ok`, `database: connected`, versi tampil | Lulus (`status: ok`, `database: connected`, `version: dev`) | Lulus (`status: ok`, `database: connected`, `version: 2.0.1`) |
| 2 | Tambah properti & kamar | Tersimpan, kamar kembar di properti sama ditolak | Lulus (`Kos Uji K12` + `U1` tersimpan; duplikat `U1` ditolak) | Lulus (`Kos Uji K12` + `U1` tersimpan; duplikat `U1` ditolak) |
| 3 | Kontrak kedua untuk kamar aktif | Ditolak (1 kamar = 1 kontrak aktif) | Lulus (kamar aktif tidak muncul di dropdown `/kontrak/baru`) | Lulus (kamar aktif `A1`, `B1`, `B2` tidak muncul di dropdown `/kontrak/baru`) |
| 4 | Proses Tagihan bulan pertama | Prorata: `harga × hari ditempati (termasuk tanggal masuk) / jumlah hari` | Lulus (Nov 2026 prorata Rp480.000 & Rp400.000; antrean diproses container `worker`: `PENDING` → `DONE`) | Lulus (Nov 2026 prorata Rp480.000 & Rp400.000; langsung `DONE` via `QUEUE_CONNECTION=sync`) |
| 5 | Proses Tagihan periode sama 2× | Tidak terbit dua kali (idempoten) | Lulus (`0` dibuat, `3 penyewa dilewati`) | Lulus (`Proses #4`: `0` dibuat, `3 penyewa dilewati`) |
| 6 | Bayar tagihan terlambat | Denda 2%/minggu (dibulatkan ke atas), maks 10%, dihitung server | Lulus (Citra Des 2026 telat 18 hari → denda `6%` Rp72.000, total Rp1.272.000, status `Lunas`) | Lulus (Citra Des 2026 telat 18 hari → denda `6%` Rp72.000, total Rp1.272.000, status `Lunas`) |
| 7 | Halaman `/tunggakan` | Hanya menampilkan tagihan belum lunas yang lewat jatuh tempo | Lulus (tagihan yang sudah dilunasi otomatis keluar dari daftar tunggakan) | Lulus (menampilkan 4 tagihan belum lunas Rp2.868.000; tagihan Citra Des 2026 yang lunas hilang) |

---

## 2. Tabel Perbandingan IaaS vs PaaS

| Aspek | IaaS (VM + Docker Compose) | PaaS (App Service + Flexible Server) |
|---|---|---|
| **Komponen yang dikelola tim** | OS Ubuntu dan pembaruannya, swap 2 GB, Docker, Compose, container `app`, `worker`, dan `db`, backup manual, serta aturan NSG | Kode aplikasi, App settings (Environment variables), `azure/startup.sh`, dan firewall database |
| **Jumlah langkah deploy (awal / setiap rilis)** | Awal: **9 langkah**. Tiap rilis: **3 langkah manual** (SSH ke VM, `docker compose pull`, `docker compose up -d`) setelah Jenkins selesai | Awal: **6 langkah**. Tiap rilis: **0 langkah manual** (otomatis melalui GitHub Actions setelah merge PR ke `main`) |
| **Waktu dari push sampai live** | Belum dicatat secara spesifik; mencakup menunggu pipeline Jenkins selesai, SSH ke VM, `docker compose pull`, dan restart container | **4 menit 23 detik** (rilis `2.0.0` → `2.0.1` via PR #16, merge `23:20:55 WIB` → live `23:25:18 WIB`) |
| **Cara melihat log** | SSH ke VM lalu menjalankan `docker compose logs` | **Log stream** di Azure Portal dan tab **Actions** di GitHub |
| **Cara scaling** | Mengubah ukuran (*Resize*) VM melalui Portal (VM perlu restart dan mengalami jeda layanan) | Mengubah tier App Service Plan di Portal (F1 tidak mendukung scale-out/Always On; B1/S1 mendukung) |
| **Antrean tagihan** | Container `worker` terpisah (`php artisan queue:work`, status `PENDING` → `DONE`) | `QUEUE_CONNECTION=sync` (job langsung selesai `DONE` di dalam request karena App Service F1 tidak memiliki worker terpisah maupun Always On) |
| **Backup & pemulihan database** | Harus dibuat dan dirawat sendiri (mis. cron `mysqldump` ke penyimpanan eksternal) | Bawaan Flexible Server: backup otomatis retensi 7 hari + *point-in-time restore* (terbukti pulih dalam ±5 menit 43 detik di [`docs/azure-tantangan-k12.md`](azure-tantangan-k12.md)) |
| **HTTPS / TLS** | Belum aktif secara bawaan (`http://52.175.54.78`); perlu pasang reverse proxy & sertifikat sendiri (mis. Nginx/Caddy + Let's Encrypt) | Aktif otomatis (`https://web-k12-kosanhub.azurewebsites.net`) dengan terminasi TLS di load balancer Azure |
| **Kendala yang ditemui** | Konfigurasi SSH private key (`Permission denied (publickey)` → perlu opsi `-i`), memastikan VM aktif & dapat diakses lewat IP publik, dan keterbatasan RAM 1 GiB (butuh swap 2 GB) | Run GitHub Actions pertama gagal saat login Azure karena propagasi role `oidc-msi-b0f8`, HTTP 500 akibat folder `storage/framework` hilang di artifact (diperbaiki di PR #15), dan format `APP_KEY` sempat tidak diawali `base64:` |

---

## 3. Estimasi Biaya Bulanan (Azure Pricing Calculator)

Estimasi disusun menggunakan [Azure Pricing Calculator](https://azure.microsoft.com/pricing/calculator/) pada region **`East Asia`**, mata uang **USD**, durasi **730 jam/bulan**, dengan harga **pay-as-you-go normal** (diakses 26 Desember 2026).

### Skenario 1 — Skala Praktikum (Tier yang Dipakai)

| Jalur | Rincian Komponen | Estimasi (USD/bulan) |
|---|---|---:|
| **IaaS** | Virtual Machine Linux `B2ats v2` (2 vCPU, 1 GiB RAM, 730 jam) | 9,56 |
| | Managed Disk Standard SSD `E4` (32 GiB) | 2,60 |
| | Public IP Address Standard Static | 3,65 |
| | **Subtotal IaaS (Skala Praktikum)** | **15,81** |
| **PaaS** | App Service Linux tier `Free F1` | 0,00 |
| | Azure Database for MySQL Flexible Server `Burstable B1ms` (1 vCore, 2 GiB RAM, 730 jam) | 20,88 |
| | Storage minimum `20 GiB` ($0,15/GiB) | 3,00 |
| | **Subtotal PaaS (Skala Praktikum, storage 20 GiB)** | **23,88** |

### Skenario 2 — Skala Produksi Kecil

| Jalur | Rincian Komponen | Estimasi (USD/bulan) |
|---|---|---:|
| **IaaS** | Virtual Machine Linux `B2s` (2 vCPU, 4 GiB RAM, 730 jam) | 42,63 |
| | Managed Disk Standard SSD `E4` (32 GiB) | 2,60 |
| | Public IP Address Standard Static | 3,65 |
| | **Subtotal IaaS (Produksi Kecil)** | **48,88** |
| **PaaS (Basic B1)** | App Service Linux tier `Basic B1` (1 vCore, 1,75 GiB RAM, 730 jam) | 14,60 |
| | Azure Database for MySQL Flexible Server `Burstable B1ms` (730 jam) + storage `20 GiB` | 23,88 |
| | **Subtotal PaaS Basic B1 (Produksi Kecil, storage 20 GiB)** | **38,48** |
| **PaaS (Standard S1)** | App Service Linux tier `Standard S1` ($69,35) + MySQL `B1ms` + storage `20 GiB` ($23,88) | **93,23** |

### Ringkasan Perbandingan Biaya

| Skenario | IaaS (USD/bulan) | PaaS (USD/bulan) | Selisih |
|---|---:|---:|---|
| Skala praktikum | **15,81** | **23,88** *(25,68 pada 32 GiB)* | IaaS lebih rendah $8,07/bulan |
| Produksi kecil (PaaS B1) | **48,88** | **38,48** *(40,28 pada 32 GiB)* | **PaaS lebih hemat $10,40/bulan** |
| Produksi kecil (PaaS S1) | 48,88 | 93,23 *(95,03 pada 32 GiB)* | IaaS lebih rendah $44,35/bulan |

> **Catatan penting tentang harga kalkulator:**
> 1. Seluruh angka di atas adalah **harga pay-as-you-go normal** dan **belum** memperhitungkan kuota gratis langganan **Azure for Students** (seperti jatah gratis 750 jam/bulan + 32 GB storage untuk MySQL Flexible Server `B1ms` maupun kredit US$100 — sisa kredit kelompok per 26 Desember 2026 adalah **US$84** dengan biaya tercatat sekitar **US$0,94**).
> 2. Pada resource aktual `db-k12-kosanhub` di Portal, kapasitas storage terpasang adalah `32 GiB` ($4,80/bulan, selisih +$1,80/bulan dibandingkan minimum `20 GiB` di kalkulator), sehingga estimasi PaaS versi storage `32 GiB` menjadi **$25,68/bulan** (praktikum), **$40,28/bulan** (produksi kecil B1), dan **$95,03/bulan** (S1).
> 3. Estimasi belum mencakup biaya variabel tambahan seperti transfer data keluar (*egress*), transaksi disk, I/O database tambahan, serta retensi backup di atas kapasitas storage teralokasi.

---

## 4. Rekomendasi Kelompok untuk KosanHub

Kelompok merekomendasikan **jalur PaaS** dengan **App Service Basic B1** dan **Azure Database for MySQL Flexible Server B1ms** untuk menjalankan KosanHub pada skala produksi kecil. Dengan tim pengembang yang kecil dan data transaksi keuangan (tagihan, pembayaran, serta tunggakan) sebagai aset paling kritis, jalur PaaS menghilangkan beban perawatan sistem operasi, konfigurasi reverse proxy/HTTPS, serta skrip backup manual. Pengujian Tantangan K12 juga membuktikan bahwa fitur *automated backup* dan *point-in-time restore* bawaan Flexible Server mampu memulihkan 3 tagihan Desember 2026 yang sempat terhapus hanya dalam **5 menit 43 detik** tanpa menimpa server produksi, sementara pembaruan kode berjalan otomatis lewat GitHub Actions dalam **4 menit 23 detik** tanpa langkah SSH manual. Dari sisi anggaran produksi kecil, PaaS B1 justru **lebih hemat sekitar $10,40 per bulan** ($38,48/bulan pada storage 20 GiB, atau $40,28/bulan pada 32 GiB) dibandingkan VM IaaS `B2s` ($48,88/bulan).

Jalur **IaaS** tetap relevan bila tujuan utamanya adalah menekan biaya serendah mungkin di tahap awal atau eksperimen ($15,81/bulan dibandingkan $23,88/bulan pada skala praktikum), atau ketika skala jumlah penyewa KosanHub berkembang jauh lebih besar sehingga membutuhkan proses `queue:work` asinkron pada container worker terpisah alih-alih mode `QUEUE_CONNECTION=sync`. Namun, pemilihan IaaS menuntut kesiapan tim untuk mengelola sendiri pembaruan keamanan OS, sertifikat TLS, serta strategi backup dan uji pemulihan database secara berkala. Khusus tier **App Service Free F1**, tier ini hanya layak untuk praktikum dan tidak direkomendasikan untuk produksi karena keterbatasan kuota CPU 60 menit per hari serta ketiadaan fitur *Always On*.

---

## 5. Bukti Pendukung (Folder Drive Bersama)

- `pricing/pricing-01-skala-praktikum.png` — Screenshot total estimasi Azure Pricing Calculator skala praktikum (East Asia, USD).
- `pricing/pricing-02-skala-produksi-kecil.png` — Screenshot total estimasi Azure Pricing Calculator produksi kecil (East Asia, USD).
- `uji-iaas/iaas-01..08.png` — Bukti pengujian 7 aturan bisnis pada jalur IaaS (`http://52.175.54.78`).
- `uji-paas/paas-01..08.png` — Bukti pengujian 7 aturan bisnis pada jalur PaaS (`https://web-k12-kosanhub.azurewebsites.net`).
