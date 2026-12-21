# Arahan Tugas: IaaS Engineer (Tubes 2 Azure, KosanHub)

> **Untuk:** Zahwa Aisya Nabila (IaaS Engineer, GitHub: `ZahwaAisyaNabila`)
> **Dari:** Cloud Lead (`bagusardin25`)
> **Deadline:** _isi_ (lihat [`00-ringkasan.md`](00-ringkasan.md)). Target jalur ini: **Hari 1–3**.

Bagianmu memegang **Jalur IaaS 20%**: image dari Docker Hub, NSG benar, database tidak publik, serta persistensi & restart yang terbukti. Pengalamanmu di Tubes 1 (Dockerfile, `compose.yaml`, healthcheck) langsung terpakai di sini. Kalau ada yang macet lebih dari satu jam, langsung kabari saya.

---

## 0. Konteks

Baca dulu [`00-ringkasan.md`](00-ringkasan.md), lalu berikan file itu dan file ini ke AI agent kamu.

- Target jalur A: aplikasi yang sama dengan Tubes 1 berjalan di **Azure VM Ubuntu + Docker Compose** dan bisa dibuka di `http://<IP_PUBLIK_VM>`.
- **Image tidak di-build ulang di VM.** Compose menarik `saiyidinal/kosanhub:latest` dari Docker Hub (hasil pipeline Jenkins Tubes 1): `docker compose pull` lalu `docker compose up -d`.
- `compose.yaml` di repo sudah siap dipakai di VM tanpa perubahan:
  - port host diatur lewat `APP_PORT` di `.env`; di VM kita isi `80`;
  - `db` dan `worker` hanya ada di network `backend` (`internal: true`), jadi port MySQL tidak pernah terbuka ke internet;
  - data MySQL ada di volume `db-data`, dan semua service memakai `restart: unless-stopped`.
- Jalur IaaS **tidak menunggu** jalur PaaS. Kamu cukup menunggu akses Contributor dari saya (Hari 1).

| Nama | Nilai |
|---|---|
| Resource group | `rg-k12-kosanhub` (sudah dibuat Cloud Lead) |
| VM | `vm-k12-kosanhub` |
| Region | sesuai pengumuman Cloud Lead (sama dengan resource group) |
| Image OS | Ubuntu Server 24.04 LTS, **x64** |
| User SSH | `azureuser`, SSH key **ed25519** |
| Inbound NSG | hanya **22, 80, 443** |
| Tag | `kelompok=K12`, `matakuliah=komputasi-awan` |

---

## 1. Initial Setup

- Terima undangan/akses Azure dari Cloud Lead.
  - Pastikan `rg-k12-kosanhub` terlihat di Portal.
  - Kalau tidak terlihat, coba ⚙ Settings → *Directories + subscriptions* → pindah ke directory langganan Bagus.
- Laptop Windows sudah punya OpenSSH (`ssh`, `ssh-keygen`) di PowerShell.
- Buat SSH key **ed25519** khusus VM ini:

```powershell
ssh-keygen -t ed25519 -C "vm-k12-kosanhub" -f $HOME\.ssh\vm-k12-kosanhub
Get-Content $HOME\.ssh\vm-k12-kosanhub.pub
```

Isi file `.pub` (public key) yang ditempel ke Azure. File tanpa `.pub` adalah private key: **jangan dikirim ke siapa pun**.

---

## 2. Tugas Kamu & Detailnya

### P0: Membuat VM (Hari 1–2)

1. Portal → Virtual machines → **Create** → *Azure virtual machine*.
2. Tab **Basics**:

   | Isian | Nilai |
   |---|---|
   | Resource group | `rg-k12-kosanhub` |
   | Virtual machine name | `vm-k12-kosanhub` |
   | Region | region dari Cloud Lead |
   | Availability options | No infrastructure redundancy required |
   | Image | Ubuntu Server 24.04 LTS - **x64** Gen2 |
   | Size | **B2ats v2** (2 vCPU, 1 GiB). Cadangan: B1s. B2s (4 GiB) hanya bila memori benar-benar kurang, karena lebih mahal |
   | Authentication type | SSH public key |
   | Username | `azureuser` |
   | SSH public key source | *Use existing public key* → tempel isi `vm-k12-kosanhub.pub` |
   | Public inbound ports | *Allow selected ports*: **SSH (22), HTTP (80), HTTPS (443)** |

   Jangan memilih ukuran berarsitektur Arm (nama mengandung `p`, mis. B2pts v2). Image `saiyidinal/kosanhub` di-build di laptop x64, jadi hanya berjalan di VM x64.

   Untuk soal biaya, cek label *free services eligible* pada pilihan ukuran.
3. Tab **Disks**: OS disk type **Standard SSD**. Ukuran bawaan sudah cukup.
4. Tab **Networking**:
   - biarkan VNet, subnet, dan Public IP baru dibuat otomatis;
   - NIC network security group: *Basic* dengan port 22/80/443;
   - centang **Delete public IP and NIC when VM is deleted**.
