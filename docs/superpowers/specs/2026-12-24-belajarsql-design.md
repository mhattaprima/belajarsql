# BelajarSQL — Design Document

## 1. Intent & Why

**BelajarSQL** adalah aplikasi web pembelajaran SQL (dialek MySQL 8) berbahasa Indonesia dari nol hingga mahir, lengkap dengan latihan soal interaktif dan penilaian otomatis. Proyek ini dibangun dengan backend **Laravel** dan database **MySQL 8** sebagai:
1. Media belajar SQL yang memungkinkan pengguna menulis, menjalankan, dan menguji query MySQL asli langsung dari browser.
2. Proyek portofolio backend & full-stack di akun GitHub **`mhattaprima`** yang menunjukkan penguasaan Laravel, arsitektur SOLID, keamanan eksekusi database, automated testing, dan CI/CD.

## 2. Goals, Non-Goals, and Anti-Goals

### Goals
- Menyediakan kurikulum SQL bertahap dari dasar (`SELECT`) hingga lanjutan (`JOIN`, Subquery, CTE, Window Functions, DML `INSERT/UPDATE/DELETE`, serta Desain Skema, `INDEX`, dan optimasi `EXPLAIN`).
- Menyediakan workspace belajar interaktif: materi + soal + Schema Explorer + SQL editor + tabel hasil + feedback penilaian otomatis + hint bertahap.
- Menyediakan **SQL Playground** bebas untuk bereksperimen pada dataset studi kasus.
- Menyediakan **MySQL Sandbox Engine** di backend Laravel yang aman: query user tidak pernah merusak data aplikasi maupun mengotori state sandbox user lain.
- Bisa langsung dipakai belajar dan mengerjakan latihan **tanpa wajib login** (guest progress disimpan via `localStorage`), serta menyediakan akun opsional (Register/Login) agar progres tersimpan permanen di database dan tersinkronisasi saat login.
- Kode backend menerapkan prinsip **SOLID** dengan cakupan PHPUnit (Feature + Unit tests), Laravel Pint, dan GitHub Actions CI.

### Non-Goals
- Bukan multi-dialect SQL IDE (fokus 100% MySQL 8 di v1).
- Bukan platform LMS lengkap dengan admin CMS, pembayaran, sertifikat PDF, atau forum diskusi.
- Tidak mengeksekusi DDL mentah (`CREATE TABLE`, `ALTER`, `DROP`) dari user di sandbox bersama.

### Anti-Goals (Failure Conditions)
- **Keamanan jebol:** User bisa mengeksekusi `DROP`, `TRUNCATE`, `ALTER`, multi-statement (`;`), `SLEEP()`, `LOAD_FILE()`, `INTO OUTFILE`, atau mengakses database aplikasi (`belajarsql`) / `information_schema` / `mysql` dari sandbox.
- **State bocor antar latihan:** Latihan `INSERT`/`UPDATE`/`DELETE` mengubah data sandbox secara permanen dan merusak latihan berikutnya.
- **Penilaian kaku berbasis string atau flaky di CI:** Query valid ditolak hanya karena beda spasi/kapitalisasi, atau test `EXPLAIN` gagal acak karena statistik InnoDB (`rows`/`Cardinality`).
- **Tampilan generik "AI slop":** Hero penuh gradient ungu, kontras buruk, atau editor/tabel berantakan di mobile.

## 3. Technical & Environment Constraints

- **Runtime lokal & CI:** PHP 8.3+, Laravel 13, MySQL 8.0+, Node 22/24, Vite, Tailwind CSS v4.
- **PDO SQLite tidak aktif di mesin lokal:** Seluruh development, sandbox, dan automated testing (`phpunit.xml` + GitHub Actions CI) wajib menggunakan **MySQL 8** (skema `belajarsql`, `belajarsql_sandbox`, `belajarsql_testing`, dan `belajarsql_sandbox_testing`).
- **Git & Repo:** Disimpan di `C:\Users\Hatta\.gemini\antigravity\scratch\belajarsql`, repo publik `mhattaprima/belajarsql`, seluruh commit atas nama `Muhammad Hatta <m.hattaprima@gmail.com>`, pengerjaan bertahap lewat feature branch & Pull Request.
- **Bahasa UI & Konten:** Bahasa Indonesia untuk seluruh materi, soal, petunjuk, pesan feedback, dan label UI (istilah SQL tetap baku seperti `SELECT`, `JOIN`, `CTE`, `INDEX`).

