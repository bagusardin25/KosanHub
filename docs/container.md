# Dokumentasi Container Engineer - KosanHub



## 1. Overview



KosanHub menggunakan Docker untuk menjalankan aplikasi Laravel, database MySQL, dan background worker dalam lingkungan container. Docker Compose digunakan untuk mengelola beberapa service agar dapat berjalan secara terintegrasi.



## 2. Docker Image



Aplikasi menggunakan Dockerfile dengan pendekatan multi-stage build untuk memisahkan tahap pengujian dan runtime.



- Test stage: digunakan untuk menjalankan kebutuhan pengujian aplikasi.

- Runtime stage: digunakan untuk menjalankan aplikasi dalam lingkungan production.

- Image yang sama digunakan oleh service app dan worker.

- Aplikasi dijalankan menggunakan konfigurasi production.



## 3. Services



Docker Compose mengelola tiga service utama:



| Service | Fungsi |

|---|---|

| App | Menjalankan aplikasi Laravel dan melayani request web. |

| DB | Menyediakan database MySQL 8.4 untuk penyimpanan data aplikasi. |

| Worker | Memproses pekerjaan background melalui Laravel Queue. |



## 4. Container Configuration



### App



- Menggunakan image KosanHub.

- Menjalankan aplikasi Laravel.

- Menggunakan port 8000.

- Terhubung ke network frontend dan backend.

- Menjalankan migration sesuai konfigurasi startup.

- Menggunakan healthcheck untuk memeriksa endpoint aplikasi.



### Database



- Menggunakan image MySQL 8.4.

- Menyimpan data menggunakan Docker volume.

- Terhubung ke network backend.

- Menggunakan healthcheck untuk memastikan database siap digunakan.



### Worker



- Menggunakan image yang sama dengan service app.

- Menjalankan perintah Laravel Queue Worker.

- Tidak menjalankan migration.

- Terhubung ke network backend.

- Menggunakan healthcheck untuk memeriksa proses queue:work.

- Menggunakan restart policy unless-stopped.



## 5. Networking



Docker Compose menggunakan dua network:



- Frontend: digunakan oleh service app untuk akses aplikasi.

- Backend: network internal yang digunakan untuk komunikasi service app, worker, dan database.



Network backend menggunakan konfigurasi internal sehingga tidak dapat diakses langsung dari jaringan eksternal.



## 6. Database Persistence



Database menggunakan named volume db-data yang dipasang pada direktori /var/lib/mysql di container database.



Volume ini digunakan untuk mempertahankan data database ketika container dihentikan atau dibuat ulang, selama volume tidak dihapus.



## 7. Healthcheck



Healthcheck digunakan untuk memeriksa kondisi service.



- App: memeriksa endpoint /health.

- DB: memeriksa kesiapan MySQL menggunakan mysqladmin ping.

- Worker: memeriksa keberadaan proses queue:work menggunakan pgrep.



Konfigurasi healthcheck worker:



```yaml

test: ["CMD", "pgrep", "-f", "queue:work"]

interval: 10s

timeout: 5s

retries: 3

start_period: 20s

```



## 8. Startup Dependencies



Docker Compose menggunakan depends_on dengan condition service_healthy untuk memastikan service yang menjadi dependensi sudah sehat sebelum service berikutnya dijalankan.



- App menunggu database healthy.

- Worker menunggu database dan app healthy.



## 9. Testing and Validation



Pengujian dilakukan menggunakan perintah Docker berikut:



```powershell

docker build --target test -t kosanhub-test .

docker build -t kosanhub-local/kosanhub:latest .

docker compose config

docker compose up -d --wait

docker compose ps

```



Hasil pengujian menunjukkan service app, db, dan worker berhasil berjalan dengan status healthy.



Recovery test dilakukan dengan me-restart service worker menggunakan:



```powershell

docker compose restart worker

```



Setelah restart, worker kembali berjalan dengan status healthy.



## 10. Conclusion



Implementasi containerization KosanHub menggunakan Docker Compose berhasil mengintegrasikan aplikasi Laravel, database MySQL, dan queue worker. Healthcheck diterapkan pada setiap service untuk memantau kondisi service. Pengujian startup, healthcheck, dan restart worker menunjukkan service dapat berjalan kembali dengan status healthy setelah proses restart worker.