5. Tab **Management** (opsional, untuk hemat kredit): **Auto-shutdown** pukul 23.00 zona (UTC+07:00). Matikan auto-shutdown pada hari penilaian.
6. Tab **Tags**: `kelompok` = `K12`, `matakuliah` = `komputasi-awan`.
7. **Review + create** → Create. Setelah jadi, catat **Public IP address** di halaman Overview.
   - IP publik Standard bersifat statis, jadi alamatnya tetap setelah VM di-stop dan dinyalakan lagi.
   - Kirim IP ini ke grup.
8. Cek tag juga ada di resource turunan (NSG, IP publik, disk, NIC, VNet). Kalau belum, tambahkan lewat menu **Tags** masing-masing.

### P0: Menyiapkan VM (Hari 2)

9. SSH ke VM dari PowerShell:

   ```powershell
   ssh -i $HOME\.ssh\vm-k12-kosanhub azureuser@<IP_PUBLIK_VM>
   ```

10. **Swap 2 GB.** B2ats v2 dan B1s hanya punya 1 GiB RAM, sedangkan MySQL + app + worker cukup berat:

    ```bash
    sudo fallocate -l 2G /swapfile
    sudo chmod 600 /swapfile
    sudo mkswap /swapfile
    sudo swapon /swapfile
    echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
    free -h
    ```

11. **Pasang Docker** (skrip resmi Docker; di Ubuntu service Docker otomatis menyala saat boot):

    ```bash
    curl -fsSL https://get.docker.com -o get-docker.sh
    sudo sh get-docker.sh
    sudo usermod -aG docker $USER
    exit
    ```

    SSH lagi, lalu cek: `docker version` dan `docker compose version`.
12. **Ambil `compose.yaml` dan siapkan `.env`.** Repo publik, jadi cukup di-clone. Tidak ada build di VM.

    ```bash
    sudo apt-get update && sudo apt-get install -y git
    git clone https://github.com/bagusardin25/KosanHub.git kosanhub
    cd kosanhub
    cp .env.example .env
    chmod 600 .env
    echo "APP_KEY=base64:$(openssl rand -base64 32)"
    openssl rand -hex 16   # jalankan dua kali: untuk DB_PASSWORD dan DB_ROOT_PASSWORD
    nano .env
    ```

    Nilai yang diubah di `.env` VM:

    | Variabel | Nilai |
    |---|---|
    | `APP_KEY` | hasil perintah `openssl` di atas (diawali `base64:`) |
    | `APP_URL` | `http://<IP_PUBLIK_VM>` |
    | `DOCKERHUB_USER` | `saiyidinal` |
    | `APP_PORT` | `80` |
    | `DB_PASSWORD` | hasil `openssl rand -hex 16` pertama |
    | `DB_ROOT_PASSWORD` | hasil `openssl rand -hex 16` kedua |

    `DB_HOST` biarkan `db` (nama service Compose). `.env` ini hanya ada di VM: **jangan di-commit, jangan di-screenshot, jangan dikirim ke grup.**

### P0: Menjalankan aplikasi (Hari 2)

13. Tarik image dari Docker Hub lalu jalankan:

    ```bash
    docker compose pull
    docker compose up -d
    docker compose ps
    ```

    Tunggu sampai `db`, `app`, dan `worker` **healthy** (sekitar 1–2 menit, karena `app` menjalankan migrasi + seeder saat start pertama). Kalau ada yang tidak sehat: `docker compose logs app` atau `docker compose logs db`.
14. Uji dari browser laptop:
    - `http://<IP_PUBLIK_VM>`: beranda KosanHub tampil dengan CSS.
    - `http://<IP_PUBLIK_VM>/health`: `{"status":"ok","database":"connected","version":"<nomor build Jenkins>",...}`.
    - Coba singkat: Proses Tagihan di `/tagihan` → status `PENDING` lalu `DONE` (diproses container `worker`). Analis Tantangan & Laporan akan menguji semua fitur lebih lengkap.
15. **Buktikan database tidak publik:**

    ```bash
    sudo ss -tlnp | grep 3306 || echo "port 3306 tidak terbuka di host"
    ```

    Dari PowerShell laptop:

    ```powershell
    Test-NetConnection <IP_PUBLIK_VM> -Port 3306
    ```

    Hasilnya harus `TcpTestSucceeded : False`. Screenshot keduanya, ditambah **NSG → Inbound security rules** yang hanya berisi 22, 80, dan 443 (selain rule bawaan Azure).

### P1: Uji persistensi & restart (Hari 2–3)

16. **Persistensi data:**
    1. Tambah properti baru lewat web (`/properti/baru`), mis. "Kos Uji Persistensi".
    2. Di VM:

       ```bash
       docker compose down
       docker compose up -d
       docker compose ps
       ```

       **Jangan pakai `docker compose down -v`**, karena `-v` menghapus volume `db-data` beserta semua data.
    3. Buka lagi beranda: properti "Kos Uji Persistensi" masih ada. Screenshot terminal dan browser.
