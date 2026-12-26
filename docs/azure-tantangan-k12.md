# Tantangan Azure K12: Backup & Point-in-Time Restore (PITR)

Dokumentasi pelaksanaan Tantangan Azure **K12** untuk aplikasi **KosanHub** (Kelompok 2, Tugas Besar 2 Komputasi Awan).

- **Pelaksana:** Saiyidinal Fadhail’Amal (`SaiyidinaFadhailAmal`) — Analis Tantangan & Laporan
- **Tanggal pelaksanaan:** 26 Desember 2026
- **Kebutuhan bisnis K12:** Data tagihan bulanan penghuni kos tidak boleh hilang akibat kesalahan penghapusan (*accidental delete*), dan harus dapat dipulihkan ke titik waktu tertentu (*point-in-time*) tanpa menimpa server produksi secara langsung.
- **Kewajiban pembuktian:**
  1. Memastikan fitur backup otomatis aktif dengan retensi 7 hari.
  2. Menghapus sebagian data tagihan dengan sengaja pada server utama (`db-k12-kosanhub`).
  3. Melakukan *point-in-time restore* (PITR) ke **server baru** (`db-k12-kosanhub-restore`) pada titik waktu **T0** sebelum penghapusan.
  4. Membuktikan data tagihan yang terhapus kembali utuh di server hasil restore.
  5. Memulihkan data demo di server utama dan **menghapus server hasil restore di hari yang sama**.

> **Catatan keamanan:** Dokumen ini tidak mencantumkan nama pengguna admin, kata sandi database, `APP_KEY`, maupun *connection string*. Seluruh koneksi ke MySQL dilakukan melalui Azure Cloud Shell dengan TLS aktif (`--ssl=true`) dan sandi diketik langsung pada prompt interaktif (`-p`).

---

## 1. Informasi Lingkungan & Resource

| Parameter | Nilai |
|---|---|
| Resource group | `rg-k12-kosanhub` |
| Region | `East Asia` |
| Tag resource | `kelompok=K12`, `matakuliah=komputasi-awan` |
| Server utama (sumber) | `db-k12-kosanhub.mysql.database.azure.com` |
| Database | `kosanhub` |
| Engine & tier | Azure Database for MySQL Flexible Server `8.4` (`Burstable, B1ms`, 1 vCore, 2 GiB RAM, 32 GiB storage) |
| Kebijakan backup | Automated backup, retensi **7 hari** |
| Server hasil restore (sementara) | `db-k12-kosanhub-restore.mysql.database.azure.com` (dihapus di hari yang sama) |
| Web App PaaS | `https://web-k12-kosanhub.azurewebsites.net` (versi `2.0.1`) |

---

## 2. Ringkasan Linimasa (WIB & UTC)

Konversi zona waktu: `UTC = WIB - 7 jam`. Form *Custom restore point* di Azure Portal menggunakan zona waktu **UTC**.