## 4. Approaches Considered

| Opsi | Ringkasan | Trade-off | Keputusan |
| :--- | :--- | :--- | :--- |
| **Opsi 1: MySQL Sandbox di Laravel Backend** | Query dikirim ke API Laravel, divalidasi `SqlGuard`, dijalankan di DB sandbox MySQL dalam transaksi auto-rollback, lalu dinilai lewat perbandingan result-set & plan. | Butuh DB sandbox terpisah & guard keamanan ketat di backend, tetapi 100% sintaks MySQL asli dan nilai jual backend Laravel paling kuat. | **Dipilih (oleh user)** |
| **Opsi 2: SQLite WASM di Browser (`sql.js`) + Laravel API** | Eksekusi SQL di browser, Laravel hanya API materi & progres. | Ringan & aman di server, tapi dialek SQLite berbeda dari MySQL (`CONCAT`, fungsi tanggal, tipe data, case-sensitivity). | Ditolak |
| **Opsi 3: Quiz Tanpa Eksekutor SQL** | Latihan pilihan ganda/isian statis. | Terlalu pasif; tidak memberi pengalaman menulis & menjalankan SQL nyata. | Ditolak |

## 5. Curriculum & Unified Dataset (**TokoKita**)

Seluruh kurikulum memakai satu skema relasional e-commerce mini **TokoKita** (6 tabel) agar pembelajar memahami relasi antar tabel secara utuh dari Modul 1 sampai Modul 7.

### Skema Dataset Sandbox (`belajarsql_sandbox`)
1. `categories` (`id`, `name`, `slug`) — ~5 kategori (Elektronik, Buku, Aksesori, Kopi & Minuman, Alat Tulis)
2. `customers` (`id`, `name`, `email`, `city`, `tier` ENUM `'regular'|'silver'|'gold'`, `registered_at`) — ~12 pelanggan (termasuk 1–2 pelanggan tanpa pesanan untuk latihan `LEFT JOIN`/`IS NULL`, serta 1 pelanggan dengan `city = NULL`)
3. `products` (`id`, `category_id` FK, `name`, `price` INT, `stock` INT, `is_active` TINYINT(1), `created_at`) — ~18 produk (termasuk 1–2 produk belum terjual & stok 0; index di `category_id` dan `price`)
4. `orders` (`id`, `customer_id` FK, `order_date` DATE, `status` ENUM `'pending'|'paid'|'shipped'|'cancelled'`, `total_amount` INT) — ~20 pesanan lintas bulan/tahun (memiliki index `idx_orders_order_date` pada `order_date` untuk latihan optimasi Modul 7)
5. `order_items` (`id`, `order_id` FK, `product_id` FK, `quantity` INT, `unit_price` INT) — ~35 item detail pesanan
6. `reviews` (`id`, `product_id` FK, `customer_id` FK, `rating` TINYINT, `comment` TEXT NULL, `created_at`) — ~15 ulasan (beberapa `comment = NULL`)

Dataset di-seed secara deterministik melalui Artisan command (`php artisan sandbox:seed`) sehingga kunci jawaban dan pengujian selalu konsisten di lokal maupun CI.

### 7 Modul Kurikulum (21 Materi + 25 Latihan)
1. **Modul 1 — Fondasi & Mengambil Data (`read`)**
   - Materi 1.1: Mengenal Tabel, `SELECT`, `DISTINCT`, dan Alias (`AS`)
   - Materi 1.2: Menyaring Data dengan `WHERE` & Operator Perbandingan
   - Materi 1.3: Filter Lanjutan (`AND`, `OR`, `IN`, `BETWEEN`, `LIKE`, `IS NULL`)
   - *Latihan:* 4 soal query `SELECT`/`WHERE`
