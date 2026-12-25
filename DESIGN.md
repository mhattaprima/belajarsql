# BelajarSQL: UI/UX Design Specification

## 1. Design Read & Identity Direction

> Reading this as: technical editorial and interactive SQL workbench for Indonesian developers and students learning MySQL 8, in a daylight mineral-notebook plus dark-console aesthetic, dial `ENERGY 2 / RHYTHM 2 / MOTION 1`.

### Product Character
BelajarSQL adalah media belajar MySQL 8 berbahasa Indonesia dengan studi kasus tunggal **TokoKita** (6 tabel relasional, 7 modul, 21 materi, 25 latihan, dan SQL Playground). Pengalaman visualnya memadukan dua ruang kerja yang saling melengkapi:
1. **Ruang Baca Daylight (Mineral Canvas):** Permukaan terang bertekstur tenang untuk membaca materi, menelusuri skema relasional, dan memindai tabel hasil dengan kelelahan mata minimal.
2. **Panel Editor Gelap (Deep Slate Console):** Ruang tulis SQL yang menjadi jangkar fokus visual pada halaman belajar dan playground, meniru lingkungan kerja pengembang tanpa memaksa seluruh halaman menjadi gelap (R-21).

### Declared Dials
- **ENERGY 2 (Balanced):** Tegas, terstruktur, dan jelas teknisnya dengan satu aksen deep verdigris teal (`#0E6B64`). Bukan tampilan kaku tanpa identitas, bukan pula halaman promosi penuh kilau.
- **RHYTHM 2 (Consistent with deliberate breaks):** Beranda berganti ritme antara hero asimetris berpasangan dengan cuplikan nyata skema TokoKita, daftar kurikulum bernomor yang dikelompokkan per tingkat (`Dasar`, `Menengah`, `Mahir`), dan pita akses langsung ke katalog latihan serta playground. Pada halaman kerja (`/belajar/...`, `/playground`, `/latihan`), ritme dijaga rapat dan konsisten agar pembelajar fokus pada query dan tabel data.
- **MOTION 1 (Functional state transitions only):** Transisi pendek `120ms` sampai `160ms` (`ease-out`) hanya untuk pergantian tab, pembukaan drawer mobile, pembukaan petunjuk, dan kemunculan banner hasil. Tidak ada animasi melayang, memantul, atau berdenyut tanpa henti. Seluruh transisi tunduk pada `@media (prefers-reduced-motion: reduce)`.

### Identity Motif (One Specific Repeated Gesture)
- **Nomor Indeks Tabular + Garis Atas 2px:** Setiap modul diawali penanda indeks dua digit (`01` hingga `07`) dengan `font-variant-numeric: tabular-nums`. Tab aktif pada workbench dan status modul aktif menggunakan **garis atas 2px** (`border-top: 2px solid var(--accent)`) yang tegas, bukan garis samping dekoratif (colored left stripe).
- **Wordmark Tipografis (R-23):** Tanpa maskot atau ikon generik. Identitas berupa wordmark tipografis `Belajar` (Plus Jakarta Sans 700, `#111C24`, tight tracking) diikuti `SQL` (IBM Plex Mono 600, `#0E6B64`) di dalam bingkai sudut tajam `4px` bertinta `#E6F4F2`.

### One-Line Design Reasons (R-31)
- **Warna utama (Mineral Daylight + Deep Verdigris Teal):** Latar mineral terang memaksimalkan keterbacaan materi panjang bahasa Indonesia dan tabel angka, sementara satu aksen teal tua membedakan aksi utama tanpa melanggar batas palet R-29.
- **Panel editor gelap di ruang terang:** Kontras gelap pada editor SQL langsung mengarahkan mata ke area penulisan kode sebagai satu focal point utama halaman workbench.
- **Tipografi (`Plus Jakarta Sans` + `IBM Plex Sans` + `IBM Plex Mono`):** Plus Jakarta Sans (karya desainer Indonesia, Tokotype) memberi karakter tajuk yang akrab untuk bahasa Indonesia, sedangkan keluarga IBM Plex Sans dan Mono berbagi metrik x-height agar token SQL sebaris menyatu rapi dengan prosa dan kolom angka sejajar presisi.
- **Layout tanpa kotak bertingkat (flat-first):** Pengelompokan memakai garis tipis `1px` dan ruang kosong terstruktur; elevasi bayangan hanya dipakai pada komponen mengambang (drawer mobile, dropdown akun) sesuai R-12.
- **Ikonografi minimal:** Ikon SVG inline berketebalan `1.75px` hanya untuk fungsi konkret (jalankan, cek, reset, salin, panah chevron akordeon, tanda lulus/gagal, kunci primer/asing). Tidak memakai ikon dekoratif (sparkle, petir, roket, robot) atau emoji di UI (R-04).

---

## 2. Color System & Verified Contrast Matrix (R-25, R-29)

Palet aktif terdiri dari **netral mineral** (surface dan teks), **1 aksen utama** (Deep Verdigris Teal), dan **warna semantik status** yang hanya muncul untuk kondisi nyata (lulus, gagal, peringatan/hint, info/EXPLAIN).

### CSS Custom Properties (`:root`)

```css
:root {
  /* Daylight Mineral Surfaces */
  --bg-canvas: #F6F8F9;
  --bg-surface: #FFFFFF;
  --bg-subtle: #EDF2F4;
  --bg-muted: #E2E9ED;

  /* Daylight Borders */
  --border-subtle: #D2DCE2;
  --border-strong: #6B7D8A; /* >= 3.78:1 non-text contrast on all daylight surfaces */

  /* Daylight Ink */
  --text-primary: #111C24;
  --text-secondary: #3D4F5C;
  --text-muted: #526471;

  /* Single Deliberate Accent: Deep Verdigris Teal */
  --accent: #0E6B64;
  --accent-hover: #0A544E;
  --accent-soft: #E6F4F2;
  --accent-text: #0B5C56;
  --focus-ring: #0B5C56;

  /* Semantic Status (Real States Only) */
  --success-bg: #EAF6EE;
  --success-border: #2B7A4B;
  --success-text: #185A34;

  --error-bg: #FCEEEB;
  --error-border: #B8352A;
  --error-text: #9A2319;

  --warn-bg: #FDF5E2;
  --warn-border: #965A06;
  --warn-text: #784605;

  --info-bg: #EAF2FA;
  --info-border: #1F5D99;
  --info-text: #174B7D;

  /* Dark SQL Editor Surface */
  --editor-bg: #121A21;
  --editor-header: #1A252F;
  --editor-gutter-bg: #151F28;
  --editor-border: #324454;
  --editor-border-control: #6E8599;
  --editor-border-focus: #4FD1C5;
  --editor-text: #E8EFF4;
  --editor-gutter-text: #8BA0B0;
  --editor-muted: #9FB3C2;
  --editor-btn-primary-bg: #2DD4BF;
  --editor-btn-primary-hover: #5EEAD4;
  --editor-btn-primary-text: #081C1B;
  --editor-btn-secondary-bg: #263645;
  --editor-btn-secondary-hover: #314558;

  /* SQL Syntax Tokens (on --editor-bg #121A21) */
  --syn-keyword: #5EEAD4;
  --syn-function: #93C5FD;
  --syn-string: #FCD34D;
  --syn-number: #FDBA74;
  --syn-comment: #90A6B8;
  --syn-operator: #CBD5E1;

  /* Typography */
  --font-display: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
  --font-sans: 'IBM Plex Sans', system-ui, -apple-system, sans-serif;
  --font-mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Consolas, monospace;

  /* Radii (R-11 deliberate hierarchy, never uniform pills) */
  --radius-sm: 4px;   /* inline code, PK/FK badges, kbd hints */
  --radius-md: 6px;   /* buttons, inputs, tabs, select controls */
  --radius-lg: 10px;  /* panels, cards, editor frame, modals */

  /* Shadows (R-12 floating elevation only) */
  --shadow-popover: 0 8px 24px -6px rgba(17, 28, 36, 0.14), 0 2px 6px rgba(17, 28, 36, 0.06);
  --shadow-drawer: 0 16px 40px rgba(17, 28, 36, 0.22);
}
```

