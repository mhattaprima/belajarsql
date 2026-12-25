@extends('layouts.app')

@section('title', 'SQL Playground | BelajarSQL')

@section('content')
@php
    $defaultSql = !empty($initialSql)
        ? $initialSql
        : (!empty($presets) && isset($presets[0]['sql'])
            ? $presets[0]['sql']
            : "SELECT id, name, price, stock\nFROM products\nORDER BY price DESC\nLIMIT 10;");
@endphp

<div class="max-w-[1600px] w-full mx-auto px-4 lg:px-6 py-5 sm:py-6 flex-1 flex flex-col gap-4" data-playground-workbench data-pane-scope>
    {{-- Page Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 pb-4 border-b border-[var(--border-subtle)]">
        <div>
            <h1 class="page-title">SQL Playground</h1>
            <p class="mt-1 text-sm text-[var(--text-secondary)]">
                Jalankan query baca (<code>SELECT</code>, <code>WITH</code>, <code>SHOW</code>, <code>DESCRIBE</code>, <code>EXPLAIN</code>) secara bebas pada 6 tabel <strong>TokoKita</strong>. Batas hasil 200 baris per eksekusi.
            </p>
        </div>
        <a href="{{ route('exercises.index') }}" class="btn btn-secondary btn-compact self-start sm:self-auto">
            Buka 25 Latihan Dinilai
        </a>
    </div>

    {{-- Mobile Switcher --}}
    <div class="lg:hidden">
        <div role="tablist" aria-label="Tampilan playground mobile" data-pane-switcher class="grid grid-cols-2 gap-2">
            <button
                type="button"
                role="tab"
                data-pg-mobile-tab="editor"
                aria-selected="true"
                tabindex="0"
                class="wb-tab rounded-[var(--radius-md)] border border-[var(--border-subtle)]"
            >
                Editor &amp; Hasil
            </button>
            <button
                type="button"
                role="tab"
                data-pg-mobile-tab="schema"
                aria-selected="false"
                tabindex="-1"
                class="wb-tab rounded-[var(--radius-md)] border border-[var(--border-subtle)]"
            >
                Skema &amp; Contoh
            </button>
        </div>
    </div>

    <div class="flex-1 flex flex-col lg:flex-row gap-5 min-w-0">
        {{-- Left Rail: Schema Explorer + Presets --}}
        <aside
            data-mobile-pane="schema"
            aria-label="Skema tabel TokoKita dan contoh query"
            class="hidden lg:flex flex-col gap-5 w-full lg:w-[330px] shrink-0"
        >
            <div class="rounded-[var(--radius-lg)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] overflow-hidden">
                <div class="px-4 py-3 bg-[var(--bg-subtle)] border-b border-[var(--border-subtle)]">
                    <h2 class="font-display text-sm font-bold text-[var(--text-primary)]">
                        Contoh Query Siap Pakai
                    </h2>
                </div>
                <div class="divide-y divide-[var(--border-subtle)]">
                    @foreach($presets as $preset)
                        <button
                            type="button"
                            data-preset-sql="{{ $preset['sql'] }}"
                            data-preset-title="{{ $preset['title'] }}"
                            class="w-full text-left px-4 py-3 bg-[var(--bg-surface)] hover:bg-[var(--accent-soft)] transition-colors min-h-[44px]"
                        >
                            <span class="block text-xs font-semibold text-[var(--text-primary)]">{{ $preset['title'] }}</span>
                            @if(!empty($preset['description']))
                                <span class="block text-xs text-[var(--text-muted)] mt-0.5 leading-snug">{{ $preset['description'] }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="rounded-[var(--radius-lg)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] overflow-hidden">
                <div class="px-4 py-3 bg-[var(--bg-subtle)] border-b border-[var(--border-subtle)]">
                    <h2 class="font-display text-sm font-bold text-[var(--text-primary)]">
                        Schema Explorer
                    </h2>
                </div>
                @include('partials.schema-explorer', ['flat' => true])
            </div>
        </aside>

        {{-- Right Workspace: Editor + Results --}}
        <section
            data-mobile-pane="editor"
            aria-label="Editor SQL dan hasil playground"
            class="flex-1 flex flex-col gap-3 min-w-0 pb-12 lg:pb-0"
        >
            <div data-sql-editor-shell class="sql-editor-shell">
                <div class="sql-editor-header">
                    <span class="font-mono text-xs font-semibold text-[var(--editor-text)]">MySQL 8 Sandbox (Read-Only)</span>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" data-pg-copy class="sql-editor-btn-secondary">Salin Query</button>
                        <button type="button" data-pg-clear class="sql-editor-btn-secondary">Bersihkan</button>
                        <button type="button" data-pg-run class="sql-editor-btn-primary">Jalankan Query</button>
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
                            aria-label="Editor SQL Playground"
                        >{{ $defaultSql }}</textarea>
                    </div>
                </div>

                <div class="sql-editor-footer">
                    <span class="font-mono">Ctrl+Enter Jalankan | Tab 2 spasi | Esc keluar editor</span>
                    <span data-sql-counter class="font-mono tabular-nums">1 baris</span>
                </div>
            </div>

            <div data-pg-feedback hidden></div>

            <div
                data-pg-truncated
                hidden
                role="status"
                class="rounded-[var(--radius-md)] border border-[var(--warn-border)] bg-[var(--warn-bg)] px-3.5 py-2.5 text-xs text-[var(--warn-text)]"
            >
                Hasil dibatasi maksimal 200 baris. Tambahkan <code>WHERE</code> atau <code>LIMIT</code> untuk mempersempit hasil.
            </div>

            <div class="flex-1 min-h-[260px] rounded-[var(--radius-lg)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] flex flex-col overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 bg-[var(--bg-subtle)] border-b border-[var(--border-subtle)]">
                    <span class="text-xs font-semibold text-[var(--text-primary)]">Tabel Hasil</span>
                    <div class="flex items-center gap-3">
                        <span data-pg-result-meta class="font-mono text-xs tabular-nums text-[var(--text-muted)]">Siap dijalankan</span>
                        <button type="button" data-pg-export disabled class="btn btn-secondary btn-compact">
                            Unduh CSV
                        </button>
                    </div>
                </div>

                <div data-pg-result-body class="flex-1 overflow-auto">
                    <div class="p-6 text-sm text-[var(--text-secondary)]">
                        Belum ada hasil. Tekan <strong>Jalankan Query</strong> (<code>Ctrl+Enter</code>) untuk menjalankan contoh query di atas atau pilih contoh lain dari panel kiri.
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
