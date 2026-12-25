@extends('layouts.app')

@section('title', 'Katalog Latihan SQL | BelajarSQL')

@section('content')
@php
    $completedLookup = array_flip($completedExerciseIds ?? []);
    $initialModule = $filters['module'] ?? '';
    $initialDifficulty = $filters['difficulty'] ?? '';
    $initialStatus = $filters['status'] ?? '';

    $typeLabels = [
        'read' => ['label' => 'SELECT', 'class' => 'badge-neutral'],
        'dml' => ['label' => 'DML', 'class' => 'badge-warn'],
        'explain' => ['label' => 'EXPLAIN', 'class' => 'badge-info'],
        'quiz' => ['label' => 'Kuis', 'class' => 'badge-accent'],
    ];

    $diffLabels = [
        'mudah' => ['label' => 'Mudah', 'class' => 'badge-success'],
        'sedang' => ['label' => 'Sedang', 'class' => 'badge-warn'],
        'sulit' => ['label' => 'Sulit', 'class' => 'badge-error'],
    ];
@endphp

<div
    class="max-w-[1200px] w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10"
    data-exercise-catalog
    data-progress-total="{{ $exercises->count() }}"
    data-initial-difficulty="{{ $initialDifficulty }}"
    data-initial-status="{{ $initialStatus }}"
