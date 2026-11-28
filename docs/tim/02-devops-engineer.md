# Arahan Tugas: DevOps Engineer (KosanHub)

> **Untuk:** _isi nama_ (DevOps Engineer, GitHub: _isi username_)
> **Dari:** Tech Lead (`bagusardin25`)
> **Deadline:** Senin, 30 November 2026: pengumpulan laporan Tubes 1 + demo seluruh kelompok (minggu ke-12)

Saya menempatkan kamu di posisi dengan bobot nilai terbesar: Pipeline Jenkins 25% + Tantangan DevOps 15%. Target saya untuk bagianmu hari ini: **satu merge ke `main` memicu build hijau 6 stage.** Kalau ada yang macet, langsung kabari saya. Jangan ditunda.

---

## 0. Konteks Proyek

Baca dulu, lalu berikan juga file ini ke AI agent kamu.

- **KosanHub** adalah studi kasus **K12** Tugas Besar 1 Komputasi Awan kita: platform sewa kos & tagihan bulanan.
- Target tugas: setiap merge ke `main` otomatis lewat pipeline Jenkins **Checkout → Test → Build Image → Push Image → Deploy → Smoke Test**, dipicu GitHub webhook (via Ngrok).
- **Repo:** https://github.com/bagusardin25/KosanHub (publik, jadi Jenkins tidak butuh credential GitHub), branch utama `main`.
- **Stack:** Laravel 13 (PHP 8.3), MySQL 8.4, Laravel Queue driver `database`, Docker multi-stage, Docker Compose (`app` + `worker` + `db`), Jenkins, Docker Hub.
- **Tantangan DevOps K12:** container `worker` (image sama dengan `app`, perintah `php artisan queue:work`) memproses job pembuatan tagihan. Stage Smoke Test memanggil `POST /api/invoice-runs` lalu menunggu status `DONE`. Ini sudah ada di `Jenkinsfile`.
- **Kondisi per 28 Nov 2026:** `Jenkinsfile` sudah saya siapkan (6 stage + blok `post`, otomatis memakai `bat` di agent Windows dan `sh` di Linux), tetapi:
  - `DOCKERHUB_USER` masih placeholder;
  - belum ada job KosanHub di Jenkins;
  - repo belum punya webhook;
  - belum pernah ada image di Docker Hub.
- **Host Jenkins: laptop saya.** Jenkins sudah terpasang sebagai Windows service (port 8080, `JENKINS_HOME` = `C:\ProgramData\Jenkins\.jenkins`) dan Ngrok juga sudah ada. Laptop ini akan saya jaga tetap menyala selama demo & masa penilaian. Setup Jenkins kita kerjakan bersama di laptop ini. Commit dan PR `Jenkinsfile` tetap dari akun GitHub-mu.

### Pembagian kepemilikan file yang saya tetapkan

| Area | File / folder | Pemilik |
|---|---|---|
| Aplikasi | `app/`, `routes/`, `database/`, `config/`, `bootstrap/app.php`, `resources/views/` | Tech Lead (saya) |
| Pipeline | `Jenkinsfile` | **DevOps Engineer (kamu)** |
| Container | `Dockerfile`, `compose.yaml`, `docker/`, `.dockerignore`, `.env.example` | Container Engineer |
| Test & dokumen | `tests/`, `README.md`, `docs/` | QA Engineer & Tech Writer |

### Nama-nama yang harus konsisten

| Nama | Nilai | Dipakai di |
|---|---|---|
| Credential Docker Hub | ID `dockerhub-credentials` (Username with password: username + PAT) | stage Push Image |
| Credential file `.env` | ID `kosanhub-env` (Secret file) | stage Deploy |
| Image | `<username-dockerhub>/kosanhub:<nomor-build>` dan `:latest` | Build, Push, compose.yaml |
| Port aplikasi | `8000` di host Jenkins | Smoke Test (`SMOKE_URL`) |
| Port Jenkins | `8080` (diekspos lewat Ngrok) | webhook, akses dosen |
| Webhook | `https://<domain-ngrok>/github-webhook/` | GitHub → Settings → Webhooks (saya yang pasang) |

---

## 1. Initial Setup

