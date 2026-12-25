# Anti-Slop Audit 001 Follow-up: BelajarSQL (Verifikasi QA & Delivery Gate)

- **Tanggal:** 2026-12-25
- **Laporan awal:** `anti-slop/audit-001-2026-12-25.md`
- **Verifikator:** `qa-auditor`
- **Hasil akhir:** **14/14 temuan `[FIXED]`**, **95/95 PHPUnit test lulus (693 assertions)**, **0 error konsol/network/overflow**, **17/17 klik interaktif `PASS`**, **Delivery Gate: `PASS`**.

---

## Ringkasan Pengujian Otomatis & Build

| Pemeriksaan | Perintah / Bukti | Hasil |
| :--- | :--- | :--- |
| Seed kurikulum | `php artisan db:seed --force` | PASS (195 ms) |
| Build aset Vite | `npm run build` (`app-C1p40oFV.css`, `app-D36VNpTw.js`) | PASS (0 warning Lightning CSS) |
| Format kode PHP | `php vendor/bin/pint --test` | PASS |
| Suite tes penuh | `php artisan test` | PASS (95 tests, 693 assertions, 11.1s) |
| CSS `.font-display` | `public/build/assets/app-C1p40oFV.css` | PASS (`.font-display{font-family:var(--font-display)}` ada, `0` match `font-\[var`) |
| Em / En dash (`U+2014` / `U+2013`) | `resources/`, `database/data/curriculum.json`, `DESIGN.md`, HTML render | PASS (`0` / `0`) |
| Kebocoran kunci jawaban | `resources/views/` & HTML render (`solution_sql`, `correct_option`) | PASS (`0` temuan) |
| A11y `<button>` dalam `<summary>` | `resources/` & HTML render seluruh 8 rute | PASS (`0` temuan) |
| Kontras WCAG (`contrast-check.py`) | 24 pasangan warna utama & syntax token | PASS (21/21 teks >= 4.5:1; 3/3 border `#6B7D8A` >= 3.78:1 non-text UI) |
| Multi-viewport Playwright Chrome | `1280x900`, `768x1024`, `390x844` pada 8 rute | PASS (`0` console error, `0` page error, `0` HTTP >= 400, `0` overflow) |
| Mobile tap targets (`390x844`) | Toggle/insert/kolom Schema Explorer, `.sub-tab`, nav modul, pill soal, footer, `Reset Filter` | PASS (`0` target `< 44px` setelah perbaikan `min-w-[44px]`) |

---

## Status Verifikasi Temuan 1 sampai 14

### HIGH (Hard Gate)

1. **`[FIXED]` `R-17`, `R-38`, `C-5`: Hero Beranda sesuai data asli TokoKita + deep link `/playground?q=...`**
   - Bukti: Hero menampilkan `Elektronik | 4 | 717500`, `Aksesori | 4 | 228750`, `Buku | 4 | 193750` (angka lama `649000`/`171250`/`126667` hilang). Klik `Jalankan di Playground` membuka `/playground?q=...` dengan 238 karakter query terisi; menjalankan query langsung di sandbox MySQL 8 menghasilkan baris identik.

2. **`[FIXED]` `R-39`, `R-32`: `<button>` bersarang di dalam `<summary>` pada Schema Explorer**
   - Bukti: `0` elemen `summary button` pada seluruh rute. Tombol toggle (`aria-expanded`, `aria-controls="schema-cols-<tabel>"`) terpisah dari tombol `Sisipkan`. Toggle klik dan keyboard `Enter` terverifikasi (`true` -> `false`).

3. **`[FIXED]` `R-03`: Target sentuh mobile (`390x844`) `>= 44x44px`**
   - Bukti: Putaran QA pertama menemukan tombol kolom `id` berukuran `22.4x44px` pada mobile; `@ui-polish` menambahkan `min-w-[44px] lg:min-w-0` di `resources/views/partials/schema-explorer.blade.php` dan `resources/js/workbench.js`. Verifikasi ulang Playwright mencatat `0` pelanggaran tap target pada seluruh rute yang diuji.

