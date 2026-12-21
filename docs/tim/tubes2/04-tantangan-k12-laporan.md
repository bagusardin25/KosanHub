# Arahan Tugas: Tantangan K12, Perbandingan & Laporan (Tubes 2 Azure, KosanHub)

> **Untuk:** Saiyidinal Fadhail’Amal (Analis Tantangan & Laporan, GitHub: `SaiyidinaFadhailAmal`)
> **Dari:** Cloud Lead (`bagusardin25`)
> **Deadline:** _isi_ (lihat [`00-ringkasan.md`](00-ringkasan.md)). Target: tantangan **Hari 4–5**, perbandingan **Hari 6**, laporan **Hari 7**.

Bagianmu memegang tiga komponen sekaligus:
- **Tantangan Azure K12 20%**;
- **Perbandingan & analisis biaya 15%**;
- **Laporan & demo 10%**.

Kamu juga **perakit laporan PDF**: semua anggota mengirim bahan ke kamu paling lambat Hari 6 malam. Di Tubes 1 laporan dirakit Khaila, jadi minta template dan file sumber laporan Tubes 1 ke dia supaya formatnya sama. Kalau ada yang macet, langsung kabari saya.

---

## 0. Konteks

Baca dulu [`00-ringkasan.md`](00-ringkasan.md), lalu berikan file itu dan file ini ke AI agent kamu.

- **Tantangan K12 (dari panduan):** *Backup & point-in-time restore Flexible Server*. Kebutuhan bisnisnya: data tagihan tidak boleh hilang karena salah hapus.
- Yang wajib dibuktikan:
  1. hapus sebagian data tagihan dengan sengaja;
  2. lakukan point-in-time restore ke **server baru**;
  3. buktikan data kembali;
  4. **hapus server hasil restore**.
- Tantangan ini memakai database jalur PaaS (`db-k12-kosanhub`). Mulai setelah PaaS Engineer mengabari bahwa Web App jalan dan database sudah berisi data (sekitar Hari 4).
- Perilaku Azure yang perlu kamu tahu (dari dokumentasi Microsoft Learn):
  - Point-in-time restore selalu membuat **server baru** di region yang sama.
  - Server baru itu mewarisi konfigurasi, **tag**, dan **firewall** server asal.
  - Pilihan *Custom restore point* memungkinkan restore ke detik tertentu dalam masa retensi backup (7 hari).
  - Cloud Shell memakai klien `mysql` versi MariaDB, jadi koneksi TLS memakai `--ssl=true`, bukan `--ssl-mode=REQUIRED`.
- Kamu butuh username & password admin Flexible Server. Minta ke PaaS Engineer **lewat chat pribadi**, dan jangan pernah ditulis di laporan atau repo.

| Nama | Nilai |
|---|---|
| Server utama | `db-k12-kosanhub.mysql.database.azure.com`, database `kosanhub` |
| Server hasil restore (sementara) | `db-k12-kosanhub-restore` |
| URL PaaS | `https://web-k12-kosanhub.azurewebsites.net` |
| URL IaaS | `http://<IP_PUBLIK_VM>` (dari IaaS Engineer) |
| Laporan | `Kelompok<No>_KosanHub_TugasAzure.pdf` (isi nomor kelompok) |

---

## 1. Initial Setup

- Terima akses Azure dari Cloud Lead dan pastikan `rg-k12-kosanhub` terlihat di Portal.
- **Siapkan Cloud Shell:**
  1. Ikon Cloud Shell di bilah atas Portal → **Bash**.
  2. Saat diminta storage, pilih **No storage account required**, lalu pilih langganan Azure for Students milik Bagus.
- Siapkan sertifikat CA untuk koneksi TLS ke Flexible Server (cukup sekali per sesi Cloud Shell):

```bash
wget --no-check-certificate https://dl.cacerts.digicert.com/DigiCertGlobalRootG2.crt.pem
```

- Uji koneksi ke server utama. Password diketik saat diminta, **tidak** ditulis di perintah:

```bash
mysql -h db-k12-kosanhub.mysql.database.azure.com -u <admin> -p --ssl=true --ssl-ca=DigiCertGlobalRootG2.crt.pem kosanhub
```

  - Kalau muncul `ERROR 2002`, firewall belum mengizinkan layanan Azure. Minta PaaS Engineer mengecek Networking.
  - Kalau koneksi TLS tetap ditolak, cadangannya MySQL Workbench dari laptop dengan rule firewall IP laptop **sementara**. Panduan mengizinkan cara ini; hapus rule-nya setelah selesai.

---

## 2. Tugas Kamu & Detailnya

### P0: Tantangan K12, point-in-time restore (Hari 4–5)

Kerjakan dalam satu sesi (sekitar 1–1,5 jam). **Catat setiap jam dalam WIB dan UTC (WIB − 7 jam)**, karena form restore memakai jam tertentu.

1. **Bukti backup aktif.** `db-k12-kosanhub` → **Backup and restore**: retensi 7 hari dan daftar backup yang sudah selesai. Screenshot.
2. **Siapkan data uji.**
   - Di Web App, buka `/tagihan` → **Proses Tagihan** untuk periode bulan berjalan (mis. `2026-12`). Tagihan bulan itu terbit untuk semua kontrak aktif.
   - Di Cloud Shell (koneksi ke server utama), catat kondisi awal:

     ```sql
     SELECT periode, status, COUNT(*) AS jumlah
     FROM invoices
     GROUP BY periode, status
     ORDER BY periode;
     ```

   - Screenshot hasil query dan halaman `/tagihan`.
3. **Tunggu sekitar 10 menit**, lalu catat jam **T0**. T0 adalah titik restore: data masih lengkap.
4. **Tunggu 2 menit lagi, lalu hapus sebagian data tagihan dengan sengaja.**
   - Yang dihapus hanya tagihan **belum lunas** di periode uji, supaya data pembayaran tidak ikut terhapus.

     ```sql
     DELETE FROM invoices WHERE periode = '2026-12' AND status = 'BELUM_LUNAS';
     ```

   - Catat jam **T1** dan jumlah baris yang terhapus.
   - Jalankan lagi query langkah 2, lalu buka `/tagihan` di Web App. Tagihan periode itu hilang. Screenshot keduanya.
5. **Tunggu sekitar 15 menit** supaya backup log sudah mencakup T0. Kalau portal menolak jam T0, tunggu beberapa menit lagi.
6. **Restore ke server baru.**
   1. `db-k12-kosanhub` → **Overview** → **Restore**.
   2. Pilih **Custom restore point** dan isi tanggal & jam **T0**. Perhatikan zona waktu yang tertulis di form; kalau UTC, pakai jam T0 versi UTC.
   3. *Restore to new server*: `db-k12-kosanhub-restore`.
   4. **Review + create** → Create. Screenshot form sebelum Create.
   5. Catat jam mulai dan jam server berstatus *Available*. Durasi restore ini bahan laporan.
7. **Buktikan data kembali.**
   - Di Cloud Shell, sambung ke server hasil restore. Admin dan password-nya sama dengan server asal, dan firewall-nya ikut diwarisi:

     ```bash
     mysql -h db-k12-kosanhub-restore.mysql.database.azure.com -u <admin> -p --ssl=true --ssl-ca=DigiCertGlobalRootG2.crt.pem kosanhub
     ```

   - Jalankan query langkah 2. Tagihan periode uji **ada lagi**, dengan jumlah yang sama seperti kondisi awal.
   - Screenshot hasil query server restore berdampingan dengan hasil query server utama (yang masih kehilangan data). Ini bukti inti tantangan.
8. **(Disarankan) Pulihkan data demo di server utama.**
   - Di Web App, jalankan lagi **Proses Tagihan** untuk periode yang sama.
   - Karena aturan "tagihan tidak terbit dua kali", hanya tagihan yang terhapus yang dibuat ulang.
   - Nilainya sama persis dengan sebelum dihapus, karena tanggal terbit dan jumlah dihitung dari periode dan kontrak, bukan dari hari dijalankannya.