Di laptopmu sendiri (untuk mengedit `Jenkinsfile` dan membuat PR) cukup Git:

```bash
git config --global user.name "Nama Lengkap"
git config --global user.email "email-yang-terdaftar-di-github"
git clone https://github.com/bagusardin25/KosanHub.git
cd KosanHub
git checkout main
git pull origin main
```

Yang perlu kamu siapkan sendiri:

- **Akun Docker Hub** + Personal Access Token.
- **Akun Ngrok gratis** + authtoken + domain statis. Kalau kita pakai akun Ngrok saya, bilang saja.

Di laptop saya (host Jenkins), kita jalankan pemanasan cache build sekali. Build pertama bisa **lebih dari 10 menit** karena mengunduh PHP dan mengompilasi `pdo_mysql`. Setelah ini, build pertama di Jenkins jauh lebih cepat karena daemon Docker-nya sama:

```bash
docker version
docker compose version
docker build --target test -t kosanhub-warmup:test .
```

Perintah terakhir harus diakhiri `Tests: 26 passed`.

---

## 2. Tugas Kamu & Detailnya

**Tanggung jawab (dari panduan tubes):** Jenkins, webhook, Ngrok, credentials, Jenkinsfile.
**Bukti di laporan:** konfigurasi job, Stage View, console log.

### P0: Sabtu 28 Nov

1. **Pastikan Jenkins bisa menjalankan Docker.**
   - Buat job Pipeline sementara (misal `cek-docker`) dengan script:
     ```groovy
     pipeline { agent any; stages { stage('cek') { steps { bat 'docker version'; bat 'docker compose version'; bat 'git --version' } } } }
     ```
   - Jika gagal (`docker` tidak dikenal / *cannot connect to the docker API*): buka `services.msc` → Jenkins → *Log On* → *This account* → akun Windows yang tergabung di grup `docker-users` → restart service Jenkins.
   - Pastikan Docker Desktop menyala.
2. **Cek plugin** (Manage Jenkins → Plugins → Installed): Git, GitHub, Pipeline, Credentials Binding, **Pipeline: Stage View** (untuk screenshot Stage View).
3. **Amankan Jenkins sebelum diekspos Ngrok.** Manage Jenkins → Security:
   - *Jenkins' own user database*
   - Authorization: *Logged-in users can do anything*
   - ❌ *Allow anonymous read access*
4. **Buat Docker Hub Personal Access Token.** hub.docker.com → Account settings → Personal access tokens → *Generate*, permission **Read & Write**. Simpan sendiri. Jangan kirim ke grup dan jangan di-commit.
5. **Siapkan file `.env` production** di luar folder repo (misal `D:\rahasia\kosanhub.env`):
   - Salin dari `.env.example`, lalu isi:
     - `APP_KEY` (lihat perintah di bawah)
     - `DOCKERHUB_USER` = username Docker Hub
     - `DB_PASSWORD` & `DB_ROOT_PASSWORD`: acak, minimal 16 karakter
   - Biarkan `DB_HOST=db` dan `APP_PORT=8000`.
   - Container Engineer bisa membantu menjelaskan isinya.

   ```bash
   docker run --rm php:8.3-cli-alpine php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"
   ```

6. **Buat credentials di Jenkins.** Manage Jenkins → Credentials → System → Global credentials → *Add Credentials*:
   - Kind *Username with password*, ID **`dockerhub-credentials`**, username = username Docker Hub, password = PAT.
   - Kind *Secret file*, ID **`kosanhub-env`**, upload file `.env` production tadi.
7. **PR `ci/set-dockerhub-user`.** Di `Jenkinsfile`, ganti `DOCKERHUB_USER = 'ganti-username-dockerhub'` dengan username Docker Hub kelompok.
   - Di laptop saya ada image praktikum `num1notsvn76/crud-mahasiswa`. Kalau itu akun yang kita pakai, isi `num1notsvn76`.
   - `SMOKE_URL` biarkan `http://localhost:8000`, karena Jenkins di laptop saya berjalan sebagai Windows service, bukan container.
   - Tunggu saya selesai merge PR #1 dulu sebelum membuat branch ini.