4. **`[FIXED]` `R-26`, `R-27`: Alur belajar pemula di halaman Belajar (Materi -> Soal -> Editor)**
   - Bukti: Membuka `/belajar/fondasi-select/mengenal-select-distinct-alias` memuat `example_sql` runnable (`SELECT name AS nama_produk, price AS harga FROM products LIMIT 5;`) dengan context bar `Contoh Materi`. Menekan `Jalankan` langsung berhasil tanpa error sintaks. Tombol primer `Kerjakan Latihan Materi Ini (2 Soal)` memindahkan tab ke `#tab-soal` (`aria-selected="true"`), mengubah context bar menjadi `Latihan Aktif`, dan memuat `starter_sql`.

### MEDIUM (Purpose-Gate)

5. **`[FIXED]` `R-06`: Utilitas `font-display` dan font `Plus Jakarta Sans`**
   - Bukti: Computed `font-family` pada span wordmark `BelajarSQL` memuat `"Plus Jakarta Sans", system-ui, ...`. Di putaran QA pertama, Tailwind v4 masih memancarkan kelas lama `.font-\[var\(--font-display\)\]` dari `anti-slop/audit-001-2026-12-25.md`; setelah ditambahkan `@source not '../../anti-slop';` di `resources/css/app.css`, `public/build/assets/app-C1p40oFV.css` bersih (`hasDisplay=True`, `hasBroken=False`, `0` warning Lightning CSS).

6. **`[FIXED]` `R-14`, `R-01`: Diferensiasi visual Roadmap Beranda antar tingkat**
   - Bukti: Terverifikasi di tangkapan layar penuh Beranda (`tealTopCount: 0`). Tingkat Dasar tampil sebagai daftar silabus editorial penuh lebar (`divide-y`), Tingkat Menengah sebagai grid 2 kolom ber-header `--bg-subtle`, dan Tingkat Mahir sebagai grid 2 kolom dengan tag topik (`DML Rollback`, `Transaksi Aman`, `Constraint & EXPLAIN`, `Index B-Tree`).

7. **`[FIXED]` `R-12`, `R-14`, `R-31`: Penyederhanaan kotak bertingkat (flat-first)**
   - Bukti: Panel samping Playground, Schema Explorer, dan navigasi modul memakai satu kontainer berbingkai tipis dengan pemisah `divide-y` tanpa tumpukan kartu 3 lapis (terlihat pada `playground-desktop.png` dan `workbench-desktop.png`).

8. **`[FIXED]` `R-06`, `R-31`: Syntax highlighting blok SQL materi & tombol `Coba di Editor`**
   - Bukti: Pada materi `1.1`, terdeteksi `3` blok `<pre>`, `14` span token highlight, dan `3` tombol `Coba di Editor`. Mengklik tombol pertama memuat `SELECT name, price FROM products;` langsung ke SQL Editor.

### LOW (Quality Locks, Struktur Kurikulum & Kejelasan Materi Pemula)

9. **`[FIXED]` `R-05`, `C-3`: Urutan modul berurutan `01 -> 07`**
   - Bukti: `database/data/curriculum.json` & DOM `#kurikulum` berurutan exact: `01:dasar, 02:dasar, 03:dasar, 04:menengah, 05:menengah, 06:mahir, 07:mahir`.

10. **`[FIXED]` `C-1`, `C-3`, `antislop-copywriting`: Modul 1 & 2 ramah pemula**
    - Bukti: `curriculum.json` memuat data awal nyata (`Keyboard Mekanikal TKL` 13x, `Nadia Kusuma` 10x, `Buku Catatan Dot Grid A5` 9x), bagian `Cara Membaca Query Ini` (13x lintas kurikulum), dan `Kesalahan yang Sering Terjadi` (19x lintas kurikulum).

