# BelajarSQL

**BelajarSQL** adalah aplikasi web pembelajaran SQL (dialek **MySQL 8**) berbahasa Indonesia dari nol hingga mahir, dilengkapi SQL Workbench interaktif, dataset studi kasus e-commerce **TokoKita**, **MySQL Sandbox Engine** yang aman, dan penilaian otomatis berbasis hasil query serta execution plan.

Proyek ini dibangun menggunakan **Laravel 13**, **MySQL 8**, **Tailwind CSS v4**, dan **Vanilla JavaScript** dengan arsitektur **SOLID**, pengujian otomatis **PHPUnit**, serta standar gaya kode **Laravel Pint**.

## Fitur Utama

- **Kurikulum Bertahap (7 Modul, 21 Materi, 25 Latihan):** Mencakup fondasi `SELECT`/`WHERE`, pengurutan dan fungsi dasar, agregasi `GROUP BY`/`HAVING`, `JOIN` multi-tabel, Subquery/CTE/Window Functions, manipulasi data DML (`INSERT`, `UPDATE`, `DELETE`), hingga desain skema, `INDEX`, dan optimasi `EXPLAIN`.
- **Interactive SQL Workbench:** Tampilan split-pane berisi materi, soal, **Schema Explorer** klik-untuk-sisip, editor SQL dengan sorotan sintaks dan pintasan keyboard (`Ctrl+Enter` untuk menjalankan, `Ctrl+Shift+Enter` untuk memeriksa jawaban, `Tab` untuk indentasi), serta tabel hasil dan tab `EXPLAIN`.
- **SQL Playground Bebas:** Area eksperimen query `read` langsung terhadap dataset **TokoKita** lengkap dengan 6 contoh query siap pakai dan fitur ekspor hasil ke CSV.
- **Penilaian Otomatis 4 Strategi:** Menilai soal `read` (komparasi result-set yang fleksibel dan akurat), `dml` (eksekusi dan verifikasi dalam transaksi auto-rollback), `explain` (validasi hasil sekaligus penggunaan index deterministik tanpa flaky), serta `quiz` (pilihan ganda desain skema dan index).
- **Petunjuk Bertahap & Kebijakan Kunci Jawaban:** Setiap soal menyediakan 2-3 petunjuk bertahap. Kunci jawaban tidak pernah dibocorkan pada payload awal dan baru dapat dibuka lewat endpoint terpisah setelah minimal 2 kali percobaan gagal atau seluruh petunjuk dibuka.
- **Belajar Tanpa Wajib Login + Sinkronisasi Akun:** Pengguna tamu dapat langsung belajar dengan progres tersimpan di `localStorage`. Saat mendaftar atau masuk, progres tamu otomatis disinkronkan ke database.

## Kurikulum (7 Modul)

| Modul | Tingkat | Fokus Materi | Jumlah Materi | Jumlah Latihan |
| :--- | :--- | :--- | :---: | :---: |
| 1. Fondasi & Mengambil Data | Dasar | `SELECT`, `DISTINCT`, `AS`, `WHERE`, `IN`, `BETWEEN`, `LIKE`, `IS NULL` | 3 | 4 (`read`) |
| 2. Mengurutkan, Membatasi & Fungsi Dasar | Dasar | `ORDER BY`, `LIMIT`/`OFFSET`, fungsi teks, angka, tanggal, `CASE WHEN` | 3 | 4 (`read`) |
| 3. Agregasi & Pengelompokan | Menengah | `COUNT`, `SUM`, `AVG`, `MIN`, `MAX`, `GROUP BY`, `HAVING` | 3 | 4 (`read`) |
| 4. Relasi & JOIN Antar Tabel | Menengah | Primary/Foreign Key, `INNER JOIN`, `LEFT JOIN` + `IS NULL`, Multi-Table `JOIN` | 3 | 4 (`read`) |
| 5. Query Lanjutan | Mahir | Subquery (`IN`, `EXISTS`, skalar), CTE (`WITH`), Window Functions | 3 | 3 (`read`) |
| 6. Manipulasi Data (DML) | Menengah | `INSERT INTO`, `UPDATE ... WHERE`, `DELETE FROM ... WHERE` | 3 | 3 (`dml`) |
| 7. Desain Tabel, Constraint & Performa | Mahir | Tipe data & constraint, strategi `INDEX`, optimasi query dengan `EXPLAIN` | 3 | 3 (`2 quiz`, `1 explain`) |

## Arsitektur SOLID & Keamanan MySQL Sandbox

