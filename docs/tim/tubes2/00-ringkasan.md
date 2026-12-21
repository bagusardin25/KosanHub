# Tubes 2 Azure: Ringkasan & Pembagian Tugas (KosanHub K12)

> **Dari:** Cloud Lead / Tech Lead (`bagusardin25`)
> **Sumber:** *Panduan Tubes 2 – Azure Deploy Aplikasi Startup ke IaaS dan PaaS* (LMS Komputasi Awan, Minggu 13)
> **Deadline:** _isi_. Per 21 Desember 2026 tenggatnya belum diumumkan di LMS. Panduan menargetkan seluruh tugas selesai dalam **satu minggu**.

Semua anggota membaca file ini dulu, lalu arahan peran masing-masing. Berikan file ini **dan** arahan peranmu ke AI agent kamu sebagai konteks.

---

## 1. Apa yang Diminta

KosanHub dari Tubes 1 di-deploy ke Azure dengan dua cara sekaligus. Setelah itu kita mengerjakan tantangan K12 dan membandingkan kedua cara dari sisi operasional dan biaya.

| Jalur | Isi | Alamat |
|---|---|---|
| A – IaaS | VM Ubuntu + NSG. Docker Compose menjalankan image `saiyidinal/kosanhub:latest` dari Docker Hub (hasil pipeline Tubes 1) + container MySQL | `http://<IP_PUBLIK_VM>` |
| B – PaaS | App Service Plan Linux F1 + Web App (Publish: Code, di-deploy GitHub Actions) + Azure Database for MySQL Flexible Server B1MS | `https://web-k12-kosanhub.azurewebsites.net` |
| C – Tantangan K12 | Backup & point-in-time restore Flexible Server: hapus sebagian data tagihan, restore ke server baru, buktikan data kembali, hapus server hasil restore | Azure Portal |
| Tata kelola | Resource group, tag, IAM (Contributor), budget alert $10 | Azure Portal |

Rubrik dan pemegang utamanya:

| Komponen | Bobot | Pemegang utama |
|---|---|---|
| Jalur IaaS (VM + Compose) | 20% | IaaS Engineer |
| Jalur PaaS (App Service + Flexible Server) | 25% | PaaS Engineer |
| Tantangan Azure K12 | 20% | Analis Tantangan & Laporan |
| Tata kelola & keamanan | 10% | Cloud Lead |
| Perbandingan & analisis biaya | 15% | Analis Tantangan & Laporan (angka dari IaaS & PaaS) |
| Laporan & demo | 10% | Analis Tantangan & Laporan (perakit), semua anggota |

---

## 2. Pembagian Tugas

Kalau pembagian berubah, cukup ganti tabel ini dan baris **Untuk** di tiap arahan.

| Nama | GitHub | Peran Tubes 2 | Arahan |
|---|---|---|---|
| Bagus Ardin Prayoga | `bagusardin25` | Cloud Lead (pemilik langganan Azure) | [`01-cloud-lead.md`](01-cloud-lead.md) |
| Zahwa Aisya Nabila | `ZahwaAisyaNabila` | IaaS Engineer | [`02-iaas-engineer.md`](02-iaas-engineer.md) |
| Rr Khaila Widyaloka | `khaila766` | PaaS Engineer | [`03-paas-engineer.md`](03-paas-engineer.md) |
| Saiyidinal Fadhail’Amal | `SaiyidinaFadhailAmal` | Analis Tantangan & Laporan: tantangan K12, perbandingan & biaya, perakit laporan | [`04-tantangan-k12-laporan.md`](04-tantangan-k12-laporan.md) |

---

## 3. Nama Resource (wajib pola `k12-kosanhub`)

| Resource | Nama | Dibuat oleh |
|---|---|---|
| Resource group | `rg-k12-kosanhub` | Cloud Lead |
| Budget | `budget-k12-kosanhub` ($10, alert 50% & 90%) | Cloud Lead |
| Virtual machine | `vm-k12-kosanhub` (Ubuntu Server 24.04 LTS x64) | IaaS Engineer |
| NSG, IP publik, NIC, disk, VNet | Nama bawaan portal yang diturunkan dari nama VM, mis. `vm-k12-kosanhub-nsg`, `vm-k12-kosanhub-ip` | IaaS Engineer |
| App Service Plan | `asp-k12-kosanhub` (Linux, Free F1) | PaaS Engineer |
| Web App | `web-k12-kosanhub` (PHP 8.3) | PaaS Engineer |
| MySQL Flexible Server | `db-k12-kosanhub` (Burstable B1MS), database `kosanhub` | PaaS Engineer |
| Server hasil restore (sementara) | `db-k12-kosanhub-restore` | Analis Tantangan & Laporan, **dihapus** setelah bukti diambil |

