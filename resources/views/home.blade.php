@extends('layouts.app')

@section('title', 'BelajarSQL: Belajar MySQL 8 Interaktif Berbahasa Indonesia')

@section('content')
@php
    $totalModules = $stats['totalModules'] ?? $modules->count();
    $totalLessons = $stats['totalLessons'] ?? $modules->sum(fn ($m) => $m->lessons->count());
    $totalExercises = $stats['totalExercises'] ?? 25;
    $completedCount = $stats['completedExercises'] ?? count($completedExerciseIds ?? []);
    $completedLookup = array_flip($completedExerciseIds ?? []);
    $pct = $totalExercises > 0 ? min(100, (int) round(($completedCount / $totalExercises) * 100)) : 0;

    $firstLessonUrl = $nextLessonUrl ?? null;
    if (!$firstLessonUrl && $modules->isNotEmpty() && $modules->first()->lessons->isNotEmpty()) {
        $firstLessonUrl = route('learn.show', [
            'module' => $modules->first()->slug,
            'lesson' => $modules->first()->lessons->first()->slug,
        ]);
    }
    $firstLessonUrl = $firstLessonUrl ?? route('exercises.index');

    $heroQuery = "SELECT c.name AS kategori,\n       COUNT(p.id) AS jumlah_produk,\n       ROUND(AVG(p.price)) AS rata_harga\nFROM categories c\nJOIN products p ON p.category_id = c.id\nGROUP BY c.id, c.name\nORDER BY jumlah_produk DESC, rata_harga DESC\nLIMIT 3;";

    $levelGroups = [
        'dasar' => [
            'label' => 'Tingkat Dasar',
            'range' => 'Modul 01 sampai 03',
            'summary' => 'Mengambil data, menyaring baris, mengurutkan hasil, fungsi teks dan tanggal, serta agregasi.',
        ],
        'menengah' => [
            'label' => 'Tingkat Menengah',
            'range' => 'Modul 04 sampai 05',
            'summary' => 'Menghubungkan banyak tabel dengan JOIN, subquery, CTE, dan window functions.',
        ],
        'mahir' => [
            'label' => 'Tingkat Mahir',
            'range' => 'Modul 06 sampai 07',
            'summary' => 'Manipulasi data DML dalam transaksi terisolasi, desain constraint, INDEX, dan membaca EXPLAIN.',
        ],
    ];

    $advancedTagsBySlug = [
        'manipulasi-data-dml' => ['DML Rollback', 'Transaksi Aman'],
        'desain-skema-dan-performa' => ['Constraint & EXPLAIN', 'Index B-Tree'],
    ];

    $tokoKitaTables = [
        [
            'name' => 'categories',
            'desc' => 'Kategori produk (Elektronik, Buku, Aksesori, Kopi & Minuman, Alat Tulis)',
            'rel' => 'Direferensikan oleh products.category_id',
        ],
        [
            'name' => 'customers',
            'desc' => 'Data pelanggan, kota (termasuk nilai NULL), dan tier keanggotaan',
            'rel' => 'Direferensikan oleh orders.customer_id, reviews.customer_id',
        ],
        [
            'name' => 'products',
            'desc' => 'Katalog produk, harga, stok, status aktif, dan kategori',
            'rel' => 'category_id -> categories.id',
        ],
        [
            'name' => 'orders',
            'desc' => 'Pesanan lintas 2024 sampai 2026 dengan index idx_orders_order_date',
            'rel' => 'customer_id -> customers.id',
        ],
        [
            'name' => 'order_items',
            'desc' => 'Detail barang, jumlah pembelian, dan harga satuan per pesanan',
            'rel' => 'order_id -> orders.id, product_id -> products.id',
        ],
        [
            'name' => 'reviews',
            'desc' => 'Rating dan ulasan pelanggan terhadap produk (sebagian komentar NULL)',
            'rel' => 'product_id -> products.id, customer_id -> customers.id',
        ],
    ];
@endphp