### Verified Contrast Audit (`contrast-check.py`, 57/57 PASS)

Seluruh pasangan warna di bawah telah diuji langsung menggunakan `python C:\Users\Hatta\.gemini\config\skills\antislop-human\contrast-check.py`.

#### Daylight Text & Surfaces (Minimum 4.5:1)
| Pair | Foreground | Background | Ratio | Verdict |
| :--- | :--- | :--- | :--- | :--- |
| `text-primary` on `bg-surface` | `#111C24` | `#FFFFFF` | 17.28:1 | PASS |
| `text-primary` on `bg-canvas` | `#111C24` | `#F6F8F9` | 16.22:1 | PASS |
| `text-primary` on `bg-subtle` | `#111C24` | `#EDF2F4` | 15.31:1 | PASS |
| `text-primary` on `bg-muted` | `#111C24` | `#E2E9ED` | 14.08:1 | PASS |
| `text-secondary` on `bg-surface` | `#3D4F5C` | `#FFFFFF` | 8.50:1 | PASS |
| `text-secondary` on `bg-canvas` | `#3D4F5C` | `#F6F8F9` | 7.98:1 | PASS |
| `text-secondary` on `bg-subtle` | `#3D4F5C` | `#EDF2F4` | 7.53:1 | PASS |
| `text-muted` on `bg-surface` | `#526471` | `#FFFFFF` | 6.14:1 | PASS |
| `text-muted` on `bg-canvas` | `#526471` | `#F6F8F9` | 5.76:1 | PASS |
| `text-muted` on `bg-subtle` | `#526471` | `#EDF2F4` | 5.44:1 | PASS |

#### Accent & Daylight Interactive Controls (Text >= 4.5:1, UI Boundary >= 3.0:1)
| Pair | Foreground | Background | Ratio | Requirement | Verdict |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Primary CTA text (`white` on `accent`) | `#FFFFFF` | `#0E6B64` | 6.35:1 | 4.5:1 | PASS |
| Primary CTA hover (`white` on `accent-hover`) | `#FFFFFF` | `#0A544E` | 8.78:1 | 4.5:1 | PASS |
| `accent` on `bg-surface` | `#0E6B64` | `#FFFFFF` | 6.35:1 | 4.5:1 | PASS |
| `accent` on `bg-canvas` | `#0E6B64` | `#F6F8F9` | 5.96:1 | 4.5:1 | PASS |
| `accent` on `accent-soft` | `#0E6B64` | `#E6F4F2` | 5.62:1 | 4.5:1 | PASS |
| `accent-text` on `bg-surface` | `#0B5C56` | `#FFFFFF` | 7.84:1 | 4.5:1 | PASS |
| `accent-text` on `bg-canvas` | `#0B5C56` | `#F6F8F9` | 7.36:1 | 4.5:1 | PASS |
| `accent-text` on `accent-soft` | `#0B5C56` | `#E6F4F2` | 6.94:1 | 4.5:1 | PASS |
| `accent-text` on `bg-subtle` | `#0B5C56` | `#EDF2F4` | 6.94:1 | 4.5:1 | PASS |
| `border-strong` on `bg-surface` | `#6B7D8A` | `#FFFFFF` | 4.26:1 | 3.0:1 | PASS |
| `border-strong` on `bg-canvas` | `#6B7D8A` | `#F6F8F9` | 4.00:1 | 3.0:1 | PASS |
| `border-strong` on `bg-subtle` | `#6B7D8A` | `#EDF2F4` | 3.78:1 | 3.0:1 | PASS |
| `focus-ring` on `bg-surface` | `#0B5C56` | `#FFFFFF` | 7.84:1 | 3.0:1 | PASS |
| `focus-ring` on `bg-canvas` | `#0B5C56` | `#F6F8F9` | 7.36:1 | 3.0:1 | PASS |

#### Semantic Status Tones (Text >= 4.5:1, Borders >= 3.0:1)
| Pair | Foreground | Background | Ratio | Requirement | Verdict |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `success-text` on `success-bg` | `#185A34` | `#EAF6EE` | 7.42:1 | 4.5:1 | PASS |
| `success-text` on `bg-surface` | `#185A34` | `#FFFFFF` | 8.23:1 | 4.5:1 | PASS |
| `white` on `success-text` (solid check) | `#FFFFFF` | `#185A34` | 8.23:1 | 4.5:1 | PASS |
| `success-border` on `success-bg` | `#2B7A4B` | `#EAF6EE` | 4.74:1 | 3.0:1 | PASS |
| `error-text` on `error-bg` | `#9A2319` | `#FCEEEB` | 7.06:1 | 4.5:1 | PASS |
| `error-text` on `bg-surface` | `#9A2319` | `#FFFFFF` | 7.99:1 | 4.5:1 | PASS |
| `white` on `error-text` (solid badge) | `#FFFFFF` | `#9A2319` | 7.99:1 | 4.5:1 | PASS |
| `error-border` on `error-bg` | `#B8352A` | `#FCEEEB` | 5.19:1 | 3.0:1 | PASS |
| `warn-text` on `warn-bg` | `#784605` | `#FDF5E2` | 7.22:1 | 4.5:1 | PASS |
| `warn-text` on `bg-surface` | `#784605` | `#FFFFFF` | 7.84:1 | 4.5:1 | PASS |
| `warn-border` on `warn-bg` | `#965A06` | `#FDF5E2` | 5.14:1 | 3.0:1 | PASS |
| `info-text` on `info-bg` | `#174B7D` | `#EAF2FA` | 7.94:1 | 4.5:1 | PASS |
| `info-text` on `bg-surface` | `#174B7D` | `#FFFFFF` | 8.98:1 | 4.5:1 | PASS |
| `info-border` on `info-bg` | `#1F5D99` | `#EAF2FA` | 6.02:1 | 3.0:1 | PASS |

