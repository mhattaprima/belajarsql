@php
    $isFlat = $flat ?? false;
    $tokoKitaRelations = [
        'products.category_id -> categories.id',
        'orders.customer_id -> customers.id',
        'order_items.order_id -> orders.id',
        'order_items.product_id -> products.id',
        'reviews -> products & customers',
    ];
@endphp

<div data-schema-explorer class="flex flex-col gap-3">
    <div class="flex items-center justify-between gap-2 {{ $isFlat ? 'px-4 pt-3' : '' }}">
        <div class="min-w-0">
            <p class="text-xs font-semibold text-[var(--text-primary)]">Dataset TokoKita (MySQL 8)</p>
            <p class="text-xs text-[var(--text-muted)]">Klik nama tabel atau kolom untuk menyisipkan ke editor.</p>
        </div>
        <button type="button" data-schema-reload class="btn btn-secondary btn-compact shrink-0">
            Muat Ulang
        </button>
    </div>

    <div class="{{ $isFlat ? 'mx-4' : '' }} rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-subtle)] px-3 py-2.5">
        <p class="text-xs font-semibold text-[var(--text-primary)] mb-1.5">Peta Relasi TokoKita</p>
        <ul class="flex flex-col gap-1 font-mono text-[11px] leading-snug text-[var(--text-secondary)]">
            @foreach($tokoKitaRelations as $rel)
                <li>{{ $rel }}</li>
            @endforeach
        </ul>
    </div>

    <p
        data-schema-status
        hidden
        class="{{ $isFlat ? 'mx-4' : '' }} text-xs px-2.5 py-2 rounded-[var(--radius-sm)] bg-[var(--info-bg)] text-[var(--info-text)] border border-[var(--info-border)]"
        role="status"
    ></p>

    <div
        data-schema-list
        class="{{ $isFlat ? 'border-t border-[var(--border-subtle)]' : 'rounded-[var(--radius-md)] border border-[var(--border-subtle)] overflow-hidden' }} bg-[var(--bg-surface)] divide-y divide-[var(--border-subtle)]"
    >
        @forelse($schemaTables as $idx => $table)
            @php
                $isOpen = $idx === 0;
                $panelId = 'schema-cols-' . $table['name'];
            @endphp
            <div data-schema-table>
                <div class="flex items-center justify-between gap-2 px-2 py-1 hover:bg-[var(--bg-subtle)] transition-colors">
                    <button
                        type="button"
                        data-schema-toggle
                        aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                        aria-controls="{{ $panelId }}"
                        class="flex-1 min-w-0 flex items-center gap-2 min-h-[44px] px-1.5 text-left rounded-[var(--radius-sm)]"
                    >
                        <svg class="schema-chevron w-3.5 h-3.5 text-[var(--text-muted)] shrink-0" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M6 3.5L10.5 8L6 12.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span class="font-mono text-sm font-semibold text-[var(--text-primary)] truncate">{{ $table['name'] }}</span>
                        <span class="text-xs tabular-nums text-[var(--text-muted)] shrink-0">{{ $table['row_count'] }} baris</span>
                    </button>
                    <button
                        type="button"
                        data-insert-identifier="{{ $table['name'] }}"
                        class="inline-flex items-center justify-center min-h-[44px] lg:min-h-[34px] px-2.5 text-xs font-medium rounded-[var(--radius-sm)] border border-[var(--border-strong)] bg-[var(--bg-surface)] text-[var(--text-primary)] hover:bg-[var(--accent-soft)] hover:text-[var(--accent-text)] shrink-0"
                    >
                        Sisipkan
                    </button>
                </div>

                <ul
                    id="{{ $panelId }}"
                    @unless($isOpen) hidden @endunless
                    class="px-3 py-1 border-t border-[var(--border-subtle)] bg-[var(--bg-canvas)] divide-y divide-[var(--border-subtle)]"
                >
                    @foreach($table['columns'] as $col)
                        <li class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1 py-1">
                            <button
                                type="button"
                                data-insert-identifier="{{ $col['name'] }}"
                                class="inline-flex items-center text-left font-mono text-xs text-[var(--text-primary)] hover:text-[var(--accent-text)] hover:underline min-h-[44px] min-w-[44px] lg:min-h-[34px] lg:min-w-0 px-1 rounded-[var(--radius-sm)]"
                            >
                                {{ $col['name'] }}
                            </button>
                            <span class="flex flex-wrap items-center justify-end gap-1.5 shrink-0 max-w-full">
                                @if(($col['key'] ?? '') === 'PRI')
                                    <span class="badge badge-accent font-mono">PK</span>
                                @elseif(!empty($col['references']))
                                    <span class="badge badge-info font-mono">FK -&gt; {{ $col['references'] }}</span>
                                @elseif(($col['key'] ?? '') === 'MUL')
                                    <span class="badge badge-neutral font-mono">IDX</span>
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
            </div>
        @empty
            <div class="p-3 bg-[var(--bg-subtle)] text-xs text-[var(--text-secondary)]">
                Skema tabel belum dimuat. Tekan <strong>Muat Ulang</strong> untuk mengambil daftar tabel TokoKita.
            </div>
        @endforelse
    </div>
</div>