{{-- Hero Editorial Asimetris --}}
<section class="border-b border-[var(--border-subtle)] bg-[var(--bg-surface)]">
    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 lg:py-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
            <div class="lg:col-span-7 flex flex-col gap-5">
                <h1 class="hero-title text-[var(--text-primary)]">
                    Belajar MySQL 8 lewat query nyata, bukan hafalan sintaks.
                </h1>
                <p class="text-base sm:text-[1.0625rem] leading-relaxed text-[var(--text-secondary)] max-w-[58ch]">
                    BelajarSQL menyediakan {{ $totalModules }} modul, {{ $totalLessons }} materi, dan {{ $totalExercises }} latihan interaktif di atas sandbox MySQL 8 asli menggunakan 6 tabel studi kasus <strong>TokoKita</strong>. Tulis query langsung dari browser, periksa hasilnya otomatis, dan mulai belajar tanpa wajib membuat akun.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ $firstLessonUrl }}" data-home-resume-cta class="btn btn-primary">
                        <span data-home-resume-label>Mulai Modul 1</span>
                    </a>
                    <a href="{{ route('playground.index') }}" class="btn btn-secondary">
                        Buka SQL Playground
                    </a>
                    <a href="{{ route('exercises.index') }}" class="btn btn-ghost">
                        Lihat {{ $totalExercises }} Latihan
                    </a>
                </div>

                <dl class="grid grid-cols-3 gap-4 pt-4 border-t border-[var(--border-subtle)] max-w-[480px]">
                    <div>
                        <dt class="text-xs text-[var(--text-muted)]">Kurikulum</dt>
                        <dd class="font-display text-lg font-bold tabular-nums text-[var(--text-primary)]">{{ $totalModules }} modul</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--text-muted)]">Latihan Dinilai</dt>
                        <dd class="font-display text-lg font-bold tabular-nums text-[var(--text-primary)]">{{ $totalExercises }} soal</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--text-muted)]">Dialek Sandbox</dt>
                        <dd class="font-mono text-base font-semibold text-[var(--text-primary)]">MySQL 8</dd>
                    </div>
                </dl>
            </div>

            {{-- Real TokoKita Workbench Preview --}}
            <div class="lg:col-span-5">
                <div class="rounded-[var(--radius-lg)] border border-[var(--border-subtle)] bg-[var(--bg-canvas)] overflow-hidden">
                    <div class="flex items-center justify-between gap-2 px-3.5 py-2.5 bg-[var(--editor-header)] text-[var(--editor-text)] border-b border-[var(--editor-border)]">
                        <span class="font-mono text-xs font-semibold">Sandbox MySQL 8: TokoKita</span>
                        <span class="font-mono text-[11px] text-[var(--editor-muted)]">6 tabel relasional</span>
                    </div>
                    <pre class="p-3.5 bg-[var(--editor-bg)] text-[var(--editor-text)] font-mono text-xs sm:text-[13px] leading-relaxed overflow-x-auto"><code data-static-sql-highlight>{{ $heroQuery }}</code></pre>
                    <div class="border-t border-[var(--border-subtle)] bg-[var(--bg-surface)]">
                        <div class="px-3.5 py-1.5 lg:py-2 bg-[var(--bg-subtle)] border-b border-[var(--border-subtle)] flex items-center justify-between gap-2 text-xs text-[var(--text-muted)]">
                            <span>Hasil asli dataset TokoKita</span>
                            <a
                                href="{{ route('playground.index', ['q' => $heroQuery]) }}"
                                class="inline-flex items-center min-h-[44px] lg:min-h-[28px] px-1 font-semibold text-[var(--accent-text)] hover:underline"
                            >
                                Jalankan di Playground
                            </a>
                        </div>
                        <div class="table-scroll">
                            <table class="result-table">
                                <thead>
                                    <tr>
                                        <th scope="col">kategori</th>
                                        <th scope="col">jumlah_produk</th>
                                        <th scope="col">rata_harga</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Elektronik</td>
                                        <td class="cell-num">4</td>
                                        <td class="cell-num">717500</td>
                                    </tr>
                                    <tr>
                                        <td>Aksesori</td>
                                        <td class="cell-num">4</td>
                                        <td class="cell-num">228750</td>
                                    </tr>
                                    <tr>
                                        <td>Buku</td>
                                        <td class="cell-num">4</td>
                                        <td class="cell-num">193750</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Pita Progres Nyata --}}