#### Dark SQL Editor & Syntax Tokens (Text >= 4.5:1, Controls >= 3.0:1)
| Pair | Foreground | Background | Ratio | Requirement | Verdict |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `editor-text` on `editor-bg` | `#E8EFF4` | `#121A21` | 15.13:1 | 4.5:1 | PASS |
| `editor-text` on `editor-header` | `#E8EFF4` | `#1A252F` | 13.40:1 | 4.5:1 | PASS |
| `editor-gutter-text` on `editor-gutter-bg` | `#8BA0B0` | `#151F28` | 6.16:1 | 4.5:1 | PASS |
| `editor-muted` on `editor-header` | `#9FB3C2` | `#1A252F` | 7.19:1 | 4.5:1 | PASS |
| `editor-btn-primary-text` on `primary-bg` | `#081C1B` | `#2DD4BF` | 9.46:1 | 4.5:1 | PASS |
| `editor-btn-primary-text` on `primary-hover` | `#081C1B` | `#5EEAD4` | 11.91:1 | 4.5:1 | PASS |
| `editor-btn-primary-bg` on `editor-header` | `#2DD4BF` | `#1A252F` | 8.36:1 | 3.0:1 | PASS |
| `editor-text` on `secondary-bg` | `#E8EFF4` | `#263645` | 10.66:1 | 4.5:1 | PASS |
| `editor-text` on `secondary-hover` | `#E8EFF4` | `#314558` | 8.52:1 | 4.5:1 | PASS |
| `editor-border-control` on `editor-header` | `#6E8599` | `#1A252F` | 4.06:1 | 3.0:1 | PASS |
| `editor-border-focus` on `editor-bg` | `#4FD1C5` | `#121A21` | 9.42:1 | 3.0:1 | PASS |
| `editor-border-focus` on `editor-header` | `#4FD1C5` | `#1A252F` | 8.34:1 | 3.0:1 | PASS |
| `syn-keyword` on `editor-bg` | `#5EEAD4` | `#121A21` | 11.87:1 | 4.5:1 | PASS |
| `syn-function` on `editor-bg` | `#93C5FD` | `#121A21` | 9.74:1 | 4.5:1 | PASS |
| `syn-string` on `editor-bg` | `#FCD34D` | `#121A21` | 12.18:1 | 4.5:1 | PASS |
| `syn-number` on `editor-bg` | `#FDBA74` | `#121A21` | 10.42:1 | 4.5:1 | PASS |
| `syn-comment` on `editor-bg` | `#90A6B8` | `#121A21` | 6.97:1 | 4.5:1 | PASS |
| `syn-operator` on `editor-bg` | `#CBD5E1` | `#121A21` | 11.83:1 | 4.5:1 | PASS |

Aturan penggunaan warna:
- Tidak memakai gradient biru-ungu, glow neon, radial orb, atau backdrop blur bertumpuk (R-01, R-10, R-13).
- Aksen `#0E6B64` hanya digunakan pada tombol aksi primer, tautan aktif, penanda tab aktif, dan indikator progres nyata. Jangan mewarnai seluruh ikon, kartu, dan batas sekaligus.
- Setiap status semantik selalu disertai teks dan ikon (bukan warna saja), agar terbaca oleh pengguna buta warna dan mode forced-colors (R-39, C-4).

---

## 3. Typography & Spacing Scale

### Font Loading (Non-Blocking, R-40)
Muat `Plus Jakarta Sans` (600, 700, 800), `IBM Plex Sans` (400, 500, 600), dan `IBM Plex Mono` (400, 500, 600) dengan `<link rel="preconnect">` dan `display=swap`. Tanpa script pihak ketiga yang memblokir render di `<head>`.

### Fluid Type Scale (R-03, R-06)
| Role | Font Family | Size | Line Height | Weight | Tracking | Notes |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| Hero H1 (`/`) | Plus Jakarta Sans | `clamp(1.875rem, 3.6vw, 2.75rem)` (30px to 44px) | `1.14` | 800 | `-0.025em` | Satu `<h1>` per halaman, tanpa badge pil di atasnya |
| Page H1 (App pages) | Plus Jakarta Sans | `clamp(1.375rem, 2.4vw, 1.75rem)` (22px to 28px) | `1.22` | 700 | `-0.02em` | Kompak agar workbench langsung terlihat di atas lipatan |
| Section H2 | Plus Jakarta Sans | `clamp(1.1875rem, 1.8vw, 1.375rem)` (19px to 22px) | `1.30` | 700 | `-0.015em` | Sentence case, bukan uppercase wide-tracking |
| Card / Module H3 | Plus Jakarta Sans | `1.0625rem` (17px) | `1.35` | 700 | `-0.01em` | Didampingi nomor modul tabular `01`..`07` |
| Body / Prose | IBM Plex Sans | `0.9375rem` to `1rem` (15px mobile, 16px desktop) | `1.65` | 400 | `0` | Lebar baca maksimum `65ch` pada panel materi |
| UI Label / Control | IBM Plex Sans | `0.875rem` (14px) | `1.4` | 500 | `0` | Label form, tombol, tab, metadata |
| Small / Table Cell | IBM Plex Sans | `0.8125rem` (13px) | `1.45` | 400 | `0` | Gunakan `tabular-nums` untuk kolom angka & waktu `ms` |
| Inline Code | IBM Plex Mono | `0.875em` | `1.4` | 500 | `0` | Latar `#EDF2F4`, teks `#111C24`, padding `1px 5px`, radius `4px` |
| SQL Editor Code | IBM Plex Mono | `0.875rem` (14px) | `1.6` | 400 | `0` | Tinggi baris identik di `<textarea>`, highlight `<pre>`, dan gutter |

### Spacing Scale & Breakpoint Density
Gunakan basis `4px` (`4, 8, 12, 16, 20, 24, 32, 48, 64`).
- **Mobile (`< 640px`, diverifikasi di `390px`):** Padding halaman horizontal `16px`, jarak antar bagian beranda `40px`, padding kartu `16px`, jarak antar tombol minimal `8px`.
- **Tablet (`640px` sampai `1023px`, diverifikasi di `768px`):** Padding halaman horizontal `24px`, jarak antar bagian `48px`, grid modul 2 kolom saat ruang mencukupi.
- **Desktop (`>= 1024px`, diverifikasi di `1280px` & `1440px`):** Kontainer beranda/katalog `max-width: 1200px` dengan padding `32px`. Halaman workbench (`/belajar/...` dan `/playground`) memakai lebar penuh (`max-width: 1600px`, margin auto) agar split-pane editor dan tabel hasil leluasa.