2. **Modul 2 — Mengurutkan, Membatasi & Fungsi Dasar (`read`)**
   - Materi 2.1: `ORDER BY`, `LIMIT`, dan `OFFSET`
   - Materi 2.2: Fungsi Teks & Angka (`CONCAT`, `UPPER`, `LOWER`, `LENGTH`, `ROUND`)
   - Materi 2.3: Fungsi Tanggal & Logika Kondisional (`YEAR`, `MONTH`, `DATE_FORMAT`, `CASE WHEN`)
   - *Latihan:* 4 soal (termasuk soal `order_sensitive = true` dan `column_names_strict = true`)
3. **Modul 3 — Agregasi & Pengelompokan (`read`)**
   - Materi 3.1: Fungsi Agregat (`COUNT`, `SUM`, `AVG`, `MIN`, `MAX`)
   - Materi 3.2: Mengelompokkan Data dengan `GROUP BY`
   - Materi 3.3: Menyaring Hasil Agregasi dengan `HAVING` (vs `WHERE`)
   - *Latihan:* 4 soal agregasi & laporan ringkasan
4. **Modul 4 — Relasi & JOIN Antar Tabel (`read`)**
   - Materi 4.1: Konsep Primary Key, Foreign Key & `INNER JOIN`
   - Materi 4.2: `LEFT JOIN` & Mencari Data Tanpa Pasangan (`IS NULL`)
   - Materi 4.3: Multi-Table `JOIN` (3+ tabel) & `RIGHT JOIN`
   - *Latihan:* 4 soal relasi pelanggan–pesanan–produk–kategori
5. **Modul 5 — Query Lanjutan: Subquery, CTE & Window Functions (`read`)**
   - Materi 5.1: Subquery di `WHERE` (`IN`, `EXISTS`, perbandingan skalar)
   - Materi 5.2: Common Table Expression (`WITH ... AS`) untuk Query Rapi
   - Materi 5.3: Window Functions (`ROW_NUMBER()`, `RANK()`, `SUM() OVER (...)`)
   - *Latihan:* 3 soal analisis peringkat & di atas rata-rata
6. **Modul 6 — Manipulasi Data / DML (`dml`)**
   - Materi 6.1: Menambah Data dengan `INSERT INTO`
   - Materi 6.2: Mengubah Data dengan `UPDATE ... WHERE`
   - Materi 6.3: Menghapus Data dengan `DELETE FROM ... WHERE`
   - *Latihan:* 3 soal DML (diverifikasi di dalam transaksi yang selalu di-rollback)
7. **Modul 7 — Desain Tabel, Constraint & Performa Dasar (`quiz` + `explain`)**
   - Materi 7.1: Merancang Tabel (`CREATE TABLE`, Tipe Data MySQL, `PRIMARY`/`FOREIGN KEY`, `UNIQUE`, `NOT NULL`)
   - Materi 7.2: Cara Kerja `INDEX` & Membaca `EXPLAIN`
   - Materi 7.3: Praktik Terbaik Query Cepat (hindari fungsi di kolom ber-index, hindari `SELECT *`, pahami full table scan)
   - *Latihan:* 3 latihan terpisah *(keputusan desain untuk menghindari flakiness `EXPLAIN`/`SHOW INDEX` & menjaga skema tetap sederhana)*:
     - Latihan 7.1 (`quiz`): Memilih constraint & tipe data yang tepat untuk desain skema.
     - Latihan 7.2 (`quiz`): Memilih strategi `INDEX` yang tepat untuk pola query tertentu.
     - Latihan 7.3 (`explain`): Menulis ulang query filter tanggal (`YEAR(order_date) = ...` → range `order_date >= ... AND order_date < ...`) agar MySQL menggunakan `idx_orders_order_date` dan tetap menghasilkan data yang benar.

## 6. Architecture & Backend Design (SOLID)