9. **Hapus server hasil restore.**
   - `db-k12-kosanhub-restore` → **Delete** → konfirmasi.
   - Screenshot daftar resource di `rg-k12-kosanhub` yang sudah tidak memuatnya.
   - Server ini memakai kuota B1MS yang sama dengan server utama, jadi **hapus di hari yang sama**.
10. **PR dokumentasi** dari akunmu:
    - branch `docs/tantangan-k12-pitr`, file baru `docs/azure-tantangan-k12.md`;
    - isinya langkah di atas, jam T0/T1, durasi restore, dan hasil query, **tanpa** nama admin dan password.

### P1: Uji fitur di kedua URL (Hari 4–5)

11. Uji aturan bisnis Tubes 1 di **kedua** URL, lalu screenshot masing-masing:

    | Uji | Harapan | IaaS | PaaS |
    |---|---|---|---|
    | `/health` | `status: ok`, `database: connected`, versi tampil | ☐ | ☐ |
    | Tambah properti & kamar | tersimpan, kamar kembar ditolak | ☐ | ☐ |
    | Kontrak kedua untuk kamar yang masih aktif | ditolak (1 kamar = 1 kontrak aktif) | ☐ | ☐ |
    | Proses Tagihan bulan pertama | prorata: harga × hari ditempati (termasuk tanggal masuk) / jumlah hari | ☐ | ☐ |
    | Proses Tagihan periode yang sama 2× | tidak terbit dua kali | ☐ | ☐ |
    | Bayar tagihan terlambat | denda 2%/minggu (dibulatkan ke atas), maks 10%, dihitung server | ☐ | ☐ |
    | Halaman `/tunggakan` | hanya tagihan belum lunas yang lewat jatuh tempo | ☐ | ☐ |

    Di IaaS, Proses Tagihan berstatus `PENDING` lalu `DONE` (diproses container `worker`). Di PaaS langsung `DONE` karena `QUEUE_CONNECTION=sync`. Perbedaan ini masuk tabel perbandingan.

### P1: Perbandingan & biaya (Hari 6)

12. **Tabel IaaS vs PaaS**, isi dari data IaaS Engineer dan PaaS Engineer, lalu tulis di `docs/azure-perbandingan-biaya.md` (PR dari akunmu):

    | Aspek | IaaS (VM + Compose) | PaaS (App Service + Flexible Server) |
    |---|---|---|
    | Komponen yang dikelola tim | _isi_ | _isi_ |
    | Jumlah langkah deploy (awal / setiap rilis) | _isi_ | _isi_ |
    | Waktu dari push sampai live | _isi_ (Jenkins + pull di VM) | _isi_ (GitHub Actions) |
    | Cara melihat log | _isi_ | _isi_ |
    | Cara scaling | _isi_ | _isi_ |
    | Antrean tagihan | container `worker` | `sync` (tanpa worker) |
    | Kendala yang ditemui | _isi_ | _isi_ |