>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b border-[var(--border-subtle)]">
        <div>
            <h1 class="page-title">Katalog Latihan SQL</h1>
            <p class="mt-1.5 text-sm text-[var(--text-secondary)] max-w-[60ch]">
                {{ $exercises->count() }} latihan terverifikasi otomatis mencakup <code>SELECT</code>, agregasi, <code>JOIN</code>, CTE, DML rollback, desain skema, dan optimasi <code>EXPLAIN</code>.
            </p>
        </div>

        <div class="rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] px-4 py-2.5 text-sm shrink-0">
            Progres:
            <strong class="tabular-nums text-[var(--accent-text)]" data-progress-count>{{ count($completedExerciseIds ?? []) }}</strong>
            <span class="text-[var(--text-muted)] tabular-nums">/ {{ $exercises->count() }} selesai</span>
        </div>
    </div>

    {{-- Filter Bar (Real interactive filtering, R-26) --}}
    <section aria-label="Filter katalog latihan" class="mt-6 rounded-[var(--radius-lg)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-4">
                <label for="filter-module" class="block text-xs font-semibold text-[var(--text-primary)] mb-1.5">
                    Modul
                </label>
                <select id="filter-module" data-filter-module class="form-input text-sm">
                    <option value="">Semua Modul ({{ $modules->count() }})</option>
                    @foreach($modules as $mod)
                        <option value="{{ $mod->slug }}" @selected($initialModule === $mod->slug)>
                            {{ str_pad((string) $mod->order_index, 2, '0', STR_PAD_LEFT) }}. {{ $mod->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-4">
                <p class="text-xs font-semibold text-[var(--text-primary)] mb-1.5">Tingkat Kesulitan</p>
                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter tingkat kesulitan">
                    <button type="button" data-filter-difficulty="" aria-pressed="{{ $initialDifficulty === '' ? 'true' : 'false' }}" class="filter-btn">Semua</button>
                    <button type="button" data-filter-difficulty="mudah" aria-pressed="{{ $initialDifficulty === 'mudah' ? 'true' : 'false' }}" class="filter-btn">Mudah</button>
                    <button type="button" data-filter-difficulty="sedang" aria-pressed="{{ $initialDifficulty === 'sedang' ? 'true' : 'false' }}" class="filter-btn">Sedang</button>
                    <button type="button" data-filter-difficulty="sulit" aria-pressed="{{ $initialDifficulty === 'sulit' ? 'true' : 'false' }}" class="filter-btn">Sulit</button>
                </div>
            </div>

            <div class="md:col-span-4">
                <p class="text-xs font-semibold text-[var(--text-primary)] mb-1.5">Status</p>
                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter status selesai">
                    <button type="button" data-filter-status="" aria-pressed="{{ $initialStatus === '' ? 'true' : 'false' }}" class="filter-btn">Semua</button>
                    <button type="button" data-filter-status="pending" aria-pressed="{{ $initialStatus === 'pending' ? 'true' : 'false' }}" class="filter-btn">Belum Selesai</button>
                    <button type="button" data-filter-status="completed" aria-pressed="{{ $initialStatus === 'completed' ? 'true' : 'false' }}" class="filter-btn">Selesai</button>
                </div>
            </div>
        </div>

        <div class="mt-3 pt-3 border-t border-[var(--border-subtle)] flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--text-muted)]">
            <p>
                Menampilkan <strong class="tabular-nums text-[var(--text-primary)]" data-filter-count>{{ $exercises->count() }}</strong> dari <span class="tabular-nums">{{ $exercises->count() }}</span> latihan
            </p>
            <button type="button" data-filter-reset class="inline-flex items-center min-h-[44px] px-2 lg:min-h-[32px] font-semibold text-[var(--accent-text)] hover:underline">
                Reset Filter
            </button>
        </div>
    </section>

    {{-- Desktop Column Header --}}
    <div class="hidden lg:grid lg:grid-cols-[52px_minmax(0,1fr)_200px_84px_88px_88px_108px] gap-3 items-center px-4 py-2.5 mt-6 text-xs font-semibold text-[var(--text-muted)] border-b border-[var(--border-subtle)]">
        <span>#</span>
        <span>Judul Latihan &amp; Materi</span>
        <span>Modul</span>
        <span>Tipe</span>
        <span>Kesulitan</span>
        <span>Status</span>
        <span class="text-right">Aksi</span>
    </div>

    {{-- Exercise Rows (Single DOM source, reflows from card stack on mobile to grid rows on desktop) --}}
    <div class="mt-3 lg:mt-0 flex flex-col gap-3 lg:gap-0 lg:divide-y lg:divide-[var(--border-subtle)] lg:border lg:border-t-0 lg:border-[var(--border-subtle)] lg:rounded-b-[var(--radius-lg)] lg:bg-[var(--bg-surface)]">
        @foreach($exercises as $idx => $ex)
            @php
                $les = $ex->lesson;
                $mod = $les?->module;
                $isDone = isset($completedLookup[$ex->id]);
                $tMeta = $typeLabels[$ex->type] ?? ['label' => strtoupper($ex->type), 'class' => 'badge-neutral'];
                $dMeta = $diffLabels[$ex->difficulty] ?? ['label' => ucfirst($ex->difficulty), 'class' => 'badge-neutral'];
                $exUrl = ($mod && $les)
                    ? route('learn.show', ['module' => $mod->slug, 'lesson' => $les->slug, 'latihan' => $ex->slug])
                    : route('home');
            @endphp
            <article
                data-exercise-item
                data-exercise-status-id="{{ $ex->id }}"
                data-module-slug="{{ $mod?->slug ?? '' }}"
                data-difficulty="{{ $ex->difficulty }}"
                data-completed="{{ $isDone ? '1' : '0' }}"
                class="rounded-[var(--radius-lg)] lg:rounded-none border border-[var(--border-subtle)] lg:border-0 bg-[var(--bg-surface)] p-4 lg:px-4 lg:py-3 grid grid-cols-1 lg:grid-cols-[52px_minmax(0,1fr)_200px_84px_88px_88px_108px] gap-2.5 lg:gap-3 lg:items-center hover:bg-[var(--bg-canvas)] transition-colors"
            >
                <div class="flex items-center justify-between lg:block">
                    <span class="font-mono text-xs font-semibold tabular-nums text-[var(--text-muted)]">
                        {{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}
                    </span>
                    <div class="flex items-center gap-1.5 lg:hidden">
                        <span class="badge {{ $tMeta['class'] }} font-mono">{{ $tMeta['label'] }}</span>
                        <span class="badge {{ $dMeta['class'] }}">{{ $dMeta['label'] }}</span>
                    </div>
                </div>

                <div class="min-w-0">
                    <a href="{{ $exUrl }}" class="font-display text-sm font-bold text-[var(--text-primary)] hover:text-[var(--accent-text)] hover:underline">
                        {{ $ex->title }}
                    </a>
                    @if($les)
                        <p class="text-xs text-[var(--text-muted)] mt-0.5 truncate">
                            Materi {{ $mod?->order_index }}.{{ $les->order_index }}: {{ $les->title }}
                        </p>
                    @endif
                </div>

                <div class="text-xs text-[var(--text-secondary)] truncate">
                    @if($mod)
                        <span class="font-mono text-[var(--text-muted)]">{{ str_pad((string) $mod->order_index, 2, '0', STR_PAD_LEFT) }}</span>
                        {{ $mod->title }}
                    @endif
                </div>

                <div class="hidden lg:block">
                    <span class="badge {{ $tMeta['class'] }} font-mono">{{ $tMeta['label'] }}</span>
                </div>

                <div class="hidden lg:block">
                    <span class="badge {{ $dMeta['class'] }}">{{ $dMeta['label'] }}</span>
                </div>

                <div class="flex items-center justify-between lg:block">
                    <span data-status-badge class="badge {{ $isDone ? 'badge-success' : 'badge-neutral' }}">
                        {{ $isDone ? 'Selesai' : 'Belum' }}
                    </span>
                </div>

                <div class="lg:text-right pt-1 lg:pt-0">
                    <a href="{{ $exUrl }}" class="btn btn-secondary btn-compact w-full lg:w-auto">
                        <span data-action-label>{{ $isDone ? 'Ulangi' : 'Kerjakan' }}</span>
                    </a>
                </div>
            </article>
        @endforeach
    </div>

    {{-- Empty Filter State (R-27) --}}
    <div
        data-filter-empty
        hidden
        class="mt-6 rounded-[var(--radius-lg)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-8 text-center"
    >
        <p class="font-display text-base font-bold text-[var(--text-primary)]">
            Tidak ada latihan yang cocok dengan filter ini.
        </p>
        <p class="mt-1 text-sm text-[var(--text-secondary)]">
            Ubah pilihan modul, tingkat kesulitan, atau status penyelesaian untuk menampilkan latihan kembali.
        </p>
        <button type="button" data-filter-reset class="btn btn-primary btn-compact mt-4">
            Reset Semua Filter
        </button>
    </div>
</div>
@endsection