---

## 4. Navigation Shell & Interaction Affordances (R-24, R-26, R-32, R-39)

### Global Top Bar (`56px` desktop, `56px` mobile, sticky dengan latar solid `#FFFFFF` + border bawah `1px solid #D2DCE2`)
Hanya memuat destinasi yang benar-benar ada:
1. **Kiri:** Wordmark `BelajarSQL` (`<a href="/">`).
2. **Tengah (Desktop `>= 768px`):**
   - `Kurikulum` (`href="/#kurikulum"` atau `/` saat di halaman lain)
   - `Latihan` (`href="/latihan"`)
   - `Playground` (`href="/playground"`)
   Status halaman aktif ditandai dengan teks `#0B5C56` font-weight `600` DAN garis bawah/atas `2px solid #0E6B64` (bukan sekadar warna).
3. **Kanan:**
   - **Tamu (belum login):** Indikator ringkas progres lokal (bila > 0, mis. `3/25 selesai`) + tombol sekunder `Masuk` (`href="/login"`) dan tombol primer ringkas `Daftar` (`href="/register"`).
   - **Pengguna login:** Tautan/dropdown nama pengguna dengan ringkasan `X/25 selesai` dan tombol form `POST /logout` bertuliskan `Keluar`.
4. **Mobile (`< 768px`):**
   - Wordmark di kiri + tombol berlabel jelas `Menu` (dengan ikon 3 garis `aria-hidden="true"`, target sentuh minimal `44x44px`, `aria-expanded`, `aria-controls="mobile-nav-drawer"`). Tidak memakai hamburger kosong tanpa label.
   - Membuka drawer navigasi dari kanan/atas dengan daftar `Kurikulum`, `Latihan`, `Playground`, serta blok akun (`Masuk`, `Daftar`, atau nama akun + `Keluar`). Menekan `Escape` atau mengklik backdrop menutup drawer dan mengembalikan fokus ke tombol `Menu`.

### Base Accessibility & Interaction Rules
- **Pointer Cursor Base Layer (R-39):** Ditulis sekali pada layer CSS dasar (`@layer base` setelah Tailwind preflight) agar `a[href]`, `button`, `summary`, `select`, `label[for]`, checkbox/radio, dan `[role="tab"]` memakai `cursor: pointer`, sedangkan `:disabled` dan `[aria-disabled="true"]` memakai `cursor: not-allowed`.
- **Focus Visible (R-32):** Tidak pernah menulis `outline: none` tanpa pengganti. Semua kontrol interaktif menggunakan `:focus-visible { outline: 2px solid var(--focus-ring); outline-offset: 2px; }` di ruang terang dan `var(--editor-border-focus)` (`#4FD1C5`) di panel editor gelap.
- **Skip Link:** `<a href="#main-content" class="skip-link">Langsung ke konten utama</a>` sebagai elemen pertama di `<body>`, muncul tegas saat fokus keyboard.
- **Landmarks & Heading Hierarchy:** Setiap dokumen memiliki `<html lang="id">`, `<title>` unik per halaman, satu `<h1>` tanpa melompati level heading, serta `<header>`, `<nav aria-label="Navigasi utama">`, `<main id="main-content" tabindex="-1">`, dan `<footer>`. Viewport meta tidak boleh memakai `user-scalable=no` atau `maximum-scale=1`.

---

## 5. Page-by-Page Layout Specifications

### Halaman 1: Beranda & Roadmap Kurikulum (`/`)

Tujuan halaman: memperlihatkan langsung apa yang dipelajari (MySQL 8 dengan dataset TokoKita), menunjukkan progres belajar pengguna secara jujur, dan mengantarkan pengguna ke modul atau latihan pertama dalam satu klik.

1. **Hero Editorial Asimetris (Desktop 12-col: 7 col teks kiri, 5 col panel preview dataset kanan; Mobile: 1 kolom stack):**
   - **Tanpa** pill eyebrow di atas `<h1>` (R-09).
   - `<h1>`: `Belajar MySQL 8 lewat query nyata, bukan hafalan sintaks.`
   - Paragraf ringkas (2 kalimat): menjelaskan bahwa seluruh 7 modul dan 25 latihan berjalan di atas sandbox MySQL 8 dengan 6 tabel studi kasus **TokoKita**, dan bisa langsung dicoba tanpa akun.
   - Dua CTA spesifik (R-15):
     - Primer (`#0E6B64`): `Mulai Modul 1` (atau `Lanjutkan Belajar` + nama materi terakhir jika progres sudah ada di `localStorage`/DB).
     - Sekunder (border `#6B7D8A`): `Buka SQL Playground`.
   - **Kanan (Cuplikan Skema & Query TokoKita Nyata):** Bukan terminal macOS palsu dengan 3 lampu lalu lintas (R-05). Berupa bingkai panel workbench mini nyata: header bertuliskan `Sandbox MySQL 8: TokoKita (6 tabel relasional)`, query `SELECT` nyata dengan pewarnaan sintaks editor, tautan langsung `Jalankan di Playground` yang mengirim query ke `/playground?q=...`, diikuti 3 baris hasil asli dari seed TokoKita (`Elektronik: 4 | 717500`, `Aksesori: 4 | 228750`, `Buku: 4 | 193750`) dengan angka tabular.
2. **Pita Progres Nyata (Hanya data asli dari DB atau `localStorage`):**
   - Satu bilah ringkas penuh lebar (`bg-surface`, border `1px solid #D2DCE2`): menampilkan `Progres Anda: X dari 25 latihan selesai`, progress bar horizontal (`role="progressbar"` dengan `aria-valuenow`), dan keterangan jujur untuk tamu: `Progres tersimpan di browser ini. Masuk atau buat akun agar tersinkronisasi di perangkat lain.`
   - Tidak ada kartu statistik palsu ("10.000+ siswa", "99.9% uptime") dan tidak ada bar logo "Dipercaya oleh" (R-17, R-18, R-36).