13. **Estimasi biaya bulanan** di [Azure Pricing Calculator](https://azure.microsoft.com/pricing/calculator/), region sama dengan resource group, dua skenario:

    | Skenario | IaaS | PaaS |
    |---|---|---|
    | Praktikum (tier yang dipakai) | VM ukuran yang dipakai (mis. B2ats v2) + OS disk Standard SSD + IP publik | App Service F1 + Flexible Server B1MS + storage minimum |
    | Produksi kecil | VM B2s + disk + IP publik | App Service B1 atau S1 + Flexible Server B1MS |

    - Simpan estimasi (*Export* ke Excel atau *Share* link) dan screenshot totalnya.
    - Catat di laporan bahwa harga kalkulator adalah harga normal. Kuota gratis Azure for Students (mis. 750 jam/bulan B1MS) tidak terhitung di sana.
14. **Rekomendasi kelompok (1–2 paragraf)** untuk KosanHub, berdasarkan tabel dan biaya. Pertimbangkan:
    - beban kerja tim kecil;
    - kebutuhan worker antrean;
    - backup data tagihan (yang dibuktikan di tantangan K12);
    - biaya saat skala produksi kecil.

    Tulis setelah angkanya lengkap, bukan sebelumnya.

### P2: Laporan & demo (Hari 7)

15. **Rakit laporan PDF** dengan template Laporan Praktikum yang sama dengan modul, urut sesuai panduan:
    1. Identitas, studi kasus, pembagian tugas, link repo, URL VM, URL Web App
    2. Diagram arsitektur akhir
    3. Tata kelola: resource + tag, role assignment, budget
    4. Jalur IaaS
    5. Jalur PaaS
    6. Bukti CI/CD (sebelum/sesudah, waktu push sampai live)
    7. Bukti tantangan K12 (langkah 1–9 di atas)
    8. Tabel perbandingan, biaya dua skenario, rekomendasi
    9. Kontribusi anggota, kendala, solusi
16. **Cek keamanan setiap screenshot sebelum masuk PDF:**
    - tidak ada password, `APP_KEY`, connection string, atau isi `.env`;
    - nama resource berpola `k12-kosanhub` terlihat.
17. **Lengkapi README bagian Azure** lewat PR `docs: lengkapi bagian azure di readme`:
    - tabel "Hasil Cek Kesiapan Azure for Students" (dari Cloud Lead);
    - URL IaaS;
    - tautan ke dokumen tantangan & perbandingan.
18. **Gladi demo** bersama semua anggota: buka kedua URL, `/health`, satu alur tagihan, lalu tunjukkan resource group di Portal.

### Definisi selesai (bagian kamu)

- [ ] Bukti backup aktif (retensi 7 hari)
- [ ] Data tagihan dihapus dengan sengaja (T1 tercatat), restore ke `db-k12-kosanhub-restore` pada T0
- [ ] Data terbukti kembali di server restore (screenshot query berdampingan)
- [ ] Server restore dihapus di hari yang sama
- [ ] Data demo di server utama dipulihkan
- [ ] Uji fitur & aturan bisnis di kedua URL
- [ ] Tabel perbandingan, estimasi biaya dua skenario, rekomendasi
- [ ] PR `docs/azure-tantangan-k12.md`, `docs/azure-perbandingan-biaya.md`, dan README bagian Azure
- [ ] Laporan PDF lengkap, bebas kredensial, dikumpulkan via LMS

---

## 3. Instruksi untuk AI Agent Kamu

```text
Kamu membantu saya sebagai Analis Tantangan & Laporan di proyek KosanHub
(Tugas Besar 2 Komputasi Awan: deploy ke Azure, studi kasus K12).
Tugas saya: tantangan K12 (point-in-time restore Azure Database for MySQL Flexible Server),
uji fitur di kedua URL, tabel perbandingan IaaS vs PaaS, estimasi biaya, dan perakitan laporan.

Baca dulu: docs/tim/tubes2/00-ringkasan.md, docs/tim/tubes2/04-tantangan-k12-laporan.md,
docs/azure-app-service.md, dan README.md.
Repo: https://github.com/bagusardin25/KosanHub (publik), branch utama main.

Aturan kerja:
1. Ikuti "2. Tugas Kamu & Detailnya" berurutan. Pandu saya langkah demi langkah di Azure Portal
   dan Cloud Shell.
2. Sebelum menjalankan DELETE, tunjukkan dulu perintahnya dan pastikan WHERE-nya hanya mengenai
   tagihan BELUM_LUNAS di periode uji, di server db-k12-kosanhub.
3. Server hasil restore wajib bernama db-k12-kosanhub-restore dan dihapus di hari yang sama.
4. Jangan meminta, menampilkan, atau menulis password admin database, APP_KEY, atau connection string.
   Password diketik sendiri oleh saya di prompt mysql.
5. Setiap jam dicatat dalam WIB dan UTC.
6. Perubahan repo lewat branch docs/... + pull request, commit "<tipe>: <ringkasan>" bahasa Indonesia.
   Jangan push ke main.
```
