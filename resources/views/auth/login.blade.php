@extends('layouts.app')

@section('title', 'Masuk ke Akun | BelajarSQL')

@section('content')
<div class="max-w-[440px] w-full mx-auto px-4 py-10 sm:py-14">
    <div class="rounded-[var(--radius-lg)] border border-[var(--border-subtle)] bg-[var(--bg-surface)] p-6 sm:p-8">
        <h1 class="page-title">Masuk ke BelajarSQL</h1>
        <p class="mt-1.5 text-sm text-[var(--text-secondary)]">
            Simpan progres latihan Anda di database dan lanjutkan belajar dari perangkat mana saja.
        </p>

        <div
            data-guest-sync-notice
            hidden
            role="status"
            class="mt-4 rounded-[var(--radius-md)] border border-[var(--info-border)] bg-[var(--info-bg)] px-3.5 py-2.5 text-xs text-[var(--info-text)] leading-relaxed"
        >
            Terdapat <strong class="tabular-nums" data-guest-sync-count>0</strong> latihan selesai di browser ini. Progres tersebut akan digabungkan otomatis setelah Anda masuk.
        </div>

        @if($errors->any())
            <div role="alert" class="mt-4 rounded-[var(--radius-md)] border border-[var(--error-border)] bg-[var(--error-bg)] px-3.5 py-2.5 text-sm text-[var(--error-text)]">
                <p class="font-semibold">Gagal masuk ke akun</p>
                <p class="mt-0.5 text-xs">{{ $errors->first() }}</p>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="mt-6 flex flex-col gap-4" novalidate>
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-[var(--text-primary)] mb-1.5">
                    Alamat Email
                </label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="nama@contoh.id"
                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                    @error('email') aria-describedby="email-error" @enderror
                    class="form-input"
                >
                @error('email')
                    <p id="email-error" role="alert" class="mt-1 text-xs text-[var(--error-text)]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-[var(--text-primary)] mb-1.5">
                    Kata Sandi
                </label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi"
                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                    @error('password') aria-describedby="password-error" @enderror
                    class="form-input"
                >
                @error('password')
                    <p id="password-error" role="alert" class="mt-1 text-xs text-[var(--error-text)]">{{ $message }}</p>
                @enderror
            </div>

            <label class="inline-flex items-center gap-2.5 min-h-[44px] text-sm text-[var(--text-secondary)]">
                <input type="checkbox" name="remember" value="1" class="w-4 h-4 accent-[var(--accent)]" @checked(old('remember'))>
                <span>Tetap masuk di browser ini</span>
            </label>

            <button type="submit" class="btn btn-primary w-full mt-1">
                Masuk ke Akun
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-[var(--border-subtle)] flex flex-col gap-1 text-sm text-[var(--text-secondary)]">
            <p class="flex flex-wrap items-center gap-1">
                <span>Belum punya akun?</span>
                <a href="{{ route('register') }}" class="inline-flex items-center min-h-[44px] lg:min-h-[28px] px-1 font-semibold text-[var(--accent-text)] underline underline-offset-2">Buat akun baru</a>
            </p>
            <p>
                <a href="{{ route('home') }}" class="inline-flex items-center min-h-[44px] lg:min-h-[28px] text-xs text-[var(--text-muted)] hover:text-[var(--text-primary)] underline underline-offset-2">
                    Lanjut belajar tanpa akun
                </a>
            </p>
        </div>
    </div>
</div>
@endsection