3. **Roadmap 7 Modul (`#kurikulum`):**
   - Dikelompokkan berdasarkan tingkat kurikulum nyata dari database:
     - **Tingkat Dasar** (Modul `01`, `02`, `03`)
     - **Tingkat Menengah** (Modul `04`, `05`)
     - **Tingkat Mahir** (Modul `06`, `07`)
   - **Komposisi non-seragam antar tingkat (R-05, R-14):** Setiap kelompok tingkat diawali header horizontal dengan nama tingkat, rentang modul, dan ringkasan topik, diikuti komposisi yang sengaja berbeda per tingkat tanpa garis aksen teal berulang di semua kartu:
     - **Tingkat Dasar (Modul 01 sampai 03):** Daftar silabus editorial penuh lebar dalam satu permukaan berbingkai tipis (`divide-y`) dengan indeks tabular kiri (`01`, `02`, `03`), daftar tautan materi langsung di tengah beserta penanda selesai, dan CTA `Buka Modul` di kanan.
     - **Tingkat Menengah (Modul 04 sampai 05):** Grid 2 kolom seimbang dengan pita header mineral lembut (`--bg-subtle`) dan batas `1px` bersih; garis atas aksen `2px` hanya muncul saat seluruh latihan modul selesai.
     - **Tingkat Mahir (Modul 06 sampai 07):** Grid 2 kolom terstruktur dilengkapi tag fokus topik ringkas (`DML Rollback`, `Transaksi Aman`, `Constraint & EXPLAIN`, `Index B-Tree`) dan hierarki tipografi yang jelas.
     - Mobile (`390px`): 1 kolom vertikal bersih dengan seluruh tautan materi memiliki target sentuh `min-height: 44px`.
4. **Pita Dataset TokoKita & Akses Cepat (Variasi ritme sebelum footer):**
   - 2 kolom asimetris (Desktop 5:7, Mobile 1 kolom): sisi kiri menjelaskan 6 tabel TokoKita dan cara kerja rollback otomatis sandbox; sisi kanan menampilkan ringkasan 6 tabel (`categories`, `customers`, `products`, `orders`, `order_items`, `reviews`) beserta peran dan kolom relasi kunci utamanya (`category_id -> categories.id`, `customer_id -> customers.id`, dst.) serta tautan `Lihat Skema di Playground` dan `Jelajahi 25 Latihan`.
5. **Footer Ringkas (Bukan template 4 kolom palsu, R-05):**
   - Satu baris terstruktur (stack di mobile): nama `BelajarSQL`, keterangan `Kurikulum & Sandbox MySQL 8 (Dataset TokoKita)`, serta 3 tautan nyata (`Kurikulum`, `Latihan`, `Playground`).

---

### Halaman 2: Halaman Belajar & Interactive SQL Workbench (`/belajar/{module}/{lesson}`)

Pekerjaan utama pengguna di layar ini: membaca konsep singkat, memahami soal dan skema tabel, menulis query MySQL, melihat hasil serta pesan penilaian, lalu lanjut ke latihan/materi berikutnya.

#### Desktop Layout (`>= 1280px`)
```text
+-----------------------------------------------------------------------+
| Top Bar: BelajarSQL   Kurikulum  Latihan  Playground    [Akun/Masuk]  |
+------------------+--------------------------+-------------------------+
| Sidebar Modul    | Panel Kiri (46%)         | Panel Kanan (54%)       |
| (260px, dapat    | [Tab: Materi | Soal |    | Atas: Dark SQL Editor   |
|  diciutkan via   |  Skema]                  |  Header: Mode + Tombol  |
|  tombol toggle)  |                          |  [Jalankan] [Periksa]   |
|                  | Konten aktif dengan      |  [Reset]                |
| 01 Fondasi       | scroll independen        |  Gutter + Code Area     |
|  > 1.1 SELECT    | (measure 65ch untuk      |  Footer: Shortcut hint  |
|    1.2 WHERE     |  teks materi)            +-------------------------+
|    1.3 Filter    |                          | Bawah: Hasil & Penilaian|
| 02 Urut & Fungsi |                          |  Banner Grader (Pass /  |
| ...              |                          |  Fail / Info Rollback)  |
| 07 Desain & Perf |                          |  Tabel Hasil / EXPLAIN  |
+------------------+--------------------------+-------------------------+
```
- **Tinggi workbench desktop (`>= 1024px`):** `calc(100dvh - 56px)` dengan overflow scroll independen di dalam masing-masing panel (sidebar, panel kiri, panel hasil kanan) sehingga tombol `Jalankan` dan `Periksa` selalu berada dalam jangkauan tanpa scroll halaman panjang.
- **Laptop Menengah (`1024px` sampai `1279px`):** Sidebar modul default tertutup dan dapat dibuka melalui tombol `Daftar Modul` (`aria-expanded`) sebagai overlay drawer agar split-pane kiri/kanan tetap lega (`45%` / `55%`).
- **Tablet & Mobile (`< 1024px`, termasuk `390px`):**
  - Tidak ada split-pane sempit bersebelahan.
  - Bilah sub-header kompak berisi tombol `Daftar Modul` (membuka drawer modul) + judul singkat materi + pemilih latihan (`Soal 1`, `Soal 2`, dst. bila materi memiliki lebih dari 1 latihan).
  - Pengalih tampilan sticky (`role="tablist"`): `Materi` | `Soal & Skema` | `Editor & Hasil` (atau `Materi` | `Kuis` untuk soal tipe `quiz`). Setiap tab memiliki target sentuh `min-height: 44px`.
  - Pada tab `Editor & Hasil`, ringkasan instruksi soal tetap tersedia melalui komponen `<details>` lipat (`Lihat ringkasan soal`) tepat di atas editor agar pengguna mobile tidak bolak-balik tab saat mengetik query.
  - Ruang bawah minimal `96px` disediakan di bawah form/editor agar keyboard virtual mobile tidak menutupi input aktif (R-03, `antislop-human`).

#### Detail Komponen Workbench
1. **Sidebar Modul & Materi (`<aside aria-label="Daftar modul dan materi">`):**
   - Dikelompokkan per modul (`01`..`07`) dengan akordeon `<details>` (modul aktif terbuka otomatis).
   - Materi aktif ditandai dengan latar `#E6F4F2`, teks `#0B5C56` font-weight `600`, dan indikator penanda status selesai (`1/1` atau tanda centang teks `Selesai`).
   - Tombol ciutkan/buka (`aria-expanded`) bekerja penuh di desktop dan kembali menjadi drawer ber-Escape + focus trap di mobile/tablet.