8. **Buat job pipeline.** New Item → nama `kosanhub-pipeline` → *Pipeline*:
   - General: ✅ *GitHub project*, URL `https://github.com/bagusardin25/KosanHub/`
   - Triggers: ✅ **GitHub hook trigger for GITScm polling**
   - Pipeline: *Pipeline script from SCM* → SCM *Git*
     - Repository URL `https://github.com/bagusardin25/KosanHub.git`
     - Credentials: *none* (repo publik)
     - Branch Specifier `*/main`
     - Script Path `Jenkinsfile`
   - **Sebelum build pertama, hapus stack uji lokal lama di laptop saya.** Saya pernah menjalankan `docker compose up` KosanHub saat uji lokal 16 Nov dengan password DB yang berbeda. Volume MySQL lama menyimpan password lama, sehingga Deploy dengan `.env` baru akan gagal konek DB:
     ```bash
     docker compose -p kosanhub down -v
     ```
     Ini hanya menghapus container & data contoh. Seeder membuatnya ulang saat deploy.
   - Save → **Build Now** sekali untuk memastikan semua stage jalan. Build manual pertama ini juga mendaftarkan trigger.
9. **Jalankan Ngrok dengan domain statis.** Ambil domain gratis di dashboard.ngrok.com → Domains, lalu:
   ```bash
   ngrok config add-authtoken <token-ngrok>
   ngrok http 8080 --url=https://<domain-statis>.ngrok-free.app
   ```
   - Versi Ngrok lama: ganti `--url=` dengan `--domain=`.
   - Set Manage Jenkins → System → *Jenkins URL* = `https://<domain-statis>/`.
10. **Webhook.** Kirim URL `https://<domain-statis>/github-webhook/` ke saya. Saya yang memasangnya, karena di repo pribadi hanya owner yang bisa menambah webhook. Setelah terpasang, kita cek bersama: *Recent Deliveries* harus 200.
11. **Uji pemicu otomatis.** Setelah PR `ci/set-dockerhub-user` saya approve, merge → build harus berjalan sendiri dengan keterangan *Started by GitHub push by ...* dan **6 stage hijau**:
    - Checkout, Test, Build Image, Push Image, Deploy, Smoke Test
    - Console log berakhir dengan ringkasan `STATUS : SUKSES`.
12. **Buat akun dosen.** Manage Jenkins → Users → *Create User* (misal `dosen-kosanhub`) dengan password kuat. Uji login dari HP lewat URL Ngrok. Kirim username/password hanya ke QA/Tech Writer untuk laporan, jangan ditaruh di repo.

### P1: Minggu 29 Nov

13. **Screenshot** (pastikan username Jenkins/Docker Hub dan nama repo terlihat):
    - [ ] GitHub webhook → *Recent Deliveries* sukses (200), saya bantu ambilkan dari akun owner
    - [ ] Jenkins Credentials: `dockerhub-credentials` & `kosanhub-env` dengan nilai tersembunyi
    - [ ] Konfigurasi job: trigger GitHub hook + Pipeline from SCM
    - [ ] Stage View dengan 6 stage hijau, beberapa build berurutan
    - [ ] Console log stage Push Image (`docker push <user>/kosanhub:<n>` dan `:latest`)
    - [ ] Console log stage Smoke Test: `/health` 200 + `Status job #n: ... "status":"DONE"` + log worker *(bukti tantangan K12)*
    - [ ] Console log blok `post` (ringkasan SUKSES/GAGAL)
    - [ ] Riwayat build yang dipicu *GitHub push*
14. **Dampingi QA untuk uji gagal–pulih.** Build merah harus berhenti di stage **Test**; Build/Push/Deploy *skipped*, dan aplikasi versi lama tetap jalan (`/health` → `version` lama).
15. **Bahan laporan** (kirim ke QA/Tech Writer paling lambat Minggu malam):
    - Penjelasan Jenkinsfile per stage + alasan desain (tabel di bawah).
    - Langkah setup Jenkins, credentials, Ngrok, webhook.
    - Link Ngrok Jenkins + akun dosen.
    - Kendala & solusi.

### P2: Senin 30 Nov (sebelum & selama demo)