Semua resource berada di `rg-k12-kosanhub`, di **satu region** yang ditetapkan Cloud Lead pada Hari 1, dan diberi tag `kelompok=K12` dan `matakuliah=komputasi-awan`.

---

## 4. Alur Kerja Paralel

```mermaid
flowchart LR
    S["Hari 1 · Cloud Lead<br/>region, RG, tag, IAM, budget"] --> A["Hari 1–3 · IaaS<br/>VM, Docker, compose up<br/>uji persistensi & restart"]
    S --> B1["Hari 2–3 · PaaS<br/>Flexible Server + database"]
    B1 --> B2["Hari 3–4 · PaaS<br/>Web App, App settings,<br/>Deployment Center"]
    B2 --> C["Hari 4–5 · Analis<br/>point-in-time restore K12"]
    B2 --> D["Hari 5 · PaaS<br/>bukti CI/CD lewat VERSION"]
    A --> E["Hari 6–7 · Analis<br/>perbandingan, biaya, laporan"]
    C --> E
    D --> E
```

Ketergantungan yang perlu diingat:

- **Semua jalur menunggu Hari 1 Cloud Lead.** Tanpa role Contributor, anggota lain tidak bisa membuat resource apa pun.
- **IaaS dan PaaS tidak saling menunggu.** IaaS memakai MySQL di container VM dan image Docker Hub; PaaS memakai Flexible Server dan kode dari GitHub.
- **Kode khusus App Service sudah ada di `main`** (PR #13, di-merge 21 Desember 2026): startup script, konfigurasi nginx, `trustProxies`, file `VERSION`.
- **Deployment Center hanya bisa dikerjakan Cloud Lead** (Owner), bersama PaaS Engineer.
- **Tantangan K12 butuh Flexible Server yang sudah berisi data tagihan.**
- **Perbandingan & biaya butuh angka dari kedua jalur** (jumlah langkah, waktu push sampai live, kendala).

| Hari | Tanggal | Siapa | Keluaran |
|---|---|---|---|
| 1 | _isi_ | Cloud Lead | Region, RG + tag, Contributor untuk 3 anggota, budget $10 |
| 1–3 | _isi_ | IaaS | VM jalan, `http://<IP>` dan `/health` bisa dibuka, uji persistensi & restart, VM di-deallocate |
| 2–3 | _isi_ | PaaS | Flexible Server + database `kosanhub` |
| 3–4 | _isi_ | PaaS + Cloud Lead | Web App, App settings, Startup Command, Deployment Center, Actions hijau, semua fitur jalan |
| 4–5 | _isi_ | Analis | Bukti point-in-time restore K12, server restore dihapus |
| 5 | _isi_ | PaaS | Bukti CI/CD (`VERSION` 2.0.0 → 2.0.1) + waktu push sampai live |
| 6 | _isi_ | Analis (data dari semua) | Tabel IaaS vs PaaS, estimasi biaya dua skenario, rekomendasi |
| 7 | _isi_ | Analis + semua | Laporan PDF, VM & Flexible Server di-stop tetapi siap dinyalakan saat penilaian |

---

## 5. Aturan Main

### Akses Azure & kredit

- Langganan utama: **Azure for Students milik Bagus** (kredit $100). Anggota lain menjadi **Contributor hanya di `rg-k12-kosanhub`**.
- Contributor tidak bisa membuat role assignment. Karena itu Deployment Center (user-assigned identity) dikerjakan Cloud Lead.
- **Jangan membuat resource di luar tabel nama di atas.** Kalau butuh resource percobaan, kabari Cloud Lead dulu dan hapus setelah selesai.
- **Semua pemakaian memotong kredit milik Bagus.** VM wajib di-**Stop (deallocate)** dari Portal setiap selesai dipakai. Mematikan dari dalam VM (`sudo shutdown`) tidak menghentikan tagihan compute.
- Flexible Server di-**Stop** bila tidak dipakai lebih dari sehari. Server yang di-stop otomatis menyala lagi setelah 30 hari, dan storage-nya tetap ditagih selama berhenti.
- Kalau email budget alert 50% masuk, langsung lapor di grup.

### Rahasia

- Yang termasuk rahasia:
  - password admin Flexible Server;
  - `APP_KEY` (Web App dan VM);
  - `DB_PASSWORD` dan `DB_ROOT_PASSWORD` di `.env` VM;
  - token Docker Hub.
- Rahasia hanya dibagikan lewat **chat pribadi** ke anggota yang membutuhkannya. Jangan taruh di repo, issue/PR, grup, atau laporan.
- Screenshot: jangan klik *Show value* di Environment variables, dan samarkan nilai rahasia yang terlanjur terlihat.
- Kredensial yang terlihat di laporan atau repo **memotong nilai Tata kelola & keamanan sampai 50%**. Kalau bocor, langsung rotasi: reset password Flexible Server atau ganti `APP_KEY`.

### Screenshot

- Setiap screenshot portal harus memperlihatkan nama resource berpola `k12-kosanhub`. Dosen memeriksa kesamaan screenshot antarkelompok.
- Simpan di folder bersama kelompok (Google Drive), **bukan di repo**. Format nama: `<bagian>-<nomor>-<isi>.png`, mis. `iaas-04-compose-ps.png`, `paas-07-actions-hijau.png`.

### Git

- Aturan Git sama dengan Tubes 1 (lihat [`../01-tech-lead-backend.md`](../01-tech-lead-backend.md) bagian 4): `main` hanya berubah lewat PR, minimal 1 approval, merge dengan *Create a merge commit*.
- Commit dari akun GitHub masing-masing, karena kontribusi dinilai dari riwayat ini.
- Setelah workflow GitHub Actions dari Deployment Center masuk, **setiap merge ke `main` men-deploy ulang Web App** dan tetap memicu Jenkins. PR yang hanya berisi dokumen pun ikut men-deploy; itu normal.

| Area | File / folder | Pemilik |
|---|---|---|
| Aplikasi | `app/`, `routes/`, `database/`, `config/`, `bootstrap/app.php`, `resources/views/` | Cloud Lead |
| Jalur PaaS | `azure/`, `docs/azure-app-service.md`, `.github/workflows/`, `VERSION` | PaaS Engineer |
| Jalur IaaS | `docs/azure-vm.md` (baru) | IaaS Engineer |
| Tantangan & perbandingan | `docs/azure-tantangan-k12.md`, `docs/azure-perbandingan-biaya.md` (baru) | Analis Tantangan & Laporan |
| README bagian Azure | `README.md` | Analis Tantangan & Laporan (merangkum dari semua) |

Siapa pun boleh mengubah file milik peran lain, asal mengabari pemiliknya dulu.

---

## 6. Bahan Laporan & Pengirimnya

Laporan PDF: `Kelompok<No>_KosanHub_TugasAzure.pdf` (isi nomor kelompok), dirakit Analis Tantangan & Laporan. Semua bahan dikirim paling lambat **Hari 6 malam**.

| Bagian laporan (sesuai panduan) | Pengirim bahan |
|---|---|
| 1. Identitas, studi kasus, pembagian tugas IaaS/PaaS, link repo, URL VM, URL Web App | Cloud Lead |
| 2. Diagram arsitektur akhir (VM, Web App, database, layanan tambahan, GitHub, Docker Hub) | Cloud Lead |
| 3. Tata kelola: resource + tag, role assignment, budget alert | Cloud Lead |
| 4. Jalur IaaS: Overview VM, NSG, `docker compose ps`, aplikasi lewat IP, uji persistensi & restart | IaaS Engineer |
| 5. Jalur PaaS: App Service Plan, Web App, Environment variables (disamarkan), Deployment Center + Actions hijau, Flexible Server + firewall, aplikasi di azurewebsites.net, `/health` | PaaS Engineer |
| 6. Bukti CI/CD: sebelum & sesudah, waktu push sampai live | PaaS Engineer |
| 7. Bukti tantangan K12 | Analis Tantangan & Laporan |
| 8. Tabel IaaS vs PaaS, estimasi biaya dua skenario, rekomendasi | Analis Tantangan & Laporan |
| 9. Kontribusi, kendala, solusi | Semua anggota |

---

## 7. Penilaian & Pembersihan

- Asprak membuka kedua URL, mencoba fitur dan aturan bisnis, lalu memeriksa resource group. Pada hari penilaian, **VM dan Flexible Server dinyalakan** sekitar 30 menit sebelumnya, lalu kedua URL dan `/health` dicek.
- Setelah nilai diumumkan, resource group **wajib dihapus** (Cloud Lead) supaya kredit tidak terpakai.