11. **`[FIXED]` `C-1`, `C-3`, `antislop-copywriting`: Modul 3 & 4 (`GROUP BY`, `HAVING`, `INNER JOIN` vs `LEFT JOIN`)**
    - Bukti: `COUNT(comment)` hadir (`2x`), penjelasan `Raka Pratama` (`3x`) dan `Sinta Dewi` (`3x`) terverifikasi langsung pada DOM `/belajar/relasi-dan-join/left-join-dan-is-null`.

12. **`[FIXED]` `C-1`, `C-3`, `antislop-copywriting`: Modul 5, 6, & 7 (`Subquery`, `CTE`, `Window Functions`, `DML`, `INDEX` & `EXPLAIN`)**
    - Bukti: `curriculum.json` memuat `284444` (`2x`), `ringkasan_belanja` (`16x`), `1612000` (`1x`), `ROW_NUMBER()` (`12x`), `leftmost prefix` (`3x`), `sargable` (`3x`), dan `idx_orders_order_date` (`8x`).

13. **`[FIXED]` `C-3`, `R-20`: Peta relasi `FK -> tabel.kolom` & `IDX`**
    - Bukti: Backend `SchemaInspectorService` mengembalikan `references` untuk 6 FK dan `references: null` untuk index regular (`MUL`). UI menampilkan `Peta Relasi TokoKita`, `FK -> categories.id` pada `products`, `FK -> customers.id` + `IDX` pada `orders`, dan kolom `Relasi Kunci` pada tabel dataset Beranda.

14. **`[FIXED]` `antislop-copywriting`: Pembersihan gaya kalimat AI**
    - Bukti: Pemeriksaan regex pada seluruh `content_markdown` di `curriculum.json` mencatat `0` pola inline-header list (`- **Judul:** ...`) dan `0` em/en dash (`U+2014`/`U+2013`).

### Perbaikan Tambahan dari Re-Verifikasi QA (`#31` -> `#32`)

- `resources/css/app.css`: ditambahkan `@source not '../../anti-slop';` agar CSS produksi bebas kelas stale dari markdown audit.
- `resources/views/partials/schema-explorer.blade.php` & `resources/js/workbench.js`: ditambahkan `min-w-[44px] lg:min-w-0` pada tombol kolom.
- `resources/views/learn/show.blade.php`: duplikasi prefix `Modul 01: Modul 1: Fondasi & Mengambil Data` diperbaiki menjadi `Modul 1: Fondasi & Mengambil Data` (terverifikasi pada `workbench-desktop.png`).

---

## Bukti Click-Through Interaktif (`R-35`, 17/17 PASS)

