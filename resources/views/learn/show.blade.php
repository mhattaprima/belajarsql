@extends('layouts.app')

@section('title', $lesson->title . ' | BelajarSQL')
@section('hide_footer', true)

@section('content')
@php
    $completedLookup = array_flip($completedExerciseIds ?? []);
    $isQuiz = $activeExercise && $activeExercise->type === 'quiz';
    $hints = $activeExercise ? ($activeExercise->hints_json ?? []) : [];
    $quizOptions = $activeExercise ? ($activeExercise->quiz_options_json ?? []) : [];
    $openExerciseTabFirst = request()->has('latihan') && $activeExercise;
    $startsInExampleMode = !$openExerciseTabFirst && $activeExercise && !$isQuiz && !empty($lesson->example_sql);

    $prevUrl = $prevLesson
        ? route('learn.show', ['module' => $prevLesson->module->slug ?? $module->slug, 'lesson' => $prevLesson->slug])
        : null;
    $nextLessonRoute = $nextLesson
        ? route('learn.show', ['module' => $nextLesson->module->slug ?? $module->slug, 'lesson' => $nextLesson->slug])
        : null;

    // Determine next step after passing active exercise
    $nextStepUrl = $nextLessonRoute ?? route('exercises.index');
    $nextStepLabel = $nextLessonRoute ? 'Lanjut ke Materi Berikutnya' : 'Lihat Semua Latihan';
    if ($activeExercise && $exercises->count() > 1) {
        $activeIdx = $exercises->search(fn ($ex) => $ex->id === $activeExercise->id);
        if ($activeIdx !== false && isset($exercises[$activeIdx + 1])) {
            $nextEx = $exercises[$activeIdx + 1];
            $nextStepUrl = route('learn.show', [
                'module' => $module->slug,
                'lesson' => $lesson->slug,
                'latihan' => $nextEx->slug,
            ]);
            $nextStepLabel = 'Lanjut ke Latihan Berikutnya';
        }
    }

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
    class="workbench-shell flex flex-col min-w-0 max-w-[1600px] w-full mx-auto"
    data-pane-scope
    data-current-lesson-title="{{ $module->order_index }}.{{ $lesson->order_index }} {{ $lesson->title }}"
    @if($activeExercise)
        data-exercise-workbench
        data-exercise-id="{{ $activeExercise->id }}"
        data-exercise-type="{{ $activeExercise->type }}"
        data-starter-sql="{{ $activeExercise->starter_sql ?? '' }}"
        data-example-sql="{{ $lesson->example_sql ?? '' }}"
        data-active-exercise-title="{{ $activeExercise->title }}"
        data-editor-mode="{{ $startsInExampleMode ? 'example' : 'exercise' }}"
        data-total-hints="{{ count($hints) }}"
        data-next-url="{{ $nextStepUrl }}"
        data-next-label="{{ $nextStepLabel }}"
    @endif