2. **Panel Kiri (ARIA Tablist dengan navigasi panah Kiri/Kanan):**
   - **Tab `Materi`:** Konten markdown terformat (heading, paragraf `65ch`, tabel perbandingan, blok contoh SQL bersyntax-highlight dengan header gelap `SQL` dan tombol `Coba di Editor` otomatis untuk snippet runnable), blok contoh utama materi, lalu tombol CTA primer `Kerjakan Latihan Materi Ini (N Soal)` yang mengaktifkan tab `Soal` dan memuat template latihan, didampingi tombol sekunder `Materi Sebelumnya` dan `Materi Berikutnya`.
   - **Tab `Soal`:**
     - Jika materi punya >1 latihan: pemilih pill/tab bernomor (`Latihan 1`, `Latihan 2`, ...) dengan ikon centang + teks status untuk latihan yang sudah lulus.
     - Header soal: judul soal, badge tipe nyata (`SELECT`, `DML`, `EXPLAIN`, atau `Kuis`), dan badge tingkat kesulitan (`Mudah`, `Sedang`, `Sulit`).
     - Prompt soal (markdown) + catatan mode khusus:
       - Jika `order_sensitive = true`: catatan `Urutan baris pada hasil harus sesuai permintaan soal.`
       - Jika `column_names_strict = true`: catatan `Nama kolom hasil (alias AS) wajib persis sesuai instruksi.`
       - Jika tipe `dml`: kotak info `#EAF2FA` bertuliskan `Query INSERT, UPDATE, atau DELETE dieksekusi di dalam transaksi sementara lalu dibatalkan otomatis.`
     - **Progressive Hints & Reveal Panel:**
       - Tombol `Buka Petunjuk (0/N)` yang membuka petunjuk satu per satu.
       - Tombol `Lihat Kunci Jawaban`: nonaktif secara default dengan teks penjelas `Terbuka setelah 2 kali percobaan atau seluruh petunjuk dibuka.` Setelah memenuhi syarat (atau latihan sudah lulus), tombol aktif dan memanggil `POST /api/v1/exercises/{id}/reveal` lalu menampilkan blok `solution_sql` (beserta tombol `Salin ke Editor`) dan `explanation_markdown`.
   - **Tab `Skema`:** Ringkasan `Peta Relasi TokoKita` diikuti Schema Explorer 6 tabel **TokoKita** dalam satu kontainer berpemisah `divide-y` (tanpa `<button>` bersarang di dalam `<summary>`). Setiap baris tabel memiliki dua tombol sejajar (`toggle` kolom dengan `aria-expanded` dan tombol `Sisipkan`), serta lencana kolom eksplisit (`PK`, `FK -> tabel.kolom`, `IDX`, `UQ`). Klik nama tabel atau kolom menyisipkan identifier tersebut ke posisi kursor di SQL editor dan menampilkan notifikasi sopan pada `aria-live="polite"`.
3. **Panel Kanan untuk Tipe `read`, `dml`, `explain`:**
   - **Editor Context Bar (di atas editor):** Menampilkan status konteks editor secara jujur (`Contoh Materi` saat membuka materi dari tab `Materi` dengan `example_sql` runnable, atau `Latihan Aktif: <judul soal>` saat tab `Soal` dibuka / halaman dibuka lewat `?latihan=`), dilengkapi tombol cepat `Lihat Soal` dan `Muat Contoh Materi`.
   - **Atas: Dark SQL Editor (`#121A21`):**
     - Toolbar (`#1A252F`): indikator mode sandbox (`MySQL 8 Sandbox`), tombol `Jalankan` (sekunder di toolbar gelap, shortcut `Ctrl+Enter`), tombol `Periksa Jawaban` (primer `#2DD4BF` teks `#081C1B`, shortcut `Ctrl+Shift+Enter`), dan tombol `Reset` (mengembalikan `starter_sql`).
     - Area kode: gutter nomor baris (`#151F28`) + editor berlapis (`<textarea>` transparan dengan caret terlihat `#E8EFF4` di atas `<pre aria-hidden="true">` pewarna sintaks, padding/font/line-height identik `14px / 1.6`).
     - Footer editor: petunjuk shortcut ringkas (`Ctrl+Enter Jalankan | Ctrl+Shift+Enter Periksa | Tab 2 spasi`) dan jumlah baris/karakter.
   - **Bawah: Panel Feedback & Tabel Hasil:**
     - **Grader Banner (`role="status"` atau `role="alert"`):**
       - Lulus (`#EAF6EE` / `#185A34`): ikon centang + judul `Jawaban benar`, pesan waktu eksekusi (`12 ms`), tombol `Lanjut ke Latihan Berikutnya`, dan blok penjelasan referensi (`explanation_markdown` + perbandingan `solution_sql`).
       - Belum tepat (`#FCEEEB` / `#9A2319`): ikon silang + judul spesifik sesuai `feedback_code` (`Jumlah baris belum sesuai`, `Jumlah kolom belum sesuai`, `Nama kolom belum sesuai`, `Urutan baris belum sesuai`, `Nilai data belum cocok`, `Rencana EXPLAIN belum memakai index`, atau `Query ditolak sandbox`), disertai pesan detail bahasa Indonesia dari backend.
       - Mode `dml` saat dry-run: banner info menampilkan jumlah baris terdampak (`affected_rows`) + catatan auto-rollback + tabel hasil `verification_sql`.
       - Mode `explain`: dua sub-tab hasil (`Hasil Query` | `Rencana EXPLAIN`) menampilkan tabel data sekaligus tabel kolom `EXPLAIN` (`table`, `type`, `possible_keys`, `key`, `Extra`) dengan sorotan jelas pada kolom `key` dan `type`.
     - **Tabel Hasil Query:**
       - Dibungkus `.table-scroll` (`overflow-x: auto; max-width: 100%`) agar tidak pernah membocorkan scroll horizontal ke halaman.
       - Header kolom lengket (`position: sticky; top: 0; background: #EDF2F4`), border tipis `#D2DCE2`, angka rata kanan dengan `tabular-nums`, nilai `NULL` tampil miring dalam lencana kecil `NULL` (`#526471` pada `#EDF2F4`).
       - Footer tabel: `Menampilkan X baris dalam Y ms` dan peringatan kuning lembut (`#FDF5E2` / `#784605`) bila `truncated === true` (`Hasil dibatasi maksimal 200 baris. Gunakan WHERE atau LIMIT untuk mempersempit hasil.`).
4. **Panel Kanan untuk Tipe `quiz` (Latihan 7.1 & 7.2):**
   - Mengganti editor SQL dengan panel pilihan ganda interaktif ber-fieldset `<fieldset><legend>`:
     - Daftar opsi `A`, `B`, `C`, `D` berupa radio card beraksesibilitas penuh (`<label>` membungkus `<input type="radio">`, target minimal `48px`, kontras border `#6B7D8A`, fokus jelas).
     - Tombol primer `Periksa Jawaban` (`POST /api/v1/exercises/{id}/submit`).
     - Setelah submit: banner lulus/gagal + `explanation_markdown` lengkap mengapa opsi tersebut benar dan opsi lain kurang tepat.

---

### Halaman 3: Katalog Latihan (`/latihan`)

Pekerjaan utama pengguna: menemukan latihan berdasarkan modul, tingkat kesulitan, atau status penyelesaian, lalu langsung membukanya.