16. Checklist bersama saya di laptop host Jenkins:
    - Docker Desktop menyala
    - service Jenkins *Running*
    - Ngrok jalan dengan domain statis
    - port 8000 tidak dipakai aplikasi lain
    - `http://localhost:8000/health` → 200

    Ngrok tetap menyala selama masa penilaian. Panduan tubes: Ngrok hanya dinyalakan saat diperlukan, dan dashboard Jenkins tidak boleh terbuka tanpa login.

### Penjelasan Jenkinsfile (untuk laporan & demo)

| Bagian | Isi | Alasan desain |
|---|---|---|
| `run()` / `runOutput()` | Memakai `sh` di Linux, `bat` di Windows | Jenkinsfile yang sama bisa jalan di host mana pun |
| `skipDefaultCheckout` + stage Checkout | `checkout(scm)`, simpan short SHA | Checkout terlihat sebagai stage tersendiri di Stage View |
| Test | `docker build --target test` | Test jalan di dalam container, host Jenkins tidak perlu PHP. Test gagal → build gagal → **quality gate** |
| Build Image | Tag `<user>/kosanhub:<BUILD_NUMBER>` + `:latest`, `--build-arg APP_VERSION` | Dua tag sesuai ketentuan. Nomor build tampil di `/health` |
| Push Image | `withCredentials(usernamePassword 'dockerhub-credentials')`, `docker login --password-stdin` | Token tidak pernah tertulis di Jenkinsfile/log |
| Deploy | Salin Secret file `kosanhub-env` → `.env`, `docker compose pull`, `up -d` | Yang di-deploy adalah image dari Docker Hub hasil pipeline |
| Smoke Test | Ulangi `curl -f /health` sampai 200, lalu `POST /api/invoice-runs` dan tunggu `DONE` | Gagal jika bukan 200. Membuktikan worker K12 memproses antrean |
| `post` | Ringkasan sukses/gagal, hapus `.env`, `docker logout` | Ringkasan di console; rahasia tidak tertinggal di workspace |
| `triggers { githubPush() }` | Pemicu webhook | Build otomatis setiap push ke `main` |

### Troubleshooting cepat

| Gejala | Penyebab & solusi |
|---|---|
| `'docker' is not recognized` / *cannot connect to the docker API* | Docker Desktop mati, atau service Jenkins jalan sebagai *Local System*. Ubah *Log On* (P0 no. 1). |
| Stage Test sangat lama | Build pertama mengompilasi `pdo_mysql`. Lakukan pemanasan cache (bagian Initial Setup). |
| `denied: requested access to the resource is denied` saat push | `DOCKERHUB_USER` beda dengan username di credential, atau PAT tidak punya izin *Write*. |
| Deploy: `env file ... .env not found` / `isi DOCKERHUB_USER di .env` | Credential `kosanhub-env` belum ada atau isinya kurang `DOCKERHUB_USER`. |
| Smoke Test: `/health` tidak 200 | Cek `docker compose -p kosanhub logs app`: `APP_KEY` kosong, password DB salah (lihat P0 no. 8), atau port 8000 bentrok. |
| Smoke Test: job tidak `DONE` | Cek `docker compose -p kosanhub logs worker`. Worker baru start setelah app healthy. |
| Webhook bukan 200 | Ngrok mati, domain berubah, atau garis miring akhir `/github-webhook/` lupa. |
| Push ke `main` tapi build tidak jalan | Trigger *GitHub hook trigger for GITScm polling* belum dicentang, atau belum pernah *Build Now* sekali. |

### Definisi selesai (bagianmu)

- [ ] Merge ke `main` memicu build otomatis lewat webhook, 6 stage hijau
- [ ] Image `<user>/kosanhub:<n>` dan `:latest` ada di Docker Hub
- [ ] Credentials tersimpan di Jenkins (tidak ada token di repo/Jenkinsfile)
- [ ] Akun dosen bisa login lewat URL Ngrok
- [ ] Semua screenshot P1 terkumpul dan bahan laporan terkirim

---

## 3. Instruksi untuk AI Agent Kamu

Tempel blok ini sebagai pesan pertama ke AI agent kamu, lalu lampirkan file ini, `README.md`, dan `Jenkinsfile`.

