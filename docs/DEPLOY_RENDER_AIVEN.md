# Panduan Deploy Gratis BelajarSQL (Render + Aiven MySQL 8)

Panduan ini membantu kamu men-deploy **BelajarSQL** ke internet secara **gratis (Rp 0)** menggunakan:
- **Aiven Free MySQL 8**: database MySQL 8 asli (mendukung `EXPLAIN`, `max_execution_time`, dan Window Functions).
- **Render Free Web Service (Docker)**: menjalankan Laravel 13 + Apache + aset Vite secara otomatis dari GitHub (`mhattaprima/belajarsql`).

---

## Langkah 1: Buat Database MySQL 8 Gratis di Aiven

1. Daftar / login di [https://console.aiven.io/](https://console.aiven.io/) (bisa login dengan GitHub).
2. Klik **Create service** -> pilih **MySQL** -> pilih plan **Free** -> pilih region terdekat (misalnya **Singapore** / Asia).
3. Beri nama service (misalnya `belajarsql-mysql`) lalu klik **Create free service** dan tunggu statusnya menjadi **Running** (~1-2 menit).
4. Di halaman **Overview** service Aiven, catat informasi koneksi berikut:
   - **Host** (contoh: `belajarsql-mysql-xxx.aivencloud.com`)
   - **Port** (contoh: `12345`)
   - **User**: `avnadmin`
   - **Password**: (klik tombol copy)
   - **Database name**: `defaultdb`
   - **CA Certificate**: klik **Download CA Certificate** (`ca.pem`) lalu buka dengan Notepad untuk menyalin isinya nanti.

## Langkah 2: Buat Database Sandbox & User MySQL Terbatas (Wajib untuk Keamanan)

Agar pengunjung yang menjalankan latihan SQL tidak pernah bisa mengakses tabel aplikasi (`users`, `sessions`) atau menghapus tabel, buat user MySQL khusus untuk `belajarsql_sandbox`:

1. Di Aiven Console, buka tab **Databases** -> buat database baru bernama **`belajarsql_sandbox`**.
2. Buka tab **Users** -> klik **Add service user** -> buat user baru bernama **`belajarsql_sandbox_user`** -> catat password-nya.
3. Hubungkan ke Aiven MySQL menggunakan klien SQL (DBeaver / MySQL Workbench / HeidiSQL / `mysql` CLI dengan user `avnadmin`) lalu jalankan perintah ini agar `belajarsql_sandbox_user` **hanya** boleh menjalankan DML pada `belajarsql_sandbox`:

```sql
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'belajarsql_sandbox_user'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE
  ON belajarsql_sandbox.*
  TO 'belajarsql_sandbox_user'@'%';
FLUSH PRIVILEGES;
```

*(Catatan: Saat container BelajarSQL pertama kali menyala di Render, script `docker/entrypoint.sh` otomatis memakai koneksi admin `avnadmin` untuk mengisi 6 tabel TokoKita di `belajarsql_sandbox`, sementara query pengunjung saat runtime selalu memakai `belajarsql_sandbox_user`.)*

## Langkah 3: Siapkan `APP_KEY` Laravel

Jalankan perintah ini di terminal lokal (dalam folder `belajarsql`) dan salin hasilnya (contoh: `base64:xxxx...`):

```powershell
php artisan key:generate --show
```

## Langkah 4: Deploy di Render (Gratis via Docker)

1. Daftar / login di [https://dashboard.render.com/](https://dashboard.render.com/) menggunakan akun GitHub **`mhattaprima`**.
2. Pilih salah satu cara:
   - **Cara Cepat (Blueprint `render.yaml`):** Klik **New +** -> **Blueprint** -> pilih repo **`mhattaprima/belajarsql`** -> klik **Connect**. Render otomatis membaca `render.yaml` (`Dockerfile`, plan `free`, region `singapore`, health check `/up`).
   - **Cara Manual:** Klik **New +** -> **Web Service** -> pilih repo **`mhattaprima/belajarsql`** -> **Language: Docker** -> **Instance Type: Free** -> **Region: Singapore** -> **Health Check Path: `/up`**.
3. Isi **Environment Variables** berikut di Render:

| Key | Nilai |
| :--- | :--- |
| `APP_NAME` | `BelajarSQL` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Hasil `php artisan key:generate --show` (format `base64:...`) |
| `APP_URL` | URL Render kamu (contoh: `https://belajarsql.onrender.com`) |
| `APP_LOCALE` | `id` |
| `LOG_CHANNEL` | `stderr` |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `database` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | Host dari Aiven |
| `DB_PORT` | Port dari Aiven |
| `DB_DATABASE` | `defaultdb` |
| `DB_USERNAME` | `avnadmin` |
| `DB_PASSWORD` | Password `avnadmin` dari Aiven |
| `DB_SSL_CA_CERT` | Isi lengkap file `ca.pem` dari Aiven (dari `-----BEGIN CERTIFICATE-----` sampai `-----END CERTIFICATE-----`) |
| `SANDBOX_DB_DATABASE` | `belajarsql_sandbox` |
| `SANDBOX_DB_USERNAME` | `belajarsql_sandbox_user` |
| `SANDBOX_DB_PASSWORD` | Password `belajarsql_sandbox_user` dari Aiven |

4. Klik **Deploy** / **Apply**. Saat pertama kali menyala, `docker/entrypoint.sh` akan otomatis:
   - Menulis sertifikat SSL CA Aiven (`MYSQL_ATTR_SSL_CA`)
   - Menjalankan `php artisan migrate --force` dan `php artisan db:seed --force` (7 modul, 21 materi, 25 latihan)
   - Menjalankan `php artisan sandbox:seed --connection=mysql_sandbox_admin --if-missing` (6 tabel **TokoKita**)
   - Melakukan cache config/route/view dan menyalakan Apache di port Render.

## Langkah 5: Verifikasi Live

1. Setelah status di Render **Live**, buka URL kamu (misalnya `https://belajarsql.onrender.com`).
2. Pastikan:
   - Halaman `/` menampilkan 7 modul (25 latihan) dan roadmap.
   - Masuk ke `/playground`, jalankan `SELECT * FROM categories;` -> muncul 5 baris kategori.
   - Coba jalankan `DROP TABLE orders;` atau `SELECT * FROM defaultdb.users;` -> harus ditolak dengan pesan error bahasa Indonesia.
   - Coba kerjakan Latihan 1.1 dan klik **Periksa Jawaban** -> muncul status **Jawaban benar**.

## Catatan Render Free Tier

- Instance gratis Render akan *sleep* setelah 15 menit tanpa pengunjung, sehingga kunjungan pertama sesudah idle butuh sekitar 30-50 detik untuk bangun kembali (setelah bangun, respon kembali cepat).
- Untuk mereset ulang data sandbox secara paksa di masa depan, tambahkan sementara env `FORCE_RESEED_SANDBOX=true`, redeploy sekali, lalu hapus kembali env tersebut.