- **Header Ringkas:** `<h1>Katalog Latihan SQL</h1>`, deskripsi 1 kalimat (`25 latihan interaktif mencakup SELECT, agregasi, JOIN, CTE, DML, hingga optimasi INDEX.`), serta ringkasan progres nyata `X dari 25 selesai`.
- **Filter Bar Interaktif (Real client/server filtering, bukan placebo control R-26):**
  - Dropdown `<select>` `Modul` (`Semua Modul`, `01`..`07`) dengan `<label for>` terlihat.
  - Grup filter tombol `Tingkat Kesulitan` (`Semua`, `Mudah`, `Sedang`, `Sulit`, `aria-pressed`).
  - Grup filter tombol `Status` (`Semua`, `Belum Selesai`, `Selesai`, `aria-pressed`).
  - Penghitung langsung: `Menampilkan X dari 25 latihan`.
- **Daftar Latihan (Reflow Responsif):**
  - **Desktop (`>= 1024px`):** Tabel terstruktur bersih dengan kolom yang membantu keputusan: `#` (tabular), `Judul Latihan & Materi`, `Modul`, `Tipe` (`SELECT`/`DML`/`EXPLAIN`/`Kuis`), `Kesulitan`, `Status` (`Selesai` / `Belum`), dan tautan aksi `Kerjakan` / `Ulangi`.
  - **Tablet & Mobile (`< 1024px`, `390px`):** Berubah menjadi daftar kartu baris vertikal satu kolom (bukan tabel yang terpotong), setiap kartu memiliki judul, baris metadata ringkas (modul, tipe, kesulitan), status selesai, dan tombol tautan penuh lebar (`min-height: 44px`).
- **Empty State Filter (R-27):** Jika kombinasi filter menghasilkan 0 latihan, tampilkan kotak pesan `Tidak ada latihan yang cocok dengan filter yang dipilih.` + tombol `Reset Semua Filter` yang benar-benar mengembalikan semua filter ke `Semua`.

---

### Halaman 4: SQL Playground (`/playground`)

Pekerjaan utama pengguna: bereksperimen bebas menjalankan query `SELECT`, `WITH`, `SHOW`, `DESCRIBE`, dan `EXPLAIN` pada 6 tabel **TokoKita**.

- **Desktop (`>= 1024px`):** Dua kolom:
  - **Kiri (`330px`):** Dua kontainer datar berbingkai tunggal (`divide-y`) tanpa kartu bertumpuk: daftar **Contoh Query Siap Pakai** dan **Schema Explorer** 6 tabel **TokoKita** (termasuk `Peta Relasi TokoKita`, lencana `PK` / `FK -> tabel.kolom` / `IDX` / `UQ`, dan tombol sisipkan sejajar tanpa tombol bersarang di dalam `<summary>`).
  - **Kanan (Flex 1):**
    - Baris header kompak: `<h1>SQL Playground</h1>` + keterangan `Mode baca saja (SELECT, WITH, SHOW, DESCRIBE, EXPLAIN). Maksimal 200 baris per eksekusi.`
    - Panel Dark SQL Editor (mendukung deep link `?q=...` dari Hero Beranda) dengan tombol `Jalankan Query` (`Ctrl+Enter`), `Bersihkan`, dan `Salin Query`.
    - Panel Hasil Query di bawahnya dengan tombol `Unduh CSV` (aktif hanya saat ada baris hasil, benar-benar menghasilkan dan mengunduh file `.csv` di browser, bukan toast kosong R-26).
- **Mobile (`< 1024px`, `390px`):**
  - Tab pengalih di atas: `Editor & Hasil` | `Skema TokoKita` | `Contoh Query`.
  - Mengklik contoh query atau nama tabel/kolom menyisipkan ke editor dan menawarkan/berpindah ke `Editor & Hasil` secara mulus.

---

### Halaman 5: Autentikasi Opsional (`/login` & `/register`)

Pekerjaan utama pengguna: masuk atau membuat akun agar progres latihan tersimpan di database dan tersinkronisasi dengan progres `localStorage` sebelumnya.

- **Layout:** Satu kolom terpusat (`max-width: 440px`, padding `24px` mobile / `32px` desktop) di atas `--bg-canvas` (`#F6F8F9`), kartu `--bg-surface` (`#FFFFFF`) berbingkai `1px solid #D2DCE2`, radius `10px`. Tanpa gambar stok dekoratif atau kolom kiri promosi palsu.
- **Informasi Sinkronisasi Jujur:**
  - Bila browser mendeteksi progres guest di `localStorage` (> 0 latihan), tampilkan catatan info `#EAF2FA`: `Terdapat X latihan selesai di browser ini. Progres tersebut akan digabungkan otomatis setelah Anda masuk.`
- **Form Fields (`/login` & `/register`):**
  - Setiap field punya `<label for>` terlihat jelas, border `#6B7D8A`, tinggi input minimal `44px`, `autocomplete` tepat (`name`, `email`, `current-password`, `new-password`).
  - Placeholder jujur (R-23, R-38): `Nama lengkap`, `nama@contoh.id`, `Minimal 8 karakter` (bukan `John Doe` atau `johndoe@example.com`).
  - Validasi error: ringkasan error atau pesan inline di bawah field dengan `aria-invalid="true"`, `aria-describedby`, dan `role="alert"` berwarna `#9A2319` + ikon peringatan.
  - Tombol submit lebar penuh (`min-height: 44px`, `#0E6B64`, teks `Masuk ke Akun` / `Buat Akun BelajarSQL`), ditambah tautan jelas antar halaman (`Belum punya akun? Daftar` / `Sudah punya akun? Masuk`) dan tautan kembali `Lanjut belajar tanpa akun`.

---

## 6. Interactive SQL Workbench Technical Contract (Vanilla JS)

### Layered Code Editor Architecture
Untuk menjaga ukuran aset ringan tanpa ketergantungan build berat sekaligus memastikan aksesibilitas 100% (screen reader, IME mobile, copy/paste bawaan OS):
- Struktur DOM: `.sql-editor-shell` berisi `.sql-gutter` (nomor baris sinkron) + `.sql-stage` berisi `<pre class="sql-highlight" aria-hidden="true"><code>...</code></pre>` di belakang `<textarea class="sql-input" spellcheck="false" autocomplete="off" autocapitalize="off" aria-label="Editor query SQL">` dengan `color: transparent; caret-color: #E8EFF4; background: transparent`.
- Kedua lapisan wajib berbagi properti tipografi identik (`font-family: var(--font-mono)`, `font-size: 14px`, `line-height: 1.6`, `padding: 12px 14px`, `tab-size: 2`, `white-space: pre`, `overflow-wrap: normal`).
- Tokenizer ringan Vanilla JS (HTML-escaped dulu sebelum membungkus `<span>`, bebas XSS) mewarnai: komentar `-- ...` / `/* ... */`, string `'...'`, kata kunci SQL MySQL, fungsi bawaan (`COUNT`, `SUM`, `AVG`, `MIN`, `MAX`, `CONCAT`, `YEAR`, `ROW_NUMBER`, dll.), angka, dan operator.
- Sinkronisasi scroll (`scrollTop` & `scrollLeft`) secara langsung saat event `input` dan `scroll`.

