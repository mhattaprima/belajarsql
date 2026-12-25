@php
    $layoutCompletedIds = $completedExerciseIds
        ?? (auth()->check()
            ? auth()->user()->exerciseProgress()->where('status', 'completed')->pluck('exercise_id')->map(fn ($id) => (int) $id)->values()->all()
            : []);
@endphp
<!DOCTYPE html>
<html lang="id" data-auth="{{ auth()->check() ? '1' : '0' }}" data-server-completed-ids='@json($layoutCompletedIds)'>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BelajarSQL: Belajar MySQL 8 Interaktif')</title>
    <meta name="description" content="@yield('meta_description', 'Pelajari SQL MySQL 8 berbahasa Indonesia lewat 7 modul, 21 materi, 25 latihan terverifikasi otomatis, dan SQL Playground dengan dataset TokoKita.')">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh flex flex-col bg-[var(--bg-canvas)] text-[var(--text-primary)]">
    <a href="#main-content" class="skip-link">Langsung ke konten utama</a>
    <div id="polite-announcer" class="sr-only" aria-live="polite" aria-atomic="true"></div>

    <header class="sticky top-0 z-30 h-14 bg-[var(--bg-surface)] border-b border-[var(--border-subtle)]">
        <div class="h-full max-w-[1600px] mx-auto px-4 lg:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-6 min-w-0">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 min-h-[44px] no-underline group" aria-label="BelajarSQL Beranda">
                    <span class="font-display font-extrabold text-lg tracking-tight text-[var(--text-primary)]">Belajar</span>
                    <span class="font-mono font-semibold text-sm px-1.5 py-0.5 rounded-[var(--radius-sm)] bg-[var(--accent-soft)] text-[var(--accent-text)] border border-[var(--accent)]">SQL</span>
                </a>

                <nav aria-label="Navigasi utama" class="hidden md:flex items-center gap-1 h-14">
                    <a
                        href="{{ request()->routeIs('home') ? '#kurikulum' : route('home') . '#kurikulum' }}"
                        class="nav-link h-full"
                        @if(request()->routeIs('home') || request()->routeIs('learn.show')) aria-current="page" @endif
                    >
                        Kurikulum
                    </a>
                    <a
                        href="{{ route('exercises.index') }}"
                        class="nav-link h-full"
                        @if(request()->routeIs('exercises.index')) aria-current="page" @endif
                    >
                        Latihan
                    </a>
                    <a
                        href="{{ route('playground.index') }}"
                        class="nav-link h-full"
                        @if(request()->routeIs('playground.index')) aria-current="page" @endif
                    >
                        Playground
                    </a>
                </nav>
            </div>

            <div class="hidden md:flex items-center gap-2.5">
                <a
                    href="{{ route('exercises.index') }}"
                    data-nav-progress-badge
                    @if(count($layoutCompletedIds) === 0 && !auth()->check()) hidden @endif
                    class="inline-flex items-center px-2.5 py-1 rounded-[var(--radius-sm)] bg-[var(--bg-subtle)] border border-[var(--border-subtle)] text-xs font-medium text-[var(--text-secondary)] hover:text-[var(--text-primary)] tabular-nums"
                >
                    <span><span data-nav-progress-count>{{ count($layoutCompletedIds) }}</span>/25 selesai</span>
                </a>

                @auth
                    <span class="text-sm font-medium text-[var(--text-primary)] px-2 truncate max-w-[180px]" title="{{ auth()->user()->name }}">
                        {{ auth()->user()->name }}
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-compact">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-secondary btn-compact">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-compact">Daftar</a>
                @endauth
            </div>

            <button
                type="button"
                data-drawer-trigger
                aria-expanded="false"
                aria-controls="mobile-nav-drawer"
                class="md:hidden btn btn-secondary btn-compact"
            >
                <svg class="w-4 h-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M3 5.5h14M3 10h14M3 14.5h14" stroke-linecap="round"/>
                </svg>
                <span>Menu</span>
            </button>
        </div>
    </header>

    {{-- Mobile Navigation Drawer --}}
    <div id="mobile-nav-drawer" hidden>
        <div class="drawer-backdrop" data-drawer-backdrop></div>
        <div class="drawer-panel right-0 p-4 flex flex-col gap-4" role="dialog" aria-modal="true" aria-label="Menu navigasi">
            <div class="flex items-center justify-between pb-3 border-b border-[var(--border-subtle)]">
                <span class="font-display font-bold text-base text-[var(--text-primary)]">Navigasi BelajarSQL</span>
                <button type="button" data-drawer-close class="btn btn-secondary btn-compact">Tutup</button>
            </div>

            <nav aria-label="Navigasi mobile" class="flex flex-col gap-1.5">
                <a
                    href="{{ route('home') }}#kurikulum"
                    data-drawer-close
                    class="flex items-center justify-between min-h-[44px] px-3 rounded-[var(--radius-md)] text-sm font-medium {{ request()->routeIs('home') || request()->routeIs('learn.show') ? 'bg-[var(--accent-soft)] text-[var(--accent-text)] font-semibold' : 'text-[var(--text-primary)] hover:bg-[var(--bg-subtle)]' }}"
                >
                    <span>Kurikulum</span>
                </a>
                <a
                    href="{{ route('exercises.index') }}"
                    class="flex items-center justify-between min-h-[44px] px-3 rounded-[var(--radius-md)] text-sm font-medium {{ request()->routeIs('exercises.index') ? 'bg-[var(--accent-soft)] text-[var(--accent-text)] font-semibold' : 'text-[var(--text-primary)] hover:bg-[var(--bg-subtle)]' }}"
                >
                    <span>Katalog Latihan</span>
                </a>
                <a
                    href="{{ route('playground.index') }}"
                    class="flex items-center justify-between min-h-[44px] px-3 rounded-[var(--radius-md)] text-sm font-medium {{ request()->routeIs('playground.index') ? 'bg-[var(--accent-soft)] text-[var(--accent-text)] font-semibold' : 'text-[var(--text-primary)] hover:bg-[var(--bg-subtle)]' }}"
                >
                    <span>SQL Playground</span>
                </a>
            </nav>

            <div class="mt-auto pt-4 border-t border-[var(--border-subtle)] flex flex-col gap-2.5">
                @auth
                    <p class="text-sm text-[var(--text-secondary)]">
                        Masuk sebagai <strong class="text-[var(--text-primary)]">{{ auth()->user()->name }}</strong>
                    </p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary w-full">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-secondary w-full">Masuk ke Akun</a>
                    <a href="{{ route('register') }}" class="btn btn-primary w-full">Buat Akun</a>
                @endauth
            </div>
        </div>
    </div>

    <main id="main-content" tabindex="-1" class="flex-1 flex flex-col min-w-0">
        @yield('content')
    </main>

    @unless(View::hasSection('hide_footer'))
        <footer class="border-t border-[var(--border-subtle)] bg-[var(--bg-surface)] mt-auto">
            <div class="max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-sm text-[var(--text-secondary)]">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="font-display font-bold text-[var(--text-primary)]">BelajarSQL</span>
                    <span>Kurikulum dan Sandbox MySQL 8 (Dataset TokoKita)</span>
                </div>
                <nav aria-label="Tautan kaki halaman" class="flex flex-wrap items-center gap-2 sm:gap-4">
                    <a href="{{ route('home') }}#kurikulum" class="inline-flex items-center min-h-[44px] px-1 hover:text-[var(--accent-text)] underline-offset-4 hover:underline">Kurikulum</a>
                    <a href="{{ route('exercises.index') }}" class="inline-flex items-center min-h-[44px] px-1 hover:text-[var(--accent-text)] underline-offset-4 hover:underline">Latihan</a>
                    <a href="{{ route('playground.index') }}" class="inline-flex items-center min-h-[44px] px-1 hover:text-[var(--accent-text)] underline-offset-4 hover:underline">Playground</a>
                </nav>
            </div>
        </footer>
    @endunless
</body>
</html>