```text
Kamu membantu saya sebagai DevOps Engineer di proyek KosanHub
(Tugas Besar 1 Komputasi Awan: CI/CD pipeline Jenkins, studi kasus K12 sewa kos & tagihan bulanan).
Tugas saya ditetapkan oleh Tech Lead tim (GitHub bagusardin25) di docs/tim/02-devops-engineer.md.

Baca dulu: docs/tim/02-devops-engineer.md (arahan tugas saya), README.md, dan Jenkinsfile.
Repo: https://github.com/bagusardin25/KosanHub (publik), branch utama main.
Host Jenkins: laptop Tech Lead, Windows, Jenkins sebagai Windows service di port 8080, Docker Desktop, Ngrok.
Pipeline: Checkout → Test (docker build --target test) → Build Image → Push Image → Deploy (docker compose)
→ Smoke Test (/health 200 + POST /api/invoice-runs sampai status DONE oleh container worker).
Credential ID di Jenkins: dockerhub-credentials (username + PAT Docker Hub), kosanhub-env (Secret file .env).
Deadline pengumpulan & demo: Senin 30 November 2026.

Aturan kerja:
1. Kerjakan tugas di bagian "2. Tugas Kamu & Detailnya" sesuai urutan prioritas (P0 → P1 → P2).
2. File milik saya: Jenkinsfile. Jangan ubah Dockerfile, compose.yaml, app/, tests/, README.md
   tanpa bertanya ke saya dulu.
3. JANGAN pernah menulis token, password, atau isi .env ke file di repo, ke Jenkinsfile, atau ke chat.
   Credential hanya disimpan di Jenkins Credentials dan dipanggil lewat ID.
4. Untuk langkah di UI Jenkins / Docker Hub / Ngrok / GitHub, pandu saya langkah demi langkah;
   saya sendiri yang mengetik token dan password.
5. Jangan push langsung ke main. Ikuti "4. Git Workflow": branch ci/..., commit "<tipe>: <ringkasan>", lalu PR.
6. Jenkinsfile harus tetap jalan di agent Windows (bat) dan Linux (sh); jangan hapus helper run()/runOutput().
   Pertahankan 6 stage berurutan, dua tag image (nomor build + latest), Smoke Test yang gagal jika /health bukan 200,
   dan blok post berisi ringkasan.
7. Sebelum mengusulkan perubahan Jenkinsfile, jelaskan dampaknya pada setiap stage.
8. Minta konfirmasi saya sebelum menjalankan perintah yang menghapus container/volume/image atau push ke GitHub.
9. Gunakan bahasa Indonesia dalam penjelasan, commit message, dan deskripsi PR.

Tugas pertama: pandu saya menyelesaikan P0 nomor 1–3 (cek Jenkins bisa menjalankan docker, cek plugin, amankan Jenkins),
lalu bantu saya membuat PR ci/set-dockerhub-user.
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
  - Contoh untuk bagianmu: `ci/set-dockerhub-user`, `ci/perbaiki-smoke-test`
- Format commit message: `<tipe>: <ringkasan singkat bahasa Indonesia>`, huruf kecil, tanpa titik di akhir.
  - Contoh: `ci: set username docker hub di jenkinsfile`
- Jangan commit `.env`, file `.env` production, token, atau screenshot.
- Setiap merge ke `main` memicu Jenkins, jadi pikirkan matang setiap perubahan Jenkinsfile.

### Langkah membuat PR

```bash
git checkout main
git pull origin main
git checkout -b ci/set-dockerhub-user
# ... ubah Jenkinsfile ...
git add Jenkinsfile
git commit -m "ci: set username docker hub di jenkinsfile"
git push -u origin ci/set-dockerhub-user
```

1. Buka PR: GitHub → *Compare & pull request* (atau `gh pr create --base main --fill`).
2. Deskripsi PR: apa yang diubah, kenapa, cara mengecek.
3. Minta review ke saya atau anggota lain. Setelah **Approve**, merge dengan **Create a merge commit**, lalu hapus branch-nya.
4. Pantau build yang otomatis jalan di Jenkins. Kalau merah, segera perbaiki lewat PR `fix/...` atau `ci/...`.

### Kalau `main` berubah saat kamu masih bekerja

```bash
git checkout main
git pull origin main
git checkout ci/nama-branch
git merge main
# selesaikan conflict jika ada, lalu:
git push
```