| # | Kontrol / Aksi | Hasil yang Diamati | Status |
| :--- | :--- | :--- | :--- |
| 1 | Hero `Jalankan di Playground` | Navigasi ke `/playground?q=SELECT...` dengan 238 karakter terisi | PASS |
| 2 | Playground `Jalankan Query` (query Hero) | Hasil DB asli cocok baris Hero (`Elektronik 4 717500`, `Aksesori 4 228750`, `Buku 4 193750`) | PASS |
| 3 | Playground `Unduh CSV` | Mengunduh file `belajarsql-hasil.csv` | PASS |
| 4 | Playground Schema toggle `products` | `aria-expanded=true`, tampil `FK -> categories.id` & `IDX` pada `price` | PASS |
| 5 | Playground Schema toggle `orders` | Tampil `FK -> customers.id` & `IDX` pada `order_date` | PASS |
| 6 | Schema toggle keyboard `Enter` | Kolom `products` menutup (`aria-expanded=false`) | PASS |
| 7 | Schema tombol `Sisipkan` (`products`) | Teks `products` tersisip ke SQL Editor | PASS |
| 8 | Workbench `Jalankan` awal (`example_sql`) | Query berjalan bersih tanpa error sintaks | PASS |
| 9 | Materi tombol `Coba di Editor` | Memuat `SELECT name, price FROM products;` ke SQL Editor | PASS |
| 10 | Workbench `Kerjakan Latihan Materi Ini (2 Soal)` | `#tab-soal` aktif, context bar `Latihan Aktif`, `starter_sql` termuat | PASS |
| 11 | Workbench `Buka Petunjuk` | Label berubah menjadi `Buka Petunjuk (1/3)` | PASS |
| 12 | Workbench Tab `Skema` -> toggle `products` | Tampil `FK -> categories.id` & `IDX` | PASS |
| 13 | `/latihan` filter `Sulit` | Penghitung berubah menjadi `Menampilkan 4 dari 25` | PASS |
| 14 | `/latihan` empty-state `Reset Semua Filter` | Kembali ke `Menampilkan 25 dari 25` | PASS |
| 15 | Buka materi Modul 7 (`7.1`) | `<h1>`: `7.1 Merancang Tabel (CREATE TABLE, Tipe Data MySQL, Constraint)` | PASS |
| 16 | Buka materi Modul 4 (`LEFT JOIN`) | Memuat contoh `Raka Pratama` dan `Sinta Dewi` | PASS |
| 17 | Mobile `Menu` drawer + `Escape` (`390x844`) | `aria-expanded`: `true` -> `false` | PASS |

---

## Anti-Slop Delivery Gate (4 Blok Wajib)

### 1. Hard Gate
- **Status:** `PASS`
- **Bukti:** Seluruh temuan HIGH (#1 sampai #4) berstatus `[FIXED]`. Angka Hero cocok 100% dengan seed MySQL 8 TokoKita dan dapat dieksekusi langsung via deep link; tidak ada `<button>` dalam `<summary>`; seluruh kontrol mobile memenuhi `>= 44x44px`; alur awal Workbench memuat `example_sql` runnable dengan context bar jujur dan CTA ke `Soal`. Tidak ada kebocoran `solution_sql`/`correct_option`, `0` error konsol/network, `0` horizontal overflow di `390x844` dan `768x1024`.

### 2. Purpose-Gate
- **Status:** `PASS`
- **Bukti:** Seluruh temuan MEDIUM (#5 sampai #8) berstatus `[FIXED]`. Font `Plus Jakarta Sans` terkompilasi bersih via `.font-display` (0 kelas stale `font-[var(...)]`); Roadmap 7 modul memiliki hierarki visual berbeda antar tingkat tanpa strip teal berulang; kotak bertingkat disederhanakan menjadi kontainer `divide-y` datar; contoh SQL materi tersyntax-highlight dengan tombol `Coba di Editor` yang bekerja nyata.

### 3. Liveliness
- **Status:** `PASS`
- **Bukti:** Palet daylight mineral (`#F6F8F9` / `#FFFFFF`) dipadukan dengan konsol editor gelap (`#121A21`) dan satu aksen terarah Deep Verdigris Teal (`#0E6B64`). Seluruh 24 pasangan warna teruji WCAG (`contrast-check.py`), hierarki tipografi (`Plus Jakarta Sans` + `IBM Plex Sans` + `IBM Plex Mono`) konsisten, dan interaksi terasa responsif dengan transisi fungsional `120ms-160ms` serta dukungan keyboard penuh.

### 4. Craftsmanship & Quality Locks
- **Status:** `PASS`
- **Bukti:** Urutan modul tepat `01 -> 07` (`dasar`, `menengah`, `mahir`); 21 materi ramah pemula lengkap dengan analogi sehari-hari, tabel mini data awal/hasil, `Cara Membaca Query Ini`, dan `Kesalahan yang Sering Terjadi`; `Peta Relasi TokoKita`, `FK -> tabel.kolom`, dan `IDX` tampil jelas di UI dan API; `0` em/en dash; `0` pola inline-header list; `95/95` PHPUnit test dan `pint --test` lulus.