| Tahap | Waktu (WIB) | Waktu (UTC) | Keterangan |
|---|---|---|---|
| Cek backup aktif | 2026-12-26 13:54 | 2026-12-26 06:54 | Retensi 7 hari aktif; *Earliest restore point* `2026-12-21 14:56:39 UTC`; *Automated backup #1* `Completed` (`2026-12-21 15:07:12 UTC` s.d. `2026-12-28 15:07:12 UTC`) |
| Siapkan data uji (`2026-12`) | 2026-12-26 14:08 | 2026-12-26 07:08 | Terbitkan 3 tagihan `Desember 2026` (`BELUM_LUNAS`) melalui `/tagihan` di Web App PaaS |
| **Catat T0 (data utuh)** | **2026-12-26 15:52:10** | **2026-12-26 08:52:10** | Titik restore target; total 7 tagihan (termasuk 3 tagihan `2026-12 BELUM_LUNAS`) |
| Cek ketersediaan T0 di form PITR | 2026-12-26 16:40 | 2026-12-26 09:40 | T0 valid dalam rentang backup Azure (`2026-12-21 14:56:39 UTC` – `2026-12-26 09:39:05 UTC`) |
| **Catat T1 (hapus disengaja)** | **2026-12-26 16:47:21** | **2026-12-26 09:47:21** | `DELETE` 3 baris tagihan `2026-12` berstatus `BELUM_LUNAS`; sisa 4 tagihan di server utama |
| **Mulai PITR ke server baru** | **2026-12-26 16:57:02** | **2026-12-26 09:57:02** | Deploy `db-k12-kosanhub-restore` dengan *Custom restore point* `2026-12-26 08:52:10 UTC` (`Created on: 09:57:21 UTC`) |
| **PITR selesai (`Ready`)** | **2026-12-26 17:02:45** | **2026-12-26 10:02:45** | Status *Your deployment is complete* dan server berstatus `Ready` (**durasi ±5 menit 43 detik**) |
| Verifikasi query server restore | 2026-12-26 17:06:58 | 2026-12-26 10:06:58 | Query pada `db-k12-kosanhub-restore` menampilkan kembali `2026-12 \| BELUM_LUNAS \| 3` (total 7 tagihan) |
| **Hapus `db-k12-kosanhub-restore`** | **2026-12-26 18:26 – 18:28** | **2026-12-26 11:26 – 11:28** | Server restore dihapus di hari yang sama; `rg-k12-kosanhub` kembali memuat 10 resource |
| Pulihkan data demo server utama | 2026-12-26 18:29:30 | 2026-12-26 11:29:30 | Terbitkan ulang `Desember 2026` di Web App (`Proses #3`: 3 tagihan terbit; `Proses #4` pukul `18:29:50 WIB`: 0 dibuat, 3 dilewati) |

---

## 3. Langkah Pelaksanaan & Bukti Query

### Langkah 1 — Verifikasi Backup Otomatis Aktif

Pada Azure Portal → `db-k12-kosanhub` → **Settings → Backup and restore**, diverifikasi bahwa:
- **Backup retention period:** 7 hari (bawaan Flexible Server).
- **Earliest restore point:** `2026-12-21 14:56:39.146 UTC`.
- Daftar backup menampilkan **Automated backup #1** berstatus **Completed** (`2026-12-21 15:07:12 UTC`, disimpan sampai `2026-12-28 15:07:12 UTC`).

### Langkah 2 — Persiapan Koneksi TLS di Azure Cloud Shell

Klien `mysql` bawaan Azure Cloud Shell menggunakan MariaDB client, sehingga koneksi terenkripsi memakai `--ssl=true` beserta berkas sertifikat CA DigiCert Global Root G2:

```bash
curl -fsSL https://cacerts.digicert.com/DigiCertGlobalRootG2.crt.pem -o DigiCertGlobalRootG2.crt.pem
mysql -h db-k12-kosanhub.mysql.database.azure.com -u <admin> -p \
  --ssl=true --ssl-ca=DigiCertGlobalRootG2.crt.pem kosanhub
```

> **Catatan teknis:** Perintah `wget --no-check-certificate https://dl.cacerts.digicert.com/DigiCertGlobalRootG2.crt.pem` gagal mengunduh (`0 files, Errors: 1`) karena alamat lama melakukan pengalihan; pengunduhan berhasil bersih menggunakan `curl -fsSL https://cacerts.digicert.com/DigiCertGlobalRootG2.crt.pem` (`1,3 KB`).

### Langkah 3 — Siapkan Data Uji & Catat Kondisi Awal (T0)

1. Melalui Web App `https://web-k12-kosanhub.azurewebsites.net/tagihan`, dijalankan **Terbitkan** untuk periode `Desember 2026` (`2026-12`), menghasilkan 3 tagihan baru (`Citra Lestari Rp1.200.000`, `Andi Pratama Rp900.000`, dan `Budi Santoso Rp900.000`) selain 4 tagihan contoh periode Oktober–November 2026.
2. Pada sesi Cloud Shell yang tersambung ke `db-k12-kosanhub`, dicatat jam **T0** dan kondisi awal tabel `invoices`:

```sql
SELECT UTC_TIMESTAMP() AS waktu_utc;
```

```text
+---------------------+
| waktu_utc           |
+---------------------+
| 2026-12-26 08:52:10 |
+---------------------+
1 row in set (0.033 sec)
```

```sql
SELECT periode, status, COUNT(*) AS jumlah
FROM invoices
GROUP BY periode, status
ORDER BY periode;
```

```text
+---------+-------------+--------+
| periode | status      | jumlah |
+---------+-------------+--------+
| 2026-10 | LUNAS       |      1 |
| 2026-11 | BELUM_LUNAS |      2 |
| 2026-11 | LUNAS       |      1 |
| 2026-12 | BELUM_LUNAS |      3 |
+---------+-------------+--------+
4 rows in set (0.033 sec)
```

Titik **T0** ditetapkan pada **`2026-12-26 08:52:10 UTC`** (`2026-12-26 15:52:10 WIB`). Sebelum menghapus data, dilakukan pemeriksaan awal di menu **Overview → Restore → Custom restore point** untuk memastikan T0 sudah masuk dalam rentang log backup yang diterima Azure Portal (`12/21/2026 2:56:39 PM` s.d. `12/26/2026 9:39:05 AM UTC`).

### Langkah 4 — Simulasi Insiden Salah Hapus Data (T1)

Hanya tagihan berstatus `BELUM_LUNAS` pada periode uji `2026-12` yang dihapus agar data pembayaran (`LUNAS`) tidak ikut terdampak:

```sql
DELETE FROM invoices WHERE periode = '2026-12' AND status = 'BELUM_LUNAS';
SELECT UTC_TIMESTAMP() AS waktu_t1_utc;
SELECT periode, status, COUNT(*) AS jumlah
FROM invoices
GROUP BY periode, status
ORDER BY periode;
```

Output aktual pada `db-k12-kosanhub`:

```text
Query OK, 3 rows affected (0.041 sec)

+---------------------+
| waktu_t1_utc        |
+---------------------+
| 2026-12-26 09:47:21 |
+---------------------+
1 row in set (0.032 sec)

+---------+-------------+--------+
| periode | status      | jumlah |
+---------+-------------+--------+
| 2026-10 | LUNAS       |      1 |
| 2026-11 | BELUM_LUNAS |      2 |
| 2026-11 | LUNAS       |      1 |
+---------+-------------+--------+
3 rows in set (0.033 sec)
```

- **T1:** `2026-12-26 09:47:21 UTC` (`2026-12-26 16:47:21 WIB`).
- **Dampak:** 3 tagihan `2026-12` hilang dari basis data. Halaman `/tagihan` di Web App PaaS hanya menampilkan `Semua 4` (Oktober & November 2026).

### Langkah 5 — Point-in-Time Restore ke Server Baru (`db-k12-kosanhub-restore`)

Pada Azure Portal → `db-k12-kosanhub` → **Overview → Restore**:
1. **Point-in-time-restore (PITR):** pilih **Custom restore point**.
2. **Custom restore point (UTC):** `26/12/2026` pukul `08:52:10` (menggunakan T0 versi UTC).
3. **Server name:** `db-k12-kosanhub-restore` (resource group `rg-k12-kosanhub`, region `East Asia`, tier `Burstable B1ms`, MySQL `8.4`).
4. Klik **Review + create → Create**.

Hasil eksekusi restore:
- **Jam mulai:** `2026-12-26 16:57:02 WIB` (`09:57:02 UTC`; properti `Created on: 2026-12-26 09:57:21 UTC`).
- **Jam selesai (`Ready`):** `2026-12-26 17:02:45 WIB` (`10:02:45 UTC`).
- **Durasi total restore:** **±5 menit 43 detik**.
- **Pewarisan konfigurasi:** Server baru otomatis mewarisi konfigurasi compute/storage (`B1ms`, 32 GiB), firewall (*Allow Azure services*), kredensial admin, serta tag `kelompok=K12` dan `matakuliah=komputasi-awan`.