### Database Separation
- Koneksi `mysql` (`belajarsql`): tabel aplikasi (`users`, `modules`, `lessons`, `exercises`, `exercise_progress`, `query_submissions`).
- Koneksi `mysql_sandbox` (`belajarsql_sandbox`): hanya 6 tabel **TokoKita**. Dikonfigurasi via env terpisah (`SANDBOX_DB_HOST`, `SANDBOX_DB_PORT`, `SANDBOX_DB_DATABASE`, `SANDBOX_DB_USERNAME`, `SANDBOX_DB_PASSWORD`) dengan fallback ke kredensial MySQL utama saat dev/CI; README mendokumentasikan cara membuat user MySQL terbatas untuk produksi.
- Testing (`phpunit.xml`): `belajarsql_testing` dan `belajarsql_sandbox_testing`.

### Core Services & Contracts (SOLID)
- `SqlGuardInterface` → `MySqlGuardService`:
  - Menghapus komentar (`-- ...`, `# ...`, `/* ... */`) secara aman di luar string literal `'...'` / `"..."`.
  - Menolak query kosong atau multi-statement (deteksi `;` di luar string literal, kecuali trailing `;` tunggal).
  - Whitelist awalan statement berdasarkan mode:
    - Mode `read` (Modul 1–5, Playground): `SELECT`, `WITH`, `SHOW`, `DESCRIBE`, `DESC`, `EXPLAIN`.
    - Mode `explain` (Latihan 7.3): hanya `SELECT` atau `WITH` (karena grader yang membungkusnya dengan `EXPLAIN`).
    - Mode `dml` (Modul 6): hanya `INSERT`, `UPDATE`, `DELETE`.
  - Blacklist token/fungsi berbahaya (case-insensitive di luar string literal): `INTO OUTFILE`, `INTO DUMPFILE`, `LOAD_FILE`, `SLEEP`, `BENCHMARK`, `GET_LOCK`, `RELEASE_LOCK`, `DROP`, `ALTER`, `TRUNCATE`, `CREATE`, `RENAME`, `GRANT`, `REVOKE`, `SET`, `CALL`, `PREPARE`, `EXECUTE`, `USE`, `LOCK`, `UNLOCK`, `HANDLER`, `INFORMATION_SCHEMA`, `PERFORMANCE_SCHEMA`, `MYSQL.`, `SYS.`.
  - Mengembalikan `SqlGuardResult` (valid atau pesan error ramah bahasa Indonesia).
- `SandboxExecutorInterface` → `MySqlSandboxExecutor`:
  - Membuka koneksi `mysql_sandbox` dan menerapkan `SET SESSION max_execution_time = 2000` (2 detik).
  - Membungkus setiap eksekusi di dalam `beginTransaction()` ... `rollBack()` pada blok `finally` (dijamin tidak ada perubahan permanen).
  - Mode `read`: eksekusi query, batas hasil maks `200` baris (`truncated: true` bila melebihi), mencatat `execution_ms`, daftar kolom, dan baris.
  - Mode `dml`: eksekusi statement DML user (mencatat `affected_rows`), lalu di dalam **transaksi yang sama** menjalankan `verification_sql` (SELECT) milik soal sebelum melakukan `rollBack()`.
  - Mode `explain`: menjalankan query `SELECT` user (mengembalikan hasil baris) sekaligus menjalankan `EXPLAIN <user_sql>` di dalam transaksi yang sama untuk memperoleh daftar baris plan (`table`, `type`, `possible_keys`, `key`, `Extra`).
- `ResultComparatorInterface` → `SqlResultComparator`:
  - Normalisasi nilai: `null` tetap `null`; angka dibandingkan secara numerik (`150000` setara `'150000.00'`, toleransi float `1e-4`); string dibandingkan persis agar fungsi string (`UPPER`, `CONCAT`, `TRIM`) benar-benar teruji.
  - `column_names_strict = true`: nama kolom (case-insensitive) wajib cocok; jika `false`, dibandingkan berdasarkan jumlah & posisi kolom.
  - `order_sensitive = false`: baris diurutkan secara kanonik deterministik sebelum dibandingkan; jika `true`, urutan wajib persis sama.
  - Mengembalikan `ComparisonResult` (`passed`, `feedback_code`: `row_count|column_count|column_names|row_order|row_values`, dan pesan feedback spesifik bahasa Indonesia).