>
    {{-- Sub-header bar --}}
    <div class="shrink-0 bg-[var(--bg-surface)] border-b border-[var(--border-subtle)] px-3 sm:px-4 py-2 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <button
                type="button"
                data-drawer-trigger
                aria-expanded="false"
                aria-controls="lesson-module-drawer"
                class="xl:hidden btn btn-secondary btn-compact shrink-0"
            >
                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M3.5 5.5h13M3.5 10h9M3.5 14.5h13" stroke-linecap="round"/>
                </svg>
                <span>Daftar Modul</span>
            </button>

            <button
                type="button"
                data-sidebar-toggle
                aria-expanded="true"
                class="hidden xl:inline-flex btn btn-secondary btn-compact shrink-0"
            >
                <span data-sidebar-toggle-label>Sembunyikan Modul</span>
            </button>

            <div class="min-w-0">
                <p class="text-[11px] font-mono text-[var(--text-muted)] truncate">
                    {{ $module->title }}
                </p>
                <h1 class="font-display text-sm sm:text-base font-bold text-[var(--text-primary)] truncate">
                    {{ $module->order_index }}.{{ $lesson->order_index }} {{ $lesson->title }}
                </h1>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @if($prevUrl)
                <a href="{{ $prevUrl }}" class="btn btn-secondary btn-compact">Sebelumnya</a>
            @endif
            @if($nextLessonRoute)
                <a href="{{ $nextLessonRoute }}" class="btn btn-secondary btn-compact">Berikutnya</a>
            @endif
        </div>
    </div>

    {{-- Mobile View Switcher (< 1024px) --}}
    <div class="lg:hidden sticky top-14 z-20 bg-[var(--bg-surface)] border-b border-[var(--border-subtle)] px-3 py-2">
        <div role="tablist" aria-label="Tampilan workbench mobile" data-pane-switcher class="grid grid-cols-2 gap-2">
            <button
                type="button"
                role="tab"
                data-mobile-tab="learn"
                aria-selected="true"
                tabindex="0"
                class="wb-tab rounded-[var(--radius-md)] border border-[var(--border-subtle)]"
            >
                Materi &amp; Soal
            </button>
            <button
                type="button"
                role="tab"
                data-mobile-tab="editor"
                aria-selected="false"
                tabindex="-1"
                class="wb-tab rounded-[var(--radius-md)] border border-[var(--border-subtle)]"
            >
                {{ $isQuiz ? 'Jawab Kuis' : 'Editor & Hasil' }}
            </button>
        </div>
    </div>

    {{-- Main 3-Column / Split Workbench Area --}}
    <div class="flex-1 flex flex-col lg:flex-row min-h-0 min-w-0">
        {{-- Desktop Collapsible Module Sidebar --}}
        <aside
            data-desktop-sidebar
            aria-label="Navigasi kurikulum"
            class="hidden xl:block w-[272px] shrink-0 border-r border-[var(--border-subtle)] bg-[var(--bg-canvas)] overflow-y-auto p-3"
        >
            @include('partials.module-nav')
        </aside>

        {{-- Mobile / Tablet Module Drawer --}}
        <div id="lesson-module-drawer" hidden>
            <div class="drawer-backdrop" data-drawer-backdrop></div>
            <div class="drawer-panel left-0 p-4 flex flex-col gap-3" role="dialog" aria-modal="true" aria-label="Daftar modul dan materi">
                <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
                    <span class="font-display font-bold text-base text-[var(--text-primary)]">Daftar Modul</span>
                    <button type="button" data-drawer-close class="btn btn-secondary btn-compact">Tutup</button>
                </div>
                @include('partials.module-nav')
            </div>
        </div>

        {{-- Left Pane: Materi / Soal / Skema Tabs --}}
        <section
            data-mobile-pane="learn"
            aria-label="Materi, soal, dan skema tabel"
            class="w-full lg:w-[46%] xl:w-[44%] flex flex-col border-b lg:border-b-0 lg:border-r border-[var(--border-subtle)] bg-[var(--bg-surface)] min-w-0 lg:min-h-0"
        >
            <div role="tablist" aria-label="Panel materi dan latihan" data-tablist class="flex shrink-0 bg-[var(--bg-subtle)] border-b border-[var(--border-subtle)]">
                <button
                    type="button"
                    role="tab"
                    id="tab-materi"
                    aria-controls="panel-materi"
                    aria-selected="{{ $openExerciseTabFirst ? 'false' : 'true' }}"
                    tabindex="{{ $openExerciseTabFirst ? '-1' : '0' }}"
                    class="wb-tab flex-1"
                >
                    Materi
                </button>
                <button
                    type="button"
                    role="tab"
                    id="tab-soal"
                    aria-controls="panel-soal"
                    aria-selected="{{ $openExerciseTabFirst ? 'true' : 'false' }}"
                    tabindex="{{ $openExerciseTabFirst ? '0' : '-1' }}"
                    class="wb-tab flex-1"
                >
                    <span>Soal</span>
                    @if($exercises->count() > 0)
                        <span class="font-mono text-xs tabular-nums">({{ $exercises->count() }})</span>
                    @endif
                </button>
                <button
                    type="button"
                    role="tab"
                    id="tab-skema"
                    aria-controls="panel-skema"
                    aria-selected="false"
                    tabindex="-1"
                    class="wb-tab flex-1 border-r-0"
                >
                    Skema
                </button>
            </div>

            <div class="flex-1 lg:overflow-y-auto p-4 sm:p-5">
                {{-- Tab Panel: Materi --}}
                <div id="panel-materi" role="tabpanel" aria-labelledby="tab-materi" @if($openExerciseTabFirst) hidden @endif>
                    @if($lesson->summary)
                        <p class="text-sm text-[var(--text-secondary)] pb-4 mb-4 border-b border-[var(--border-subtle)] leading-relaxed">
                            {{ $lesson->summary }}
                        </p>
                    @endif

                    <article class="prose-sql">
                        {!! $lessonHtml !!}
                    </article>

                    @if($lesson->example_sql)
                        <div class="mt-6 rounded-[var(--radius-md)] border border-[var(--border-subtle)] overflow-hidden">
                            <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2 bg-[var(--bg-subtle)] border-b border-[var(--border-subtle)]">
                                <span class="text-xs font-semibold text-[var(--text-primary)]">Contoh Query Materi</span>
                                @if(!$isQuiz)
                                    <button
                                        type="button"
                                        data-load-example-sql="{{ $lesson->example_sql }}"
                                        class="btn btn-secondary btn-compact"
                                    >
                                        Muat ke Editor
                                    </button>
                                @endif
                            </div>
                            <pre class="p-3.5 bg-[var(--editor-bg)] text-[var(--editor-text)] font-mono text-xs sm:text-[13px] leading-relaxed overflow-x-auto"><code data-static-sql-highlight>{{ $lesson->example_sql }}</code></pre>
                        </div>
                    @endif

                    <div class="mt-6 pt-4 border-t border-[var(--border-subtle)] flex flex-col gap-3">
                        @if($exercises->count() > 0)
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <button
                                    type="button"
                                    data-start-lesson-exercises
                                    class="btn btn-primary btn-compact w-full sm:w-auto"
                                >
                                    Kerjakan Latihan Materi Ini ({{ $exercises->count() }} Soal)
                                </button>
                                <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto justify-between sm:justify-end">
                                    @if($prevUrl)
                                        <a href="{{ $prevUrl }}" class="btn btn-secondary btn-compact">Materi Sebelumnya</a>
                                    @endif
                                    @if($nextLessonRoute)
                                        <a href="{{ $nextLessonRoute }}" class="btn btn-secondary btn-compact">Materi Berikutnya</a>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                @if($prevUrl)
                                    <a href="{{ $prevUrl }}" class="btn btn-secondary btn-compact">Materi Sebelumnya</a>
                                @else
                                    <span></span>
                                @endif
                                @if($nextLessonRoute)
                                    <a href="{{ $nextLessonRoute }}" class="btn btn-primary btn-compact">Materi Berikutnya</a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Tab Panel: Soal --}}
                <div id="panel-soal" role="tabpanel" aria-labelledby="tab-soal" @unless($openExerciseTabFirst) hidden @endunless>
                    @if($activeExercise)
                        @if($exercises->count() > 1)
                            <div class="flex flex-wrap gap-2 mb-4 pb-3 border-b border-[var(--border-subtle)]" aria-label="Pilih latihan pada materi ini">
                                @foreach($exercises as $idx => $ex)
                                    @php
                                        $isActiveEx = $ex->id === $activeExercise->id;
                                        $isExDone = isset($completedLookup[$ex->id]);
                                    @endphp
                                    <a
                                        href="{{ route('learn.show', ['module' => $module->slug, 'lesson' => $lesson->slug, 'latihan' => $ex->slug]) }}"
                                        data-exercise-status-id="{{ $ex->id }}"
                                        data-completed="{{ $isExDone ? '1' : '0' }}"
                                        class="inline-flex items-center gap-1.5 min-h-[44px] lg:min-h-[40px] px-3 rounded-[var(--radius-md)] border text-xs font-semibold transition-colors {{ $isActiveEx ? 'bg-[var(--accent-soft)] border-[var(--accent)] text-[var(--accent-text)]' : 'bg-[var(--bg-surface)] border-[var(--border-strong)] text-[var(--text-secondary)] hover:bg-[var(--bg-subtle)]' }}"
                                    >
                                        <span>Latihan {{ $idx + 1 }}</span>
                                        <span data-pill-check @unless($isExDone) hidden @endunless class="text-[var(--success-text)]" aria-label="Selesai">(Selesai)</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        @php
                            $tMeta = $typeLabels[$activeExercise->type] ?? ['label' => strtoupper($activeExercise->type), 'class' => 'badge-neutral'];
                            $dMeta = $diffLabels[$activeExercise->difficulty] ?? ['label' => ucfirst($activeExercise->difficulty), 'class' => 'badge-neutral'];
                            $activeDone = isset($completedLookup[$activeExercise->id]);
                        @endphp

                        <div data-exercise-status-id="{{ $activeExercise->id }}" data-completed="{{ $activeDone ? '1' : '0' }}">
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <span class="badge {{ $tMeta['class'] }} font-mono">{{ $tMeta['label'] }}</span>
                                <span class="badge {{ $dMeta['class'] }}">{{ $dMeta['label'] }}</span>
                                <span data-status-badge class="badge {{ $activeDone ? 'badge-success' : 'badge-neutral' }}">
                                    {{ $activeDone ? 'Selesai' : 'Belum' }}
                                </span>
                            </div>

                            <h2 class="font-display text-lg font-bold text-[var(--text-primary)] leading-snug mb-3">
                                {{ $activeExercise->title }}
                            </h2>

                            <div class="prose-sql">
                                {!! $activeExercisePromptHtml !!}
                            </div>

                            {{-- Grading constraints notices --}}
                            <div class="mt-4 flex flex-col gap-2">
                                @if($activeExercise->column_names_strict)
                                    <p class="text-xs px-3 py-2 rounded-[var(--radius-md)] bg-[var(--warn-bg)] border border-[var(--warn-border)] text-[var(--warn-text)]">
                                        <strong>Nama kolom ketat:</strong> Pastikan alias kolom (<code>AS ...</code>) persis sesuai instruksi soal.
                                    </p>
                                @endif
                                @if($activeExercise->order_sensitive)
                                    <p class="text-xs px-3 py-2 rounded-[var(--radius-md)] bg-[var(--warn-bg)] border border-[var(--warn-border)] text-[var(--warn-text)]">
                                        <strong>Urutan baris diperiksa:</strong> Sertakan klausa <code>ORDER BY</code> sesuai urutan yang diminta.
                                    </p>
                                @endif
                                @if($activeExercise->type === 'dml')
                                    <p class="text-xs px-3 py-2 rounded-[var(--radius-md)] bg-[var(--info-bg)] border border-[var(--info-border)] text-[var(--info-text)]">
                                        <strong>Mode Transaksi Rollback:</strong> Query <code>INSERT</code>, <code>UPDATE</code>, atau <code>DELETE</code> dijalankan dalam transaksi sementara lalu dibatalkan otomatis agar data TokoKita tetap bersih.
                                    </p>
                                @endif
                                @if($activeExercise->type === 'explain')
                                    <p class="text-xs px-3 py-2 rounded-[var(--radius-md)] bg-[var(--info-bg)] border border-[var(--info-border)] text-[var(--info-text)]">
                                        <strong>Mode Optimasi EXPLAIN:</strong> Tulis query <code>SELECT</code> biasa (tanpa kata kunci <code>EXPLAIN</code>). Sistem akan menilai hasil baris sekaligus memeriksa rencana <code>EXPLAIN</code> otomatis.
                                    </p>
                                @endif
                            </div>

                            {{-- Progressive Hints & Reveal Solution --}}
                            <div class="mt-6 pt-4 border-t border-[var(--border-subtle)] flex flex-col gap-3">
                                <h3 class="font-display text-sm font-bold text-[var(--text-primary)]">
                                    Petunjuk Bertahap &amp; Kunci Jawaban
                                </h3>

                                @if(count($hints) > 0)
                                    <ol class="flex flex-col gap-2">
                                        @foreach($hints as $hIdx => $hintText)
                                            <li
                                                data-hint-item
                                                hidden
                                                class="text-sm px-3.5 py-2.5 rounded-[var(--radius-md)] bg-[var(--warn-bg)] border border-[var(--warn-border)] text-[var(--warn-text)]"
                                            >
                                                <span class="font-semibold">Petunjuk {{ $hIdx + 1 }}:</span> {{ $hintText }}
                                            </li>
                                        @endforeach
                                    </ol>
                                @endif

                                <div class="flex flex-wrap items-center gap-2.5">
                                    @if(count($hints) > 0)
                                        <button type="button" data-btn-hint class="btn btn-secondary btn-compact">
                                            <span data-hint-btn-label>Buka Petunjuk (0/{{ count($hints) }})</span>
                                        </button>
                                    @endif

                                    <button
                                        type="button"
                                        data-btn-reveal
                                        disabled
                                        aria-disabled="true"
                                        class="btn btn-secondary btn-compact"
                                    >
                                        Lihat Kunci Jawaban
                                    </button>
                                </div>

                                <p data-reveal-lock-text class="text-xs text-[var(--text-muted)]">
                                    Terbuka setelah 2 kali percobaan atau seluruh petunjuk dibuka.
                                </p>

                                <div data-reveal-box hidden></div>
                            </div>
                        </div>
                    @else
                        <div class="p-4 rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-subtle)] text-sm text-[var(--text-secondary)]">
                            Materi ini tidak memiliki latihan khusus. Lanjutkan ke materi berikutnya atau coba query di <a href="{{ route('playground.index') }}" class="font-semibold text-[var(--accent-text)] underline">SQL Playground</a>.
                        </div>
                    @endif
                </div>

                {{-- Tab Panel: Skema --}}
                <div id="panel-skema" role="tabpanel" aria-labelledby="tab-skema" hidden>
                    @include('partials.schema-explorer')
                </div>
            </div>
        </section>

        {{-- Right Pane: SQL Editor & Result OR Quiz Panel --}}
        <section
            data-mobile-pane="editor"
            aria-label="{{ $isQuiz ? 'Panel kuis pilihan ganda' : 'Editor SQL dan hasil eksekusi' }}"
            class="w-full lg:flex-1 hidden lg:flex flex-col bg-[var(--bg-canvas)] min-w-0 lg:min-h-0 p-3 sm:p-4 gap-3 lg:overflow-y-auto"
        >
            @if($activeExercise)
                {{-- Mobile Quick Prompt Reference --}}
                <details class="lg:hidden rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-surface)]">
                    <summary class="px-3.5 py-2.5 min-h-[44px] flex items-center justify-between text-xs font-semibold text-[var(--text-primary)]">
                        <span>Ringkasan Soal: {{ $activeExercise->title }}</span>
                        <span class="text-[var(--accent-text)]">Buka</span>
                    </summary>
                    <div class="px-3.5 pb-3 pt-2 border-t border-[var(--border-subtle)] prose-sql text-sm">
                        {!! $activeExercisePromptHtml !!}
                    </div>
                </details>
            @endif

            @if($isQuiz)
                {{-- Quiz Mode (Modul 7.1 & 7.2) --}}
                <div class="rounded-[var(--radius-lg)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-4 sm:p-6 flex flex-col gap-4">
                    <div>
                        <p class="text-xs font-mono font-semibold text-[var(--accent-text)] mb-1">Latihan Pilihan Ganda</p>
                        <h2 class="font-display text-base sm:text-lg font-bold text-[var(--text-primary)]">
                            {{ $activeExercise->title }}
                        </h2>
                    </div>

                    <fieldset class="flex flex-col gap-2.5">
                        <legend class="text-sm font-medium text-[var(--text-secondary)] mb-2">
                            Pilih satu jawaban yang paling tepat:
                        </legend>
                        @foreach($quizOptions as $opt)
                            <label class="quiz-option">
                                <input
                                    type="radio"
                                    name="quiz_option"
                                    value="{{ $opt['key'] }}"
                                    class="mt-1 w-4 h-4 accent-[var(--accent)] shrink-0"
                                >
                                <span class="text-sm text-[var(--text-primary)] leading-relaxed">
                                    <span class="font-mono font-bold text-[var(--accent-text)] mr-1.5">{{ $opt['key'] }}.</span>
                                    {{ $opt['label'] }}
                                </span>
                            </label>
                        @endforeach
                    </fieldset>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <button type="button" data-btn-submit class="btn btn-primary">
                            Periksa Jawaban
                        </button>
                    </div>

                    <div data-feedback-banner hidden></div>
                </div>
            @else
                @if($activeExercise)
                    {{-- Editor Context Bar --}}
                    <div
                        data-editor-context-bar
                        class="shrink-0 rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] px-3.5 py-2 flex flex-wrap items-center justify-between gap-2"
                    >
                        <div class="flex flex-wrap items-center gap-2 min-w-0 flex-1">
                            <span
                                data-editor-context-badge
                                class="badge {{ $startsInExampleMode ? 'badge-info' : 'badge-accent' }} shrink-0"
                            >
                                {{ $startsInExampleMode ? 'Contoh Materi' : 'Latihan Aktif' }}
                            </span>
                            <p data-editor-context-text class="text-xs text-[var(--text-secondary)] leading-snug min-w-0">
                                @if($startsInExampleMode)
                                    Sedang mencoba contoh materi. Buka tab Soal atau klik Kerjakan Latihan untuk memuat template latihan.
                                @else
                                    Latihan aktif: <strong class="text-[var(--text-primary)]">{{ $activeExercise->title }}</strong>
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button" data-open-soal-tab class="btn btn-secondary btn-compact">
                                Lihat Soal
                            </button>
                            @if($lesson->example_sql)
                                <button
                                    type="button"
                                    data-load-example-sql="{{ $lesson->example_sql }}"
                                    class="btn btn-ghost btn-compact"
                                >
                                    Muat Contoh Materi
                                </button>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Dark SQL Editor Panel --}}
                <div data-sql-editor-shell class="sql-editor-shell shrink-0">
                    <div class="sql-editor-header">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-semibold text-[var(--editor-text)]">Editor MySQL 8</span>
                            @if($activeExercise)
                                <span class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-[var(--editor-btn-secondary-bg)] text-[var(--editor-muted)]">
                                    mode: {{ $activeExercise->type }}
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" data-btn-reset class="sql-editor-btn-secondary">
                                Reset
                            </button>
                            <button type="button" data-btn-run class="sql-editor-btn-secondary">
                                Jalankan
                            </button>
                            @if($activeExercise)
                                <button type="button" data-btn-submit class="sql-editor-btn-primary">
                                    Periksa Jawaban
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="sql-editor-body">
                        <div class="sql-gutter" data-sql-gutter aria-hidden="true">1</div>
                        <div class="sql-stage">
                            <pre class="sql-highlight" aria-hidden="true"><code data-sql-highlight></code></pre>
                            <textarea
                                data-sql-input
                                class="sql-input"
                                spellcheck="false"
                                autocomplete="off"
                                autocapitalize="off"
                                aria-label="Editor query SQL MySQL 8"
                            >{{ $startsInExampleMode ? $lesson->example_sql : ($activeExercise?->starter_sql ?? $lesson->example_sql ?? '') }}</textarea>
                        </div>
                    </div>

                    <div class="sql-editor-footer">
                        <span class="font-mono">Ctrl+Enter Jalankan | Ctrl+Shift+Enter Periksa | Tab 2 spasi | Esc keluar editor</span>
                        <span data-sql-counter class="font-mono tabular-nums">1 baris</span>
                    </div>
                </div>

                {{-- Feedback Banner --}}
                <div data-feedback-banner hidden></div>

                {{-- Truncated Warning --}}
                <div
                    data-truncated-notice
                    hidden
                    role="status"
                    class="rounded-[var(--radius-md)] border border-[var(--warn-border)] bg-[var(--warn-bg)] px-3.5 py-2.5 text-xs text-[var(--warn-text)]"
                >
                    Hasil dibatasi maksimal 200 baris. Tambahkan klausa <code>WHERE</code> atau <code>LIMIT</code> untuk menyaring hasil.
                </div>

                {{-- Results & EXPLAIN Card --}}
                <div class="flex-1 min-h-[220px] rounded-[var(--radius-lg)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] flex flex-col overflow-hidden">
                    <div class="shrink-0 flex flex-wrap items-center justify-between gap-2 px-3.5 py-2 bg-[var(--bg-subtle)] border-b border-[var(--border-subtle)]">
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-semibold text-[var(--text-primary)]">Hasil Eksekusi</span>

                            <div data-explain-tabs hidden role="tablist" aria-label="Pilihan tampilan hasil" data-tablist class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    role="tab"
                                    id="tab-res-rows"
                                    aria-controls="panel-result-rows"
                                    aria-selected="true"
                                    tabindex="0"
                                    class="sub-tab"
                                >
                                    Hasil Query
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    id="tab-res-explain"
                                    aria-controls="panel-result-explain"
                                    aria-selected="false"
                                    tabindex="-1"
                                    class="sub-tab"
                                >
                                    Rencana EXPLAIN
                                </button>
                            </div>
                        </div>

                        <span data-result-meta class="font-mono text-xs tabular-nums text-[var(--text-muted)]">
                            Siap dijalankan
                        </span>
                    </div>

                    <div id="panel-result-rows" role="tabpanel" aria-labelledby="tab-res-rows" data-result-body class="flex-1 overflow-auto">
                        <div class="p-5 text-sm text-[var(--text-secondary)]">
                            Belum ada hasil. Tulis query SQL di atas, lalu tekan <strong>Jalankan</strong> (<code>Ctrl+Enter</code>) untuk melihat data atau <strong>Periksa Jawaban</strong> (<code>Ctrl+Shift+Enter</code>) untuk menilai solusi Anda.
                        </div>
                    </div>

                    <div id="panel-result-explain" role="tabpanel" aria-labelledby="tab-res-explain" data-explain-body hidden class="flex-1 overflow-auto"></div>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
