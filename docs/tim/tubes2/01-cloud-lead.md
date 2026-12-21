# Rencana Kerja Saya: Cloud Lead (Tubes 2 Azure, KosanHub)

> **Pemegang peran:** saya, Cloud Lead / Tech Lead (GitHub `bagusardin25`), pemilik langganan Azure for Students
> **Deadline:** _isi_ (lihat [`00-ringkasan.md`](00-ringkasan.md))
> **Prinsip saya:** tiga anggota lain tidak bisa membuat resource apa pun sebelum Hari 1 saya beres. Jadi P0 saya selesaikan **di hari pertama**, sebelum hal lain.

---

## 0. Konteks

File ini juga saya berikan ke AI agent saya sebagai konteks, bersama `00-ringkasan.md`.

- Tubes 1 (pipeline Jenkins) sudah selesai: PR #1–#12 di-merge, image `saiyidinal/kosanhub` ada di Docker Hub.
- Kondisi per 21 Desember 2026:
  - **PR #13** (`feat/azure-app-service`) sudah di-merge ke `main`. Isinya persiapan kode jalur PaaS:
    - `trustProxies` di `bootstrap/app.php`;
    - versi dibaca dari file `VERSION`;
    - folder `azure/` (`startup.sh`, `nginx.conf`, `appsettings.example.json`);
    - panduan `docs/azure-app-service.md`.
  - **Belum ada resource apa pun di Azure.**
  - Tabel "Hasil Cek Kesiapan Azure for Students" di README masih `_isi_`.
- Bagian tanggung jawab saya di rubrik: **Tata kelola & keamanan 10%**, ditambah langkah Owner yang memblokir jalur PaaS (Deployment Center).

---

## 1. Initial Setup

