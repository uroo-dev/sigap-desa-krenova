@extends('layouts.guest')

@section('title', 'Masuk — SIGAP')
@section('auth_image', asset('images/landing/hero-desa.jpg'))
@section('auth_eyebrow', 'Portal Terpadu Warga')
@section('auth_heading', 'Selamat Datang Kembali')
@section('auth_subheading', 'Masuk untuk mengakses pengajuan surat digital, memantau aspirasi wilayah, serta kabar resmi pemerintah desa.')

@section('content')
    {{-- Header Form --}}
    <div class="mb-6 text-center">
        <div class="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-softer text-primary ring-1 ring-primary/15 shadow-xs">
            <img src="{{ asset('images/logo/sigap.png') }}" alt="SIGAP" class="h-7 w-7 object-contain">
        </div>
        <h1 class="font-heading text-2xl font-extrabold tracking-tightest text-ink sm:text-[26px]">
            Masuk ke SIGAP
        </h1>
        <p class="mt-1.5 text-[13px] text-ink-soft sm:text-sm">
            Gunakan email terdaftar atau akun Google Anda.
        </p>
    </div>

    {{-- Form Login --}}
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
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

        <div class="flex items-center justify-between gap-2 pt-0.5">
            <label class="flex cursor-pointer items-center gap-2">
                <input
                    type="checkbox"
                    name="remember"
                    class="h-4 w-4 rounded border-primary/25 text-primary focus:ring-primary/30"
                >
                <span class="text-[13px] font-medium text-ink-soft">Ingat saya</span>
            </label>
            <a href="{{ route('password.request') }}" class="text-[13px] font-semibold text-primary transition-colors hover:text-primary-dark hover:underline">
                Lupa kata sandi?
            </a>
        </div>

        <x-button type="submit" variant="primary" size="lg" class="w-full pt-0.5">
            <span>Masuk</span>
            <i data-lucide="arrow-right" class="h-4 w-4"></i>
        </x-button>
    </form>

    {{-- Divider --}}
    <div class="relative my-5">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
            <div class="w-full border-t border-primary/[0.1]"></div>
        </div>
        <div class="relative flex justify-center">
            <span class="bg-white px-3 text-[10px] font-bold uppercase tracking-[0.08em] text-ink-muted">atau lanjut dengan</span>
        </div>
    </div>

    {{-- Google OAuth --}}
    @php
        $googleConfigured = filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    @endphp

    <a
        href="{{ route('auth.google') }}"
        class="flex h-11 w-full items-center justify-center gap-2.5 rounded-full bg-white text-sm font-semibold text-ink ring-1 ring-primary/[0.14] shadow-soft transition-all hover:-translate-y-0.5 hover:bg-primary-softer/40 hover:shadow-lift active:scale-[0.99]"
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
    <p class="mt-6 text-center text-[13px] text-ink-soft sm:text-sm">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-semibold text-primary transition-colors hover:text-primary-dark hover:underline">Daftar sekarang</a>
    </p>
@endsection