### Langkah 6 — Verifikasi Data Kembali & Perbandingan Berdampingan

Koneksi dibuka dari Cloud Shell ke server hasil restore:

```bash
mysql -h db-k12-kosanhub-restore.mysql.database.azure.com -u <admin> -p \
  --ssl=true --ssl-ca=DigiCertGlobalRootG2.crt.pem kosanhub
```

Output query verifikasi pada `db-k12-kosanhub-restore`:

```sql
SELECT @@hostname AS server_aktif, UTC_TIMESTAMP() AS waktu_utc;
SELECT periode, status, COUNT(*) AS jumlah
FROM invoices
GROUP BY periode, status
ORDER BY periode;
```

```text
+--------------+---------------------+
| server_aktif | waktu_utc           |
+--------------+---------------------+
| e32f6d687b6f | 2026-12-26 10:06:58 |
+--------------+---------------------+
1 row in set (0.033 sec)

+---------+-------------+--------+
| periode | status      | jumlah |
+---------+-------------+--------+
| 2026-10 | LUNAS       |      1 |
| 2026-11 | BELUM_LUNAS |      2 |
| 2026-11 | LUNAS       |      1 |
| 2026-12 | BELUM_LUNAS |      3 |
+---------+-------------+--------+
4 rows in set (0.033 sec)
```

Perbandingan kondisi kedua server pada waktu yang sama:

| Periode & Status | Server Utama `db-k12-kosanhub` (pasca-T1) | Server Restore `db-k12-kosanhub-restore` (titik T0) |
|---|---:|---:|
| `2026-10` — `LUNAS` | 1 | 1 |
| `2026-11` — `BELUM_LUNAS` | 2 | 2 |
| `2026-11` — `LUNAS` | 1 | 1 |
| **`2026-12` — `BELUM_LUNAS`** | **0 (terhapus)** | **3 (pulih utuh)** |
| **Total baris `invoices`** | **4** | **7** |

### Langkah 7 — Penghapusan Server Hasil Restore di Hari yang Sama

Setelah seluruh bukti tangkapan layar dan video demo selesai diverifikasi, server sementara `db-k12-kosanhub-restore` langsung dihapus agar tidak memakai kuota `B1ms` ganda:
- Masuk ke `db-k12-kosanhub-restore` → **Overview → Delete** → ketik `db-k12-kosanhub-restore` → konfirmasi **Delete** pada `2026-12-26 18:26 WIB` (`11:26 UTC`).
- Pada `2026-12-26 18:28 WIB` (`11:28 UTC`), halaman **Overview** `rg-k12-kosanhub` setelah *Refresh* menunjukkan jumlah resource turun dari 11 menjadi **10 resource**, dan hanya menyisakan `db-k12-kosanhub` sebagai satu-satunya MySQL Flexible Server.

### Langkah 8 — Pemulihan Data Demo pada Server Utama

Untuk mengembalikan kondisi data demo pada aplikasi PaaS (`db-k12-kosanhub`):
- Melalui `https://web-k12-kosanhub.azurewebsites.net/tagihan`, dijalankan **Terbitkan** periode `Desember 2026` pada `2026-12-26 18:29:30 WIB` (`11:29:30 UTC`).
- Karena jalur PaaS menggunakan `QUEUE_CONNECTION=sync`, proses (`Proses #3`) langsung berstatus **Selesai** dengan pesan *"Selesai! 3 tagihan baru diterbitkan."* dengan nominal identik sebelum penghapusan.
- Pengujian klik **Terbitkan** kedua kali pada `18:29:50 WIB` (`11:29:50 UTC`, `Proses #4`) membuktikan sifat idempoten: *"Selesai, tidak ada tagihan baru. 3 penyewa dilewati karena tagihan Desember 2026 mereka sudah ada, jadi tidak ada tagihan ganda."*

