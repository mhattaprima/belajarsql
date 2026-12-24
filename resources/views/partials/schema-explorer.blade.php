<div data-schema-explorer class="flex flex-col gap-3">
    <div class="flex items-center justify-between gap-2">
        <div>
            <p class="text-xs font-semibold text-[var(--text-primary)]">Dataset TokoKita (MySQL 8)</p>
            <p class="text-xs text-[var(--text-muted)]">Klik nama tabel atau kolom untuk menyisipkan ke editor.</p>
        </div>
        <button type="button" data-schema-reload class="btn btn-secondary btn-compact shrink-0">
            Muat Ulang
        </button>
    </div>

    <p data-schema-status hidden class="text-xs px-2.5 py-2 rounded-[var(--radius-sm)] bg-[var(--info-bg)] text-[var(--info-text)] border border-[var(--info-border)]" role="status"></p>

    <div data-schema-list class="flex flex-col gap-2">
        @forelse($schemaTables as $idx => $table)
            <details class="border border-[var(--border-subtle)] rounded-[var(--radius-md)] bg-[var(--bg-surface)]" @if($idx === 0) open @endif>
                <summary class="flex items-center justify-between gap-2 px-3 py-2.5 min-h-[44px] hover:bg-[var(--bg-subtle)]">
                    <span class="flex items-center gap-2 min-w-0">
                        <span class="font-mono text-sm font-semibold text-[var(--text-primary)] truncate">{{ $table['name'] }}</span>
                        <span class="text-xs tabular-nums text-[var(--text-muted)]">{{ $table['row_count'] }} baris</span>
                    </span>
                    <button
                        type="button"
                        data-insert-identifier="{{ $table['name'] }}"
                        class="text-xs font-medium px-2 py-1 rounded border border-[var(--border-strong)] bg-[var(--bg-surface)] text-[var(--text-primary)] hover:bg-[var(--accent-soft)] hover:text-[var(--accent-text)] shrink-0"
                    >
                        Sisipkan
                    </button>
                </summary>
                <ul class="px-3 pb-2.5 pt-1 border-t border-[var(--border-subtle)] divide-y divide-[var(--border-subtle)]">
                    @foreach($table['columns'] as $col)
                        <li class="flex items-center justify-between gap-2 py-1">
                            <button
                                type="button"
                                data-insert-identifier="{{ $col['name'] }}"
                                class="text-left font-mono text-xs text-[var(--text-primary)] hover:text-[var(--accent-text)] hover:underline min-h-[32px] px-1 rounded"
                            >
                                {{ $col['name'] }}
                            </button>
                            <span class="flex items-center gap-1.5 shrink-0">
                                @if(($col['key'] ?? '') === 'PRI')
                                    <span class="badge badge-accent font-mono">PK</span>
                                @elseif(($col['key'] ?? '') === 'MUL')
                                    <span class="badge badge-info font-mono">FK</span>
                                @elseif(($col['key'] ?? '') === 'UNI')
                                    <span class="badge badge-neutral font-mono">UQ</span>
                                @endif
                                @if(!empty($col['nullable']))
                                    <span class="text-[11px] text-[var(--text-muted)]">NULL</span>
                                @endif
                                <span class="font-mono text-[11px] text-[var(--text-muted)]">{{ $col['type'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </details>
        @empty
            <div class="p-3 rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-subtle)] text-xs text-[var(--text-secondary)]">
                Skema tabel belum dimuat. Tekan <strong>Muat Ulang</strong> untuk mengambil daftar tabel TokoKita.
            </div>
        @endforelse
    </div>
</div>