<section class="max-w-[1200px] w-full mx-auto px-4 sm:px-6 lg:px-8 pt-8" data-progress-total="{{ $totalExercises }}">
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-2">
                <p class="text-sm font-semibold text-[var(--text-primary)]">
                    Progres Anda:
                    <span class="tabular-nums text-[var(--accent-text)]" data-progress-count>{{ $completedCount }}</span>
                    dari <span class="tabular-nums">{{ $totalExercises }}</span> latihan selesai
                </p>
                <span class="font-mono text-xs font-semibold tabular-nums text-[var(--text-muted)]" data-progress-percent>{{ $pct }}%</span>
            </div>
            <div class="h-2 w-full rounded-full bg-[var(--bg-subtle)] overflow-hidden border border-[var(--border-subtle)]">
                <div
                    data-progress-bar
                    role="progressbar"
                    aria-label="Persentase penyelesaian latihan BelajarSQL"
                    aria-valuemin="0"
                    aria-valuemax="{{ $totalExercises }}"
                    aria-valuenow="{{ $completedCount }}"
                    class="h-full bg-[var(--accent)] transition-[width] duration-150 ease-out"
                    style="width: {{ $pct }}%"
                ></div>
            </div>
        </div>

        <div class="text-xs text-[var(--text-secondary)] md:max-w-[300px] md:border-l md:border-[var(--border-subtle)] md:pl-4 leading-relaxed">
            @auth
                Progres latihan tersimpan permanen di akun <strong>{{ auth()->user()->name }}</strong>.
            @else
                Progres tersimpan di browser ini.
                <a href="{{ route('register') }}" class="font-semibold text-[var(--accent-text)] underline underline-offset-2">Buat akun</a>
                atau
                <a href="{{ route('login') }}" class="font-semibold text-[var(--accent-text)] underline underline-offset-2">masuk</a>
                untuk menyinkronkan ke perangkat lain.
            @endauth
        </div>
    </div>
</section>