---

## 4. Kendala Teknis & Solusi

| Kendala | Penyebab | Solusi |
|---|---|---|
| `wget https://dl.cacerts.digicert.com/...` menghasilkan `0 files, Errors: 1` | URL sertifikat DigiCert lama melakukan pengalihan yang gagal ditangani `wget` di Cloud Shell | Mengunduh langsung dari `https://cacerts.digicert.com/DigiCertGlobalRootG2.crt.pem` memakai `curl -fsSL` |
| Form PITR menolak input jam `15:52:10` | Field *Custom restore point* memakai zona waktu **UTC**, sedangkan `15:52:10` adalah waktu **WIB** | Mengonversi T0 ke UTC (`WIB - 7` = `08:52:10`), validasi form langsung lolos |
| Halaman Deployment Overview sempat menampilkan `ReactView frame failed to load` | Gangguan sementara rendering antarmuka Portal Azure saat proses provisioning berlangsung | Melakukan *Refresh* halaman hingga tampil status *Your deployment is complete* dan memeriksa resource di `rg-k12-kosanhub` |
| `ERROR 2026 (HY000): TLS/SSL error: No such file or directory` saat membuka sesi Cloud Shell baru | Sesi Cloud Shell tanpa storage account bersifat *ephemeral*, sehingga berkas `.pem` hilang ketika sesi baru dibuat | Mengunduh ulang `DigiCertGlobalRootG2.crt.pem` sebelum menjalankan perintah `mysql` di sesi baru |

---

## 5. Daftar Bukti Pendukung (Folder Drive Bersama)

Sesuai aturan proyek, seluruh berkas gambar dan rekaman disimpan di folder bersama kelompok (tidak di-commit ke repositori):

| Nama Berkas | Isi Bukti |
|---|---|
| `k12-01-backup-aktif.png` | Menu *Backup and restore* `db-k12-kosanhub` (retensi 7 hari & Automated backup #1 Completed) |
| `k12-02-tagihan-awal.png` | Halaman `/tagihan` Web App PaaS kondisi awal (7 tagihan, termasuk 3 tagihan Desember 2026) |
| `k12-03-query-awal.png` | Query Cloud Shell mencatat T0 (`08:52:10 UTC`) dan 4 kelompok baris `invoices` |
| `k12-04-query-setelah-hapus.png` | Query `DELETE` (3 rows affected), pencatatan T1 (`09:47:21 UTC`), dan sisa 3 kelompok baris |
| `k12-05-tagihan-hilang.png` | Halaman `/tagihan` Web App setelah T1 (`Semua 4`, Desember 2026 hilang) |
| `k12-06-form-restore.png` | Form *Restore server* dengan *Custom restore point* `26/12/2026 08:52:10 UTC` ke `db-k12-kosanhub-restore` |
| `k12-07-deployment-restore-selesai.png` | Deployment Overview *Your deployment is complete* (`Start time: 26/12/2026, 16:57:02`) |
| `k12-08-overview-server-restore.png` | Overview `db-k12-kosanhub-restore` berstatus `Ready`, region `East Asia`, tag terwarisi |
| `k12-09-query-server-restore.png` | Query Cloud Shell pada `db-k12-kosanhub-restore` menunjukkan `2026-12 \| BELUM_LUNAS \| 3` kembali |
| `k12-10-perbandingan-berdampingan.png` | Perbandingan berdampingan query server utama (3 kelompok) vs server restore (4 kelompok) |
| `k12-11-server-restore-dihapus.png` | Daftar resource `rg-k12-kosanhub` (`Showing 10 of 10`) tanpa `db-k12-kosanhub-restore` |
| `k12-12-tagihan-utama-pulih.png` | Halaman `/tagihan` server utama setelah 3 tagihan Desember 2026 diterbitkan ulang |
| `k12-demo-pitr-tanpa-audio.mp4` | Video bukti langsung kedua server di `rg-k12-kosanhub`, `/tagihan`, dan query pada server restore |
