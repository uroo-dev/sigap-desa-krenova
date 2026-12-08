@extends('layouts.guest')

@section('title', 'Masuk — SIGAP')

@section('content')
    {{-- Header --}}
    <div class="mb-8 text-center">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-primary-light/80 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.08em] text-primary ring-1 ring-primary/15">
            <i data-lucide="shield-check" class="h-3 w-3"></i>
            Portal Warga
        </span>
        <h1 class="font-heading mt-3 text-2xl sm:text-[28px] font-extrabold tracking-tightest text-ink">
            Masuk ke Akun Anda
        </h1>
        <p class="mt-2 text-[13px] sm:text-sm text-ink-soft">
            Akses layanan pelaporan, persuratan, dan profil warga desa.
        </p>
    </div>

    {{-- Form Login --}}
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <x-input
            label="Alamat Email"
            name="email"
            type="email"
            autocomplete="email"
            placeholder="nama@email.com"
            :required="true"
        />

        <x-input
            label="Kata Sandi"
            name="password"
            toggleable
            autocomplete="current-password"
            placeholder="••••••••"
            :required="true"
        />

        <div class="flex items-center justify-between pt-1">
            <label class="flex cursor-pointer items-center gap-2">
                <input
                    type="checkbox"
                    name="remember"
                    class="h-4 w-4 rounded border-primary/20 text-primary focus:ring-primary/30"
                >
                <span class="text-[13px] font-medium text-ink-soft">Ingat saya</span>
            </label>
            <a href="{{ route('password.request') }}" class="text-[13px] font-semibold text-primary transition-colors hover:text-primary-dark hover:underline">
                Lupa kata sandi?
            </a>
        </div>

        <x-button type="submit" variant="primary" size="lg" class="w-full">
            Masuk
            <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </x-button>
    </form>

    {{-- Divider --}}
    <div class="relative my-6">
        <div class="absolute inset-0 flex items-center">
            <div class="w-full border-t border-primary/[0.08]"></div>
        </div>
        <div class="relative flex justify-center">
            <span class="bg-transparent px-3 text-[10px] font-bold uppercase tracking-[0.08em] text-ink-muted">atau lanjut dengan</span>
        </div>
    </div>

    {{-- Google OAuth --}}
    @php
        $googleConfigured = filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    @endphp

    <a
        href="{{ route('auth.google') }}"
        class="flex h-12 w-full items-center justify-center gap-2.5 rounded-full bg-white text-sm font-semibold text-ink ring-1 ring-primary/[0.12] shadow-soft transition-all hover:-translate-y-0.5 hover:shadow-lift active:scale-[0.99]"
    >
        <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z" />
            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z" />
            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z" />
            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z" />
        </svg>
        <span>Masuk dengan Google</span>
    </a>

    @if (! $googleConfigured)
        <p class="mt-2.5 text-center text-[11px] font-medium leading-relaxed text-warning">
            Google OAuth belum dikonfigurasi pada server.
        </p>
    @endif

    {{-- Register Link --}}
    <p class="mt-8 text-center text-[13px] sm:text-sm text-ink-soft">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-primary transition-colors hover:text-primary-dark hover:underline">Daftar sekarang</a>
    </p>
@endsection