{{-- Roadmap 7 Modul --}}
<section id="kurikulum" class="max-w-[1200px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-8">
        <div>
            <h2 class="section-title">Roadmap Kurikulum</h2>
            <p class="mt-1 text-sm text-[var(--text-secondary)] max-w-[60ch]">
                Materi disusun berurutan dari query dasar hingga analisis performa query di MySQL 8. Pilih modul mana pun sesuai kebutuhan belajar Anda.
            </p>
        </div>
        <a href="{{ route('exercises.index') }}" class="btn btn-secondary btn-compact self-start sm:self-auto">
            Buka Katalog Latihan
        </a>
    </div>

    <div class="flex flex-col gap-12">
        @foreach($levelGroups as $levelKey => $meta)
            @php
                $groupModules = $modules->where('level', $levelKey)->sortBy('order_index')->values();
            @endphp
            @if($groupModules->isNotEmpty())
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-1.5 pb-3 mb-5 border-b border-[var(--border-subtle)]">
                        <div class="flex flex-wrap items-baseline gap-2.5">
                            <h3 class="font-display text-base sm:text-lg font-bold text-[var(--text-primary)]">
                                {{ $meta['label'] }}
                            </h3>
                            <span class="font-mono text-xs text-[var(--text-muted)]">{{ $meta['range'] }}</span>
                        </div>
                        <p class="text-xs sm:text-sm text-[var(--text-secondary)]">{{ $meta['summary'] }}</p>
                    </div>

                    @if($levelKey === 'dasar')
                        {{-- Tingkat Dasar: Structured full-width editorial syllabus ledger --}}
                        <div class="rounded-[var(--radius-lg)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] divide-y divide-[var(--border-subtle)] overflow-hidden">
                            @foreach($groupModules as $mod)
                                @php
                                    $modExIds = $mod->lessons->flatMap(fn ($l) => $l->exercises->pluck('id'))->values()->all();
                                    $modDone = collect($modExIds)->filter(fn ($id) => isset($completedLookup[$id]))->count();
                                    $firstLes = $mod->lessons->first();
                                    $modUrl = $firstLes
                                        ? route('learn.show', ['module' => $mod->slug, 'lesson' => $firstLes->slug])
                                        : route('exercises.index');
                                @endphp
                                <article class="p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-start">
                                    <div class="lg:col-span-4 flex flex-col gap-2">
                                        <div class="flex items-center justify-between lg:justify-start gap-3">
                                            <span class="font-mono text-xl font-bold tabular-nums text-[var(--text-primary)] tracking-tight">
                                                {{ str_pad((string) $mod->order_index, 2, '0', STR_PAD_LEFT) }}
                                            </span>
                                            <span
                                                class="badge {{ count($modExIds) > 0 && $modDone === count($modExIds) ? 'badge-success' : 'badge-neutral' }} tabular-nums"
                                                data-module-exercise-ids="{{ implode(',', $modExIds) }}"
                                            >
                                                {{ $modDone }}/{{ count($modExIds) }} selesai
                                            </span>
                                        </div>
                                        <h4 class="font-display text-[1.0625rem] font-bold text-[var(--text-primary)] leading-snug">
                                            {{ $mod->title }}
                                        </h4>
                                        <p class="text-sm text-[var(--text-secondary)] leading-relaxed">
                                            {{ $mod->description }}
                                        </p>
                                    </div>

                                    <ul class="lg:col-span-6 divide-y divide-[var(--border-subtle)] border-t border-[var(--border-subtle)] lg:border-t-0 pt-2 lg:pt-0">
                                        @foreach($mod->lessons as $les)
                                            @php
                                                $lesExIds = $les->exercises->pluck('id')->values()->all();
                                                $lesDone = collect($lesExIds)->filter(fn ($id) => isset($completedLookup[$id]))->count();
                                                $lesAllDone = count($lesExIds) > 0 && $lesDone === count($lesExIds);
                                            @endphp
                                            <li data-lesson-exercise-ids="{{ implode(',', $lesExIds) }}">
                                                <a
                                                    href="{{ route('learn.show', ['module' => $mod->slug, 'lesson' => $les->slug]) }}"
                                                    class="flex items-center justify-between gap-3 min-h-[44px] lg:min-h-[40px] py-1.5 px-2 -mx-2 rounded-[var(--radius-sm)] text-sm text-[var(--text-primary)] hover:bg-[var(--bg-subtle)] hover:text-[var(--accent-text)] transition-colors"
                                                >
                                                    <span class="min-w-0 leading-snug">
                                                        <span class="font-mono text-xs text-[var(--text-muted)] mr-1.5">{{ $mod->order_index }}.{{ $les->order_index }}</span>
                                                        {{ $les->title }}
                                                    </span>
                                                    @if(count($lesExIds) > 0)
                                                        <span data-lesson-done-marker class="{{ $lesAllDone ? 'badge badge-success tabular-nums' : 'text-xs tabular-nums text-[var(--text-muted)] shrink-0' }}">
                                                            {{ $lesAllDone ? 'Selesai' : $lesDone . '/' . count($lesExIds) }}
                                                        </span>
                                                    @endif
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>

                                    <div class="lg:col-span-2 flex lg:justify-end items-start pt-1 lg:pt-0">
                                        <a href="{{ $modUrl }}" class="btn btn-secondary btn-compact w-full lg:w-auto">
                                            Buka Modul {{ $mod->order_index }}
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @elseif($levelKey === 'menengah')
                        {{-- Tingkat Menengah: 2-column balanced cards with subtle mineral header band --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            @foreach($groupModules as $mod)
                                @php
                                    $modExIds = $mod->lessons->flatMap(fn ($l) => $l->exercises->pluck('id'))->values()->all();
                                    $modDone = collect($modExIds)->filter(fn ($id) => isset($completedLookup[$id]))->count();
                                    $modAllDone = count($modExIds) > 0 && $modDone === count($modExIds);
                                    $firstLes = $mod->lessons->first();
                                    $modUrl = $firstLes
                                        ? route('learn.show', ['module' => $mod->slug, 'lesson' => $firstLes->slug])
                                        : route('exercises.index');
                                @endphp
                                <article class="rounded-[var(--radius-lg)] border border-[var(--border-subtle)] {{ $modAllDone ? 'border-t-2 border-t-[var(--accent)]' : '' }} bg-[var(--bg-surface)] overflow-hidden flex flex-col justify-between">
                                    <div class="px-5 py-4 bg-[var(--bg-subtle)] border-b border-[var(--border-subtle)]">
                                        <div class="flex items-center justify-between gap-2 mb-2">
                                            <span class="font-mono text-xs font-bold tabular-nums text-[var(--text-secondary)]">
                                                Modul {{ str_pad((string) $mod->order_index, 2, '0', STR_PAD_LEFT) }}
                                            </span>
                                            <span
                                                class="badge {{ $modAllDone ? 'badge-success' : 'badge-neutral' }} tabular-nums"
                                                data-module-exercise-ids="{{ implode(',', $modExIds) }}"
                                            >
                                                {{ $modDone }}/{{ count($modExIds) }} selesai
                                            </span>
                                        </div>
                                        <h4 class="font-display text-[1.0625rem] font-bold text-[var(--text-primary)] leading-snug">
                                            {{ $mod->title }}
                                        </h4>
                                        <p class="mt-1.5 text-sm text-[var(--text-secondary)] leading-relaxed">
                                            {{ $mod->description }}
                                        </p>
                                    </div>

                                    <div class="p-5 flex-1 flex flex-col justify-between gap-4">
                                        <ul class="divide-y divide-[var(--border-subtle)]">
                                            @foreach($mod->lessons as $les)
                                                @php
                                                    $lesExIds = $les->exercises->pluck('id')->values()->all();
                                                    $lesDone = collect($lesExIds)->filter(fn ($id) => isset($completedLookup[$id]))->count();
                                                    $lesAllDone = count($lesExIds) > 0 && $lesDone === count($lesExIds);
                                                @endphp
                                                <li data-lesson-exercise-ids="{{ implode(',', $lesExIds) }}">
                                                    <a
                                                        href="{{ route('learn.show', ['module' => $mod->slug, 'lesson' => $les->slug]) }}"
                                                        class="flex items-center justify-between gap-2 min-h-[44px] lg:min-h-[40px] py-1.5 px-2 -mx-2 rounded-[var(--radius-sm)] text-sm text-[var(--text-primary)] hover:bg-[var(--bg-subtle)] hover:text-[var(--accent-text)] transition-colors"
                                                    >
                                                        <span class="min-w-0 leading-snug">
                                                            <span class="font-mono text-xs text-[var(--text-muted)] mr-1.5">{{ $mod->order_index }}.{{ $les->order_index }}</span>
                                                            {{ $les->title }}
                                                        </span>
                                                        @if(count($lesExIds) > 0)
                                                            <span data-lesson-done-marker class="{{ $lesAllDone ? 'badge badge-success tabular-nums' : 'text-xs tabular-nums text-[var(--text-muted)] shrink-0' }}">
                                                                {{ $lesAllDone ? 'Selesai' : $lesDone . '/' . count($lesExIds) }}
                                                            </span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>

                                        <div class="pt-1">
                                            <a href="{{ $modUrl }}" class="btn btn-secondary btn-compact w-full">
                                                Buka Modul {{ $mod->order_index }}
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        {{-- Tingkat Mahir: 2-column structured cards with concise topic tags --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            @foreach($groupModules as $mod)
                                @php
                                    $modExIds = $mod->lessons->flatMap(fn ($l) => $l->exercises->pluck('id'))->values()->all();
                                    $modDone = collect($modExIds)->filter(fn ($id) => isset($completedLookup[$id]))->count();
                                    $modAllDone = count($modExIds) > 0 && $modDone === count($modExIds);
                                    $firstLes = $mod->lessons->first();
                                    $modUrl = $firstLes
                                        ? route('learn.show', ['module' => $mod->slug, 'lesson' => $firstLes->slug])
                                        : route('exercises.index');
                                    $topicTags = $advancedTagsBySlug[$mod->slug] ?? [];
                                @endphp
                                <article class="rounded-[var(--radius-lg)] border border-[var(--border-subtle)] {{ $modAllDone ? 'border-t-2 border-t-[var(--accent)]' : '' }} bg-[var(--bg-surface)] p-5 flex flex-col justify-between gap-4">
                                    <div>
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-xs font-bold tabular-nums text-[var(--text-secondary)]">
                                                    Modul {{ str_pad((string) $mod->order_index, 2, '0', STR_PAD_LEFT) }}
                                                </span>
                                                @foreach($topicTags as $tag)
                                                    <span class="badge badge-neutral font-mono">{{ $tag }}</span>
                                                @endforeach
                                            </div>
                                            <span
                                                class="badge {{ $modAllDone ? 'badge-success' : 'badge-neutral' }} tabular-nums"
                                                data-module-exercise-ids="{{ implode(',', $modExIds) }}"
                                            >
                                                {{ $modDone }}/{{ count($modExIds) }} selesai
                                            </span>
                                        </div>

                                        <h4 class="font-display text-[1.0625rem] font-bold text-[var(--text-primary)] leading-snug">
                                            {{ $mod->title }}
                                        </h4>
                                        <p class="mt-1.5 text-sm text-[var(--text-secondary)] leading-relaxed">
                                            {{ $mod->description }}
                                        </p>

                                        <ul class="mt-4 pt-3 border-t border-[var(--border-subtle)] divide-y divide-[var(--border-subtle)]">
                                            @foreach($mod->lessons as $les)
                                                @php
                                                    $lesExIds = $les->exercises->pluck('id')->values()->all();
                                                    $lesDone = collect($lesExIds)->filter(fn ($id) => isset($completedLookup[$id]))->count();
                                                    $lesAllDone = count($lesExIds) > 0 && $lesDone === count($lesExIds);
                                                @endphp
                                                <li data-lesson-exercise-ids="{{ implode(',', $lesExIds) }}">
                                                    <a
                                                        href="{{ route('learn.show', ['module' => $mod->slug, 'lesson' => $les->slug]) }}"
                                                        class="flex items-center justify-between gap-2 min-h-[44px] lg:min-h-[40px] py-1.5 px-2 -mx-2 rounded-[var(--radius-sm)] text-sm text-[var(--text-primary)] hover:bg-[var(--bg-subtle)] hover:text-[var(--accent-text)] transition-colors"
                                                    >
                                                        <span class="min-w-0 leading-snug">
                                                            <span class="font-mono text-xs text-[var(--text-muted)] mr-1.5">{{ $mod->order_index }}.{{ $les->order_index }}</span>
                                                            {{ $les->title }}
                                                        </span>
                                                        @if(count($lesExIds) > 0)
                                                            <span data-lesson-done-marker class="{{ $lesAllDone ? 'badge badge-success tabular-nums' : 'text-xs tabular-nums text-[var(--text-muted)] shrink-0' }}">
                                                                {{ $lesAllDone ? 'Selesai' : $lesDone . '/' . count($lesExIds) }}
                                                            </span>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>

                                    <div class="pt-1">
                                        <a href="{{ $modUrl }}" class="btn btn-secondary btn-compact w-full">
                                            Buka Modul {{ $mod->order_index }}
                                        </a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        @endforeach
    </div>
</section>

{{-- Pita Dataset TokoKita & Akses Cepat --}}
<section class="border-t border-[var(--border-subtle)] bg-[var(--bg-surface)]">
    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <div class="lg:col-span-5 flex flex-col gap-3">
                <h2 class="section-title">Satu skema TokoKita dari Modul 1 sampai 7</h2>
                <p class="text-sm text-[var(--text-secondary)] leading-relaxed">
                    Seluruh latihan dan Playground memakai dataset e-commerce mini <strong>TokoKita</strong> yang terdiri dari 6 tabel saling terhubung. Setiap eksekusi berjalan dalam transaksi MySQL yang dibatalkan otomatis (rollback), sehingga eksperimen <code>INSERT</code>, <code>UPDATE</code>, dan <code>DELETE</code> tidak pernah merusak data latihan berikutnya.
                </p>
                <div class="flex flex-wrap gap-3 pt-2">
                    <a href="{{ route('playground.index') }}" class="btn btn-primary btn-compact">Lihat Skema di Playground</a>
                    <a href="{{ route('exercises.index') }}" class="btn btn-secondary btn-compact">Jelajahi {{ $totalExercises }} Latihan</a>
                </div>
            </div>

            <div class="lg:col-span-7">
                <div class="rounded-[var(--radius-lg)] border border-[var(--border-subtle)] overflow-hidden">
                    <div class="table-scroll">
                        <table class="result-table">
                            <thead>
                                <tr>
                                    <th scope="col">Tabel</th>
                                    <th scope="col">Peran dalam Kurikulum</th>
                                    <th scope="col">Relasi Kunci</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tokoKitaTables as $tbl)
                                    <tr>
                                        <td class="font-mono font-semibold text-[var(--accent-text)]">{{ $tbl['name'] }}</td>
                                        <td class="!whitespace-normal text-[var(--text-secondary)]">{{ $tbl['desc'] }}</td>
                                        <td class="font-mono text-xs !whitespace-normal text-[var(--text-primary)]">{{ $tbl['rel'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