### Keyboard Shortcuts
| Shortcut | Scope | Action |
| :--- | :--- | :--- |
| `Ctrl+Enter` / `Cmd+Enter` | Di dalam SQL Editor | Jalankan query (`POST /api/v1/exercises/{id}/run` atau `/api/v1/playground/run`) |
| `Ctrl+Shift+Enter` / `Cmd+Shift+Enter` | Di dalam SQL Editor (halaman Belajar) | Periksa jawaban (`POST /api/v1/exercises/{id}/submit`) |
| `Tab` | Di dalam SQL Editor | Menyisipkan 2 spasi pada posisi kursor (atau indentasi baris terpilih) |
| `Shift+Tab` | Di dalam SQL Editor | Mengurangi hingga 2 spasi di awal baris |
| `Escape` | Di dalam SQL Editor / Drawer / Modal | Jika di drawer/modal: menutup dan mengembalikan fokus ke pemicu. Jika di editor: memindahkan fokus ke toolbar tombol `Jalankan` agar pengguna keyboard tidak terjebak (`No Keyboard Trap`, WCAG 2.1.2) |
| `ArrowLeft` / `ArrowRight` | Pada `role="tablist"` | Memindahkan fokus antar tab sesuai pola ARIA Tabs |

### Required UI States (R-27)
Setiap tampilan data wajib menangani seluruh state berikut dengan pesan penyebab + langkah berikutnya:
1. **Idle (belum dijalankan):** `Belum ada hasil. Tulis query SQL di atas, lalu tekan Jalankan (Ctrl+Enter).`
2. **Loading (sedang eksekusi):** Tombol `Jalankan`/`Periksa` masuk state `disabled` + label berubah `Menjalankan...` / `Memeriksa...` + status live region `Menjalankan query di sandbox MySQL...`.
3. **Empty result (0 baris):** `Query berhasil dijalankan dalam X ms, tetapi tidak mengembalikan baris. Periksa kembali syarat WHERE atau tabel yang dipilih.`
4. **Success (dengan baris):** Tabel hasil lengkap + metrik `X baris | Y ms` + peringatan `truncated` bila 200 baris tercapai.
5. **Error (SqlGuard, sintaks MySQL, atau gangguan jaringan):** Kotak `#FCEEEB` berbingkai `#B8352A` dengan judul penyebab (`Query ditolak oleh keamanan sandbox`, `Kesalahan sintaks MySQL`, atau `Gagal terhubung ke server`) dan pesan error spesifik serta saran langkah perbaikan.
6. **Schema Explorer loading/error:** Saat memuat `/api/v1/schema`, tampilkan baris placeholder bertuliskan `Memuat skema tabel TokoKita...`; jika gagal, tampilkan pesan error + tombol `Muat Ulang Skema`.

---

## 7. Bahasa Indonesia UX Microcopy Guidelines (R-02, R-15, R-16, R-36, R-38)

1. **Larangan Mutlak Em Dash (R-02):** Dilarang menggunakan karakter em dash (`U+2014`) maupun en dash (`U+2013`) di seluruh label UI, materi, prompt, petunjuk, pesan error, maupun tombol. Gunakan titik (`.`), koma (`,`), titik dua (`:`), atau tanda kurung `()`.
2. **Bahasa Langsung & Spesifik (R-16):** Hindari kata klise pemasaran seperti "Revolusioner", "Canggih", "Mulus", "Tanpa Batas", "Tingkatkan skill ke level berikutnya", "Perjalanan belajar", atau "Mulai sekarang juga". Tulis fakta konkret: jumlah modul, nama dialek (`MySQL 8`), nama dataset (`TokoKita`), dan hasil aksi.
3. **Istilah SQL Tetap Baku:** Jangan menerjemahkan kata kunci SQL atau istilah teknis yang sudah lazim (`SELECT`, `JOIN`, `GROUP BY`, `CTE`, `Window Functions`, `INDEX`, `EXPLAIN`, `Primary Key`, `Foreign Key`, `NULL`, `rollback`). Gunakan gaya `<code>` untuk nama tabel, kolom, dan kata kunci di dalam prosa.
4. **CTA Berorientasi Aksi (R-15):**
   - Gunakan: `Mulai Modul 1`, `Lanjutkan Materi`, `Buka SQL Playground`, `Jalankan Query`, `Periksa Jawaban`, `Buka Petunjuk`, `Lihat Kunci Jawaban`, `Reset Query`, `Unduh CSV`, `Masuk ke Akun`, `Buat Akun`.
   - Hindari: `Mulai Sekarang`, `Pelajari Lebih Lanjut`, `Jelajahi`, `Coba Gratis`.
5. **Kejujuran Konten (R-17, R-18, R-38):** Hanya tampilkan angka nyata dari database atau progres user (`7 modul`, `21 materi`, `25 latihan`, `6 tabel TokoKita`, `X/25 selesai`). Tidak ada testimoni fiktif, jumlah pengguna fiktif, atau klaim kepatuhan.
6. **Kalimat Aktif & Tanpa Emoji Dekoratif:** Tidak memakai emoji pada judul, tombol, daftar fitur, atau pesan status. Gunakan tanda baca dan struktur kalimat bahasa Indonesia yang lugas serta sopan.

---

## 8. Mobile 390px & Responsive Verification Checklist (R-03, R-35)

Sebelum Wave 2 dinyatakan selesai, setiap halaman (`/`, `/belajar/...`, `/latihan`, `/playground`, `/login`, `/register`) wajib lolos pemeriksaan pada lebar `390px`, `768px`, dan `1280px`/`1440px`:
- `document.documentElement.scrollWidth <= window.innerWidth` (nol horizontal overflow halaman).
- Tabel hasil query, blok kode panjang, dan `EXPLAIN` scroll secara internal di `.table-scroll` / `.code-scroll` tanpa melebarkan halaman.
- Semua tombol, tautan navigasi mobile, tab, radio card kuis, dan item daftar modul memiliki area sentuh minimal `44x44px` dengan celah minimal `8px`.
- Zoom browser 200% tidak memotong teks (tidak ada `overflow: hidden` yang memangkas label atau isi kartu).
- Seluruh alur interaktif bekerja penuh tanpa error konsol: jalankan query, periksa jawaban, buka petunjuk, ungkap kunci jawaban, klik skema untuk menyisipkan ke editor, filter katalog latihan, unduh CSV playground, buka/tutup drawer mobile dengan `Escape`, dan alur login/register/logout + sinkronisasi `localStorage`.