Aplikasi memisahkan seluruh logika domain ke dalam kontrak (`app/Contracts`), DTO (`app/DTO`), layanan (`app/Services`), dan repositori (`app/Repositories`) yang diikat melalui `AppServiceProvider`, sementara controller tetap tipis dan menggunakan FormRequest untuk validasi.

### Komponen Inti

- **`SqlGuardInterface` -> `App\Services\Sql\MySqlGuardService`:**
  - Pemindai satu lintasan (*string-literal-aware*) yang membersihkan komentar `--`, `#`, dan `/* ... */` di luar literal string.
  - Menolak executable comment MySQL (`/*!...*/`) dan optimizer hint (`/*+...*/`).
  - Memastikan hanya satu statement per permintaan (menolak multi-statement `;` di luar literal string).
  - Menerapkan whitelist awalan statement berdasarkan mode: `read` (`SELECT`, `WITH`, `SHOW`, `DESCRIBE`, `DESC`, `EXPLAIN`), `explain` (`SELECT`, `WITH`), dan `dml` (`INSERT`, `UPDATE`, `DELETE`).
  - Memblokir kata kunci, fungsi, dan skema berbahaya seperti `DROP`, `ALTER`, `TRUNCATE`, `CREATE`, `GRANT`, `REVOKE`, `SET`, `CALL`, `PREPARE`, `EXECUTE`, `USE`, `LOCK`, `SLEEP`, `BENCHMARK`, `GET_LOCK`, `LOAD_FILE`, `INTO OUTFILE`, `INTO DUMPFILE`, `INFORMATION_SCHEMA`, `PERFORMANCE_SCHEMA`, `MYSQL.`, `SYS.`, serta akses lintas-skema (`db.tabel`).
- **`SandboxExecutorInterface` -> `App\Services\Sql\MySqlSandboxExecutor`:**
  - Menjalankan query khusus pada koneksi `mysql_sandbox` yang terpisah dari database aplikasi (`mysql`).
  - Menerapkan batas waktu eksekusi sesi `SET SESSION max_execution_time = 2000` (2 detik) untuk query `SELECT`/`WITH`.
  - Selalu membungkus eksekusi di dalam `beginTransaction()` ... `rollBack()` pada blok `finally` sehingga latihan `INSERT`, `UPDATE`, maupun `DELETE` tidak pernah mengubah data sandbox secara permanen.
  - Membatasi hasil maksimum `200` baris (`truncated: true` bila melebihi) dan tetap mempertahankan metadata nama kolom saat hasil berjumlah 0 baris.
  - Pada mode `dml`, menjalankan DML pengguna dan `verification_sql` di dalam transaksi yang sama sebelum rollback; pada mode `explain`, menjalankan query hasil dan `EXPLAIN` di transaksi yang sama.
- **`ResultComparatorInterface` -> `App\Services\Sql\SqlResultComparator`:**
  - Menormalisasi nilai numerik (`150000` setara `'150000.00'`, toleransi float `1e-4`), membandingkan string dan `NULL` secara presisi, serta menghormati aturan `column_names_strict` dan `order_sensitive`.
- **`GradingStrategyInterface` & `App\Services\Grading\GradingStrategyRegistry`:**
  - `ReadQueryGradingStrategy`, `DmlQueryGradingStrategy`, `ExplainGradingStrategy` (memeriksa kecocokan hasil sekaligus aturan deterministik `required_key` dan `forbidden_types` pada `grading_rules_json`), dan `QuizGradingStrategy`, dikoordinasikan oleh `ExerciseGradingService`.
- **Repositori & Utilitas:**
  - `EloquentCurriculumRepository`, `EloquentProgressRepository`, `SchemaInspectorService`, `MarkdownRendererService` (`html_input: 'strip'`, `allow_unsafe_links: false`), serta `TokoKitaSandboxSeeder`.

### Rekomendasi User MySQL Terbatas untuk Produksi

Saat deployment produksi, gunakan akun MySQL khusus untuk koneksi `mysql_sandbox` (`SANDBOX_DB_USERNAME` / `SANDBOX_DB_PASSWORD`) agar memiliki hak akses minimum hanya pada database sandbox:

```sql
CREATE USER 'belajarsql_sandbox'@'127.0.0.1' IDENTIFIED BY 'ganti_dengan_password_kuat';
GRANT SELECT, INSERT, UPDATE, DELETE ON belajarsql_sandbox.* TO 'belajarsql_sandbox'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Jangan berikan hak `DROP`, `ALTER`, `CREATE`, `FILE`, `SUPER`, atau akses ke database aplikasi (`belajarsql`) pada akun sandbox tersebut.

## Skema Dataset Studi Kasus: TokoKita (`belajarsql_sandbox`)

Seluruh latihan menggunakan dataset e-commerce **TokoKita** yang di-seed secara deterministik melalui `php artisan sandbox:seed` dengan cakupan edge-case nyata untuk melatih `LEFT JOIN`, `IS NULL`, agregasi, DML, dan `EXPLAIN`:

| Tabel | Baris | Kolom Utama & Catatan |
| :--- | :---: | :--- |
| `categories` | 5 | `id`, `name`, `slug` (UNIQUE) - Elektronik, Buku, Aksesori, Kopi & Minuman, Alat Tulis |
| `customers` | 12 | `id`, `name`, `email` (UNIQUE), `city` (NULLABLE), `tier` (`regular`/`silver`/`gold`), `registered_at` - mencakup 1 pelanggan dengan `city = NULL` dan 2 pelanggan tanpa pesanan |
| `products` | 18 | `id`, `category_id` (FK, `idx_products_category_id`), `name`, `price` (`idx_products_price`), `stock`, `is_active`, `created_at` - mencakup 1 produk stok `0` dan 2 produk belum terjual |
| `orders` | 30 | `id`, `customer_id` (FK), `order_date` (`idx_orders_order_date`), `status` (`pending`/`paid`/`shipped`/`cancelled`), `total_amount` - rentang 2024-2026 (4 pesanan di 2026 untuk latihan optimasi range index) |
| `order_items` | 58 | `id`, `order_id` (FK), `product_id` (FK), `quantity`, `unit_price` - konsisten 100% dengan `orders.total_amount` |
| `reviews` | 15 | `id`, `product_id` (FK), `customer_id` (FK), `rating` (2-5), `comment` (TEXT NULL, 4 baris `NULL`), `created_at` |

## Prasyarat & Instalasi Lokal

### Prasyarat

- PHP `8.3+` dengan ekstensi `pdo_mysql`, `mbstring`, `bcmath`, `fileinfo`, `xml`
- Composer `2.x`
- MySQL `8.0+`
- Node.js `22+` dan npm

### Langkah Instalasi

1. **Clone repositori dan pasang dependensi PHP & frontend:**

```bash
git clone https://github.com/mhattaprima/belajarsql.git
cd belajarsql
composer install
npm install
```

2. **Buat 4 database MySQL 8 (aplikasi, sandbox, dan masing-masing versi testing):**

```sql
CREATE DATABASE IF NOT EXISTS belajarsql CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS belajarsql_sandbox CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS belajarsql_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS belajarsql_sandbox_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

3. **Salin konfigurasi environment dan sesuaikan kredensial MySQL pada `.env`:**

```bash
cp .env.example .env
php artisan key:generate
```

Pastikan variabel berikut di `.env` sesuai dengan server MySQL lokal Anda:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=belajarsql
DB_USERNAME=root
DB_PASSWORD=

SANDBOX_DB_HOST=127.0.0.1
SANDBOX_DB_PORT=3306
SANDBOX_DB_DATABASE=belajarsql_sandbox
SANDBOX_DB_USERNAME=root
SANDBOX_DB_PASSWORD=
```

4. **Jalankan migrasi aplikasi, seeder kurikulum, dan seeder sandbox TokoKita:**

```bash
php artisan migrate
php artisan db:seed
php artisan sandbox:seed --connection=mysql_sandbox
```

5. **Build aset frontend dan jalankan server lokal:**

```bash
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser untuk mulai belajar.

## Pengujian & Kualitas Kode

Pastikan database `belajarsql_testing` dan `belajarsql_sandbox_testing` sudah tersedia (konfigurasi di `phpunit.xml`).

- **Menjalankan seluruh test suite PHPUnit (Unit, Feature, dan verifikasi 25 solusi kurikulum):**

```bash
php artisan test
```

- **Memeriksa standar gaya kode dengan Laravel Pint:**

```bash
php vendor/bin/pint --test
```

## Dokumentasi Desain & Deploy

- Panduan deploy gratis (Render + Aiven MySQL 8): [`docs/DEPLOY_RENDER_AIVEN.md`](docs/DEPLOY_RENDER_AIVEN.md)
- Spesifikasi arsitektur & produk: [`docs/superpowers/specs/2026-12-24-belajarsql-design.md`](docs/superpowers/specs/2026-12-24-belajarsql-design.md)
- Spesifikasi sistem desain & aksesibilitas UI: [`DESIGN.md`](DESIGN.md)