- Login [Azure Portal](https://portal.azure.com) dengan akun yang memiliki langganan Azure for Students.
- Pastikan saya tetap admin repo GitHub (untuk mengubah branch protection sementara).
- Repo lokal mutakhir:

```bash
git checkout main
git pull origin main
php artisan test
```

---

## 2. Tugas Saya & Detailnya

### P0: Hari 1 (memblokir semua anggota)

1. **Cek kesiapan langganan.**
   - Subscriptions → langganan *Azure for Students* berstatus **Active**.
   - Catat sisa kredit (Cost Management + Billing).
   - Isi tabel "Hasil Cek Kesiapan Azure for Students" di README lewat Analis Tantangan & Laporan.
2. **Tentukan region.**
   - Policy → Assignments → buka assignment yang membatasi lokasi (*Allowed locations* / *Allowed resource deployment regions*) → tab **Parameters**. Catat daftar region yang diizinkan.
   - Pilih **Indonesia Central** kalau ada di daftar. Kalau tidak, pilih region terdekat yang diizinkan.
   - Sebelum memutuskan, buka form *Create* (tanpa menyimpan) untuk memastikan ketiga layanan ini tersedia di region itu:
     - VM ukuran **B2ats v2**;
     - Flexible Server **Burstable B1MS**;
     - App Service Plan **Free F1** Linux.
   - Semua resource harus di region yang sama.
3. **Buat resource group.** Resource groups → Create:
   - Name `rg-k12-kosanhub`, region terpilih.
   - Tab Tags: `kelompok` = `K12`, `matakuliah` = `komputasi-awan`.
4. **Tambahkan tiga anggota sebagai Contributor** di `rg-k12-kosanhub`.
   - Cek dulu tenant langganan: Microsoft Entra ID → Overview → nama tenant.
   - **Tenant kampus** (Azure for Students diaktifkan dengan email kampus): akun kampus teman biasanya sudah ada di tenant yang sama. Langsung ke langkah role assignment.
   - **Tenant pribadi** (diaktifkan dengan akun Microsoft pribadi): undang dulu sebagai guest.
     - Microsoft Entra ID → Users → New user → **Invite external user** → email teman.
     - Teman menerima undangan dari email.
     - Teman berpindah directory di Portal: ikon ⚙ Settings → **Directories + subscriptions** → *Switch*.
   - Role assignment:
     1. `rg-k12-kosanhub` → **Access control (IAM)** → Add → **Add role assignment**.
     2. Tab **Privileged administrator roles** → **Contributor**.
     3. Members → *Select members* → pilih ketiga anggota → **Review + assign**.
   - Minta setiap anggota membuka `rg-k12-kosanhub` dari akunnya dan mengirim screenshot sebagai tanda aksesnya jalan.
   - Screenshot **IAM → Role assignments** untuk laporan bagian 3.
5. **Pasang budget.** Cost Management → **Budgets** → scope: `rg-k12-kosanhub` → **+ Add**:
   - Name `budget-k12-kosanhub`, reset period **Monthly**, amount **10** (USD).
   - Alert conditions: **Actual 50%** dan **Actual 90%**.
   - Alert recipients: email keempat anggota.
   - Create, lalu screenshot halaman budget.
6. ~~Merge PR #13~~ **sudah selesai** (21 Desember 2026). Kode App Service sudah ada di `main`, jadi PaaS Engineer bisa mulai begitu aksesnya aktif.
7. **Kirim info ke grup:**
   - region terpilih;
   - "akses Contributor sudah aktif", dan PaaS Engineer cukup `git pull origin main`;
   - tautan ke `docs/tim/tubes2/00-ringkasan.md`;
   - pengingat aturan rahasia dan stop VM.

### P1: Hari 2–5

8. **Deployment Center bersama PaaS Engineer.** Langkah Owner ini memblokir CI/CD PaaS. Kerjakan setelah Web App dan App settings siap.
   1. GitHub → Settings → Branches → edit rule `main` → **hapus centang** *Do not allow bypassing the above settings* → Save. Admin perlu bisa bypass karena Deployment Center meng-commit file workflow langsung ke `main`.
   2. Azure → `web-k12-kosanhub` → **Deployment Center**:
      - Source **GitHub**, authorize sebagai `bagusardin25`;
      - organization `bagusardin25`, repository `KosanHub`, branch `main`;
      - Authentication type **User-assigned identity** → **Save**.
   3. Azure meng-commit file workflow ke `.github/workflows/` (biasanya bernama `main_web-k12-kosanhub.yml`).
   4. GitHub → centang lagi *Do not allow bypassing the above settings* → Save.
   5. Tab **Actions** di GitHub: tunggu run pertama hijau. Kalau merah, PaaS Engineer memperbaikinya lewat PR.
   6. `git pull origin main` di laptop supaya file workflow ikut.
9. **Review & merge PR anggota** (target < 1 hari). Yang saya cek:
   - tidak ada `.env`, password, connection string, atau token;
   - nama resource dan perintah sesuai `00-ringkasan.md`;
   - `php artisan test` tetap hijau bila ada perubahan kode.
10. **Jaga Jenkins untuk angka perbandingan.** Waktu push sampai live di jalur IaaS = durasi pipeline Jenkins (build & push image) + `docker compose pull && up -d` di VM. Saat IaaS Engineer mengukur, Jenkins dan Ngrok di laptop saya harus menyala.
11. **Pantau biaya setiap 2 hari.**
    - Cost Management → **Cost analysis** dengan scope `rg-k12-kosanhub`.
    - Pastikan VM berstatus *Stopped (deallocated)* saat tidak dipakai.
    - Pastikan tidak ada resource di luar daftar.
12. **Bahan laporan dari saya** untuk Analis Tantangan & Laporan (paling lambat Hari 6):
    - identitas kelompok, pembagian tugas IaaS/PaaS, link repo, URL VM, URL Web App;
    - **diagram arsitektur akhir**: VM + NSG + container, Web App + Flexible Server, Docker Hub, GitHub + Actions, Jenkins;
    - bukti tata kelola: daftar resource beserta tag (RG → *Manage view* → *Edit columns* → tambah kolom Tags), role assignment, budget;
    - kendala & solusi dari sisi saya (akses, region, kredit).

### P2: Hari 7 & penilaian

13. **Cek akhir sebelum laporan dikumpulkan:**
    - server `db-k12-kosanhub-restore` sudah dihapus;
    - semua resource punya kedua tag;
    - tidak ada kredensial di repo: `git grep -n -i -E "password|secret|AccountKey"` hanya menemukan placeholder;
    - VM dan Flexible Server di-stop tetapi bisa dinyalakan.
14. **Hari penilaian:**
    - nyalakan VM dan Flexible Server sekitar 30 menit sebelumnya;
    - buka `http://<IP_VM>/health` dan `https://web-k12-kosanhub.azurewebsites.net/health`.
15. **Setelah nilai diumumkan:** hapus `rg-k12-kosanhub` (wajib menurut panduan).

### Definisi selesai (bagian saya)

- [ ] Region ditetapkan, tersedia untuk B2ats v2, B1MS, dan F1
- [ ] `rg-k12-kosanhub` dengan kedua tag
- [ ] Tiga anggota Contributor dan sudah bisa membuka resource group
- [ ] Budget `$10` dengan alert 50% & 90%
- [x] PR #13 di-merge
- [ ] Deployment Center tersambung, Actions hijau, branch protection kembali penuh
- [ ] Semua PR anggota di-review & di-merge
- [ ] Bahan laporan bagian 1–3 terkirim
- [ ] Kedua URL bisa dibuka saat penilaian

---

## 3. Instruksi untuk AI Agent Saya

Blok ini saya tempel sebagai pesan pertama ke AI agent saya, lalu saya lampirkan `00-ringkasan.md`, file ini, dan `README.md`.

```text
Kamu membantu saya sebagai Cloud Lead di proyek KosanHub
(Tugas Besar 2 Komputasi Awan: deploy ke Azure IaaS + PaaS, studi kasus K12).
Saya pemilik langganan Azure for Students dan owner repo GitHub bagusardin25/KosanHub.

Baca dulu: docs/tim/tubes2/00-ringkasan.md, docs/tim/tubes2/01-cloud-lead.md, README.md,
dan docs/azure-app-service.md.

Aturan kerja:
1. Kerjakan "2. Tugas Saya & Detailnya" sesuai urutan P0 → P1 → P2.
2. Pandu saya langkah demi langkah di Azure Portal dan GitHub. Jangan meminta atau mengetik
   password, token, atau connection string saya.
3. Semua nama resource wajib mengikuti tabel di 00-ringkasan.md (pola k12-kosanhub) dan diberi tag
   kelompok=K12 dan matakuliah=komputasi-awan.
4. Ingatkan saya soal biaya: kredit $100 milik saya dipakai seluruh kelompok.
5. Jangan push langsung ke main. Perubahan repo lewat branch + pull request, commit message
   "<tipe>: <ringkasan>" dalam bahasa Indonesia.
6. Minta konfirmasi saya sebelum: menghapus resource, mengubah role assignment, mengubah branch
   protection, merge PR, atau push.
```
