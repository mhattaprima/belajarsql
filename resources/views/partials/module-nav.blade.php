@php
    $completedLookup = array_flip($completedExerciseIds ?? []);
@endphp

<nav
    aria-label="Daftar modul dan materi"
    class="rounded-[var(--radius-md)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] divide-y divide-[var(--border-subtle)] overflow-hidden"
>
    @foreach($modules as $mod)
        @php
            $modExIds = $mod->lessons->flatMap(fn ($l) => $l->exercises->pluck('id'))->values()->all();
            if (empty($modExIds) && $mod->relationLoaded('exercises')) {
                $modExIds = $mod->exercises->pluck('id')->values()->all();
            }
            $modDone = collect($modExIds)->filter(fn ($id) => isset($completedLookup[$id]))->count();
            $isCurrentMod = isset($module) && $module->id === $mod->id;
        @endphp
        <details @if($isCurrentMod) open @endif>
            <summary class="flex items-start justify-between gap-2 px-3 py-2.5 min-h-[44px] hover:bg-[var(--bg-subtle)] transition-colors">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-semibold tabular-nums text-[var(--accent-text)]">
                            {{ str_pad((string) $mod->order_index, 2, '0', STR_PAD_LEFT) }}
                        </span>
                        <span class="text-xs font-semibold text-[var(--text-primary)] leading-snug">
                            {{ $mod->title }}
                        </span>
                    </div>
                </div>
                <span
                    class="badge {{ count($modExIds) > 0 && $modDone === count($modExIds) ? 'badge-success' : 'badge-neutral' }} tabular-nums shrink-0"
                    data-module-exercise-ids="{{ implode(',', $modExIds) }}"
                >
                    {{ $modDone }}/{{ count($modExIds) }} selesai
                </span>
            </summary>

            <ul class="border-t border-[var(--border-subtle)] bg-[var(--bg-canvas)] p-1.5 flex flex-col gap-1">
                @foreach($mod->lessons as $les)
                    @php
                        $lesExIds = $les->exercises->pluck('id')->values()->all();
                        $lesDone = collect($lesExIds)->filter(fn ($id) => isset($completedLookup[$id]))->count();
                        $lesAllDone = count($lesExIds) > 0 && $lesDone === count($lesExIds);
                        $isCurrentLesson = isset($lesson) && $lesson->id === $les->id;
                    @endphp
                    <li data-lesson-exercise-ids="{{ implode(',', $lesExIds) }}">
                        <a
                            href="{{ route('learn.show', ['module' => $mod->slug, 'lesson' => $les->slug]) }}"
                            @if($isCurrentLesson) aria-current="page" @endif
                            class="flex items-center justify-between gap-2 min-h-[44px] lg:min-h-[40px] px-2.5 py-2 rounded-[var(--radius-sm)] text-xs leading-snug transition-colors {{ $isCurrentLesson ? 'bg-[var(--accent-soft)] text-[var(--accent-text)] font-semibold border-t-2 border-t-[var(--accent)]' : 'text-[var(--text-secondary)] hover:bg-[var(--bg-surface)] hover:text-[var(--text-primary)]' }}"
                        >
                            <span class="min-w-0">{{ $mod->order_index }}.{{ $les->order_index }} {{ $les->title }}</span>
                            @if(count($lesExIds) > 0)
                                <span
                                    data-lesson-done-marker
                                    class="{{ $lesAllDone ? 'badge badge-success tabular-nums' : 'text-xs tabular-nums text-[var(--text-muted)] shrink-0' }}"
                                >
                                    {{ $lesAllDone ? 'Selesai' : $lesDone . '/' . count($lesExIds) }}
                                </span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </details>
    @endforeach
</nav>