17. **Restart VM:**
    1. Pastikan container sedang berjalan.
    2. Portal → `vm-k12-kosanhub` → **Restart**.
    3. Setelah VM menyala, SSH lagi **tanpa** menjalankan `up -d`:

       ```bash
       uptime
       cd ~/kosanhub && docker compose ps
       ```

       Ketiga container harus kembali **healthy** dengan sendirinya. Ini bisa terjadi karena Docker menyala saat boot dan service memakai `restart: unless-stopped`.
    4. Screenshot `uptime` + `docker compose ps`, lalu buka lagi `http://<IP_PUBLIK_VM>/health`.
18. **Ukur alur deploy IaaS** (bahan tabel perbandingan):
    1. Saat ada merge ke `main`, Jenkins (di laptop Cloud Lead) membangun dan mendorong image `latest` baru.
    2. Setelah stage Push Image hijau, di VM jalankan:

       ```bash
       cd ~/kosanhub
       docker compose pull && docker compose up -d
       ```

    3. Catat jam merge, jam Jenkins selesai, jam aplikasi di VM menampilkan versi baru di footer/`/health`, dan **jumlah langkah manual** yang dilakukan.
19. **Stop (deallocate) VM setelah pengujian:** Portal → **Stop**, sampai status *Stopped (deallocated)*.
    - `sudo shutdown` dari dalam VM tidak menghentikan tagihan compute.
    - Saat VM dinyalakan lagi, container otomatis jalan.

### P2: Dokumentasi & bahan laporan (Hari 3)

20. **PR dokumentasi jalur IaaS** dari akun GitHub-mu, sebagai bukti kontribusi:
    - branch `docs/panduan-azure-vm`, file baru `docs/azure-vm.md`;
    - isinya langkah di atas yang benar-benar kamu jalankan, isi `.env` **tanpa nilai rahasia**, dan kendala yang ditemui;
    - commit `docs: tambah panduan deploy kosanhub ke azure vm`, lalu PR ke `main`.
21. **Kirim ke Analis Tantangan & Laporan** paling lambat Hari 6. Bahan untuk laporan bagian 4:
    - Overview VM (nama + IP publik terlihat);
    - NSG inbound rules;
    - `docker compose ps` (semua healthy);
    - aplikasi di browser lewat IP;
    - `/health`;
    - bukti port 3306 tertutup;
    - uji persistensi;
    - uji restart.

    Bahan untuk tabel perbandingan:

    | Aspek | Isi dari kamu |
    |---|---|
    | Komponen yang dikelola tim | OS Ubuntu, Docker, Compose, MySQL di container, swap, update image |
    | Jumlah langkah deploy | hitung dari langkah 1–14 |
    | Waktu push sampai live | angka dari langkah 18 |
    | Cara melihat log | `docker compose logs`, `docker compose ps` lewat SSH |
    | Cara scaling | resize VM (ganti ukuran, VM restart) |
    | Kendala | yang kamu temui |

### Definisi selesai (bagian kamu)

- [ ] `vm-k12-kosanhub` (Ubuntu x64, SSH key ed25519) dengan tag lengkap
- [ ] NSG inbound hanya 22, 80, 443; port 3306 terbukti tertutup
- [ ] `docker compose ps` semua healthy, image dari Docker Hub (tanpa build di VM)
- [ ] `http://<IP>` dan `/health` bisa dibuka
- [ ] Uji persistensi (`down` → `up -d`) dan uji restart VM terbukti
- [ ] Angka alur deploy IaaS tercatat
- [ ] PR `docs/azure-vm.md` dibuat
- [ ] Bahan laporan terkirim ke Analis Tantangan & Laporan
- [ ] VM *Stopped (deallocated)* setelah pengujian

---

## 3. Instruksi untuk AI Agent Kamu

```text
Kamu membantu saya sebagai IaaS Engineer di proyek KosanHub
(Tugas Besar 2 Komputasi Awan: deploy ke Azure, studi kasus K12).
Tugas saya: jalur A – IaaS, yaitu Azure VM Ubuntu + Docker Compose yang menjalankan image
saiyidinal/kosanhub:latest dari Docker Hub.

Baca dulu: docs/tim/tubes2/00-ringkasan.md, docs/tim/tubes2/02-iaas-engineer.md, compose.yaml,
.env.example, dan docs/container.md.
Repo: https://github.com/bagusardin25/KosanHub (publik), branch utama main.

Aturan kerja:
1. Ikuti "2. Tugas Kamu & Detailnya" berurutan. Pandu saya langkah demi langkah di Azure Portal.
2. Nama resource wajib vm-k12-kosanhub di resource group rg-k12-kosanhub, dengan tag kelompok=K12
   dan matakuliah=komputasi-awan. Jangan membuat resource lain tanpa izin Cloud Lead.
3. Jangan build image di VM. Pakai docker compose pull lalu docker compose up -d.
4. Jangan pernah menjalankan docker compose down -v. Jangan membuka port 3306 di NSG atau compose.
5. Jangan meminta, menampilkan, atau meng-commit isi .env, private key SSH, atau password.
6. Ingatkan saya men-Stop (deallocate) VM dari Portal setiap selesai bekerja.
7. Perubahan repo lewat branch docs/... + pull request, commit "<tipe>: <ringkasan>" bahasa Indonesia.
   Jangan push ke main.
```