- `GradingStrategyInterface` + `GradingStrategyRegistry` (4 strategi):
  - `ReadQueryGradingStrategy` (`read`): guard → eksekusi user & `solution_sql` → bandingkan via `ResultComparator`.
  - `DmlQueryGradingStrategy` (`dml`): guard → eksekusi DML user + `verification_sql` (rollback) vs `solution_sql` + `verification_sql` (rollback) → bandingkan hasil verifikasi & `affected_rows`.
  - `ExplainGradingStrategy` (`explain`): guard → cek kebenaran result-set via `ResultComparator` → cek plan `EXPLAIN` terhadap aturan deterministik pada `grading_rules_json` (mis. `required_key: "idx_orders_order_date"`, `forbidden_types: ["ALL"]`) tanpa membandingkan kolom statistik non-deterministik (`rows`, `filtered`, `Cardinality`).
  - `QuizGradingStrategy` (`quiz`): mencocokkan `selected_option` terhadap `correct_option` dan mengembalikan `explanation_markdown`.
- `CurriculumRepositoryInterface` & `ProgressRepositoryInterface`:
  - Abstraksi query modul, materi, latihan, progres user, riwayat submission, dan sinkronisasi progres guest saat login/register.

### Kebijakan Kunci Jawaban (`solution_sql` Reveal Policy) *(Keputusan Desain)*
- `solution_sql` **tidak pernah** dikirim di payload awal halaman/GET.
- Pembelajar bisa membuka petunjuk bertahap (`hints_json`, 2–3 hint) kapan saja.
- Tombol **"Lihat Kunci Jawaban"** memanggil `POST /api/v1/exercises/{exercise}/reveal` dan aktif setelah user melakukan minimal **2 kali percobaan gagal** (atau membuka semua hint). Melihat kunci tidak memblokir user untuk menyelesaikan soal, tetapi juga tidak otomatis menandai soal lulus.
- Saat user berhasil lulus (`passed = true`), `solution_sql` dan `explanation_markdown` otomatis dikembalikan agar pembelajar bisa membandingkan solusinya dengan solusi referensi.

### HTTP Routes & REST API
- **Web Routes (Blade + Tailwind CSS v4 + Vanilla JS):**
  - `GET /` — Beranda & Roadmap 7 Modul (dengan progres belajar).
  - `GET /belajar/{module:slug}/{lesson:slug}` — Halaman Materi & Split-pane SQL Workbench.
  - `GET /latihan` — Katalog 25 latihan dengan filter modul, tingkat kesulitan (`mudah`, `sedang`, `sulit`), dan status selesai.
  - `GET /playground` — SQL Playground bebas dengan Schema Explorer + contoh query siap klik.
  - `GET /login`, `GET /register`, `POST /login`, `POST /register`, `POST /logout` — Autentikasi sesi Laravel sederhana.
- **JSON API (`/api/v1/...`, throttled):**
  - `GET /api/v1/schema` — Metadata 6 tabel **TokoKita** (kolom, tipe, PK/FK, jumlah baris).
  - `POST /api/v1/playground/run` — Eksekusi query `read` bebas (`throttle:30,1`).
  - `POST /api/v1/exercises/{exercise}/run` — Dry-run query latihan di sandbox untuk melihat tabel hasil (`read`/`dml`/`explain`).
  - `POST /api/v1/exercises/{exercise}/submit` — Menilai jawaban (`read`, `dml`, `explain`, atau `quiz`), mencatat `query_submissions` & memperbarui `exercise_progress` (jika login).
  - `POST /api/v1/exercises/{exercise}/reveal` — Mengembalikan `solution_sql` & `explanation_markdown` (setelah memenuhi syarat percobaan/hint di klien atau jika sudah lulus).
  - `POST /api/v1/progress/sync` — (Auth only) Menggabungkan daftar `exercise_id` selesai dari `localStorage` guest ke `exercise_progress`.

## 7. Data Model (App DB `belajarsql`)

- `users`: bawaan Laravel (`id`, `name`, `email`, `password`, timestamps).
- `modules`: `id`, `slug` (unique), `title`, `description`, `order_index`, `level` (`dasar`|`menengah`|`mahir`).
- `lessons`: `id`, `module_id` FK, `slug` (unique), `title`, `summary`, `content_markdown` (dirender aman di server dengan sanitasi HTML), `example_sql` (nullable), `order_index`.
- `exercises`: `id`, `lesson_id` FK, `slug` (unique), `title`, `prompt_markdown`, `type` (`read`|`dml`|`explain`|`quiz`), `difficulty` (`mudah`|`sedang`|`sulit`), `starter_sql` (nullable), `solution_sql` (nullable), `verification_sql` (nullable, untuk `dml`), `grading_rules_json` (nullable, untuk `explain` mis. `{"required_key":"idx_orders_order_date","forbidden_types":["ALL"]}`), `hints_json` (array 2–3 hint), `quiz_options_json` (nullable, array `{key, label}` untuk `quiz`), `correct_option` (nullable, string untuk `quiz`), `explanation_markdown`, `order_sensitive` (bool), `column_names_strict` (bool), `order_index`.
- `exercise_progress`: `id`, `user_id` FK, `exercise_id` FK (unique pair), `status` (`completed`), `best_sql` (text nullable), `attempts` (int), `completed_at`.
- `query_submissions`: `id`, `user_id` FK nullable, `exercise_id` FK, `submitted_sql` (text), `passed` (bool), `feedback_code` (string nullable), `execution_ms` (int nullable), `created_at`.

## 8. UI & UX Design Direction

Sebelum mengkode tampilan, akan disusun `DESIGN.md` mengikuti kaidah Anti-Slop (tipografi rapi, kontras WCAG AA, responsif 390px–1440px, bebas dekorasi generik).

### Layout Utama Halaman Belajar (`/belajar/...`)
```text
+-------------------------------------------------------------------+
| BelajarSQL   [Kurikulum] [Latihan] [Playground]      [Masuk/Akun] |
+-------------------------------------------------------------------+
| [Sidebar / Drawer: Modul 1..7]  |  Split-Pane Workbench           |
|                                 |  Kiri: Tab Materi / Soal / Skema|
|                                 |  Kanan Atas: SQL Editor         |
|                                 |    [Jalankan] [Periksa] [Reset] |
|                                 |  Kanan Bawah:                   |
|                                 |    Feedback Grader + Tabel Hasil|
+-------------------------------------------------------------------+
```
- Shortcut keyboard: `Ctrl+Enter` (Jalankan query), `Ctrl+Shift+Enter` (Periksa jawaban), `Tab` menyisipkan 2 spasi.
- Progressive Hints & Reveal: petunjuk terbuka 1 per 1; tombol "Lihat Kunci Jawaban" muncul setelah 2x gagal atau seluruh hint dibuka.
- Schema Explorer: daftar 6 tabel **TokoKita** dengan tipe kolom, badge `PK`/`FK`, dan klik untuk menyisipkan nama tabel/kolom ke editor.

## 9. Decisions Left to the Builder

- Pilihan palet warna spesifik & font pairing di `DESIGN.md` (memenuhi WCAG AA dan bebas pola AI-slop).
- Detail nama & angka baris spesifik pada seeder 6 tabel **TokoKita** (memenuhi edge-case Bagian 5 dan seluruh 25 kunci jawaban lulus test).
- Implementasi highlight sintaks editor SQL (ringan berbasis Vanilla JS/CSS atau CodeMirror 6 via Vite, mendukung `Ctrl+Enter` & aksesibilitas).
- Penamaan class helper internal, struktur folder test, dan pemecahan tahap PR di Implementation Plan.
