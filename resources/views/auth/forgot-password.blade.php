@extends('layouts.guest')

@section('title', 'Lupa Kata Sandi — SIGAP')
@section('auth_image', asset('images/landing/cta-desa.jpg'))
@section('auth_eyebrow', 'Pemulihan Akses Akun')
@section('auth_heading', 'Pulihkan Akses Anda')
@section('auth_subheading', 'Masukkan alamat email akun warga Anda untuk menerima tautan pengaturan ulang kata sandi secara aman.')

@section('content')
    <div class="mb-6 text-center">
        <div class="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-softer text-primary ring-1 ring-primary/15 shadow-xs">
            <i data-lucide="key-round" class="h-5 w-5"></i>
        </div>
        <p class="mb-1 text-[10px] font-bold uppercase tracking-[0.08em] text-primary/70">PEMULIHAN AKUN</p>
        <h1 class="font-heading text-2xl font-extrabold leading-tight tracking-tightest text-ink sm:text-[26px]">
            Lupa Kata Sandi
        </h1>
        <p class="mt-1.5 text-[13px] leading-relaxed text-ink-soft sm:text-sm">
            Kami akan mengirimkan tautan atur ulang kata sandi ke email Anda.
        </p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <x-input
            label="Alamat Email"
            name="email"
            type="email"
            placeholder="nama@email.com"
            inputmode="email"
            autocapitalize="none"
            spellcheck="false"
            required
            autocomplete="email"
        />
        <x-button type="submit" variant="primary" size="lg" class="w-full" icon="mail">
            Kirim Tautan Reset
        </x-button>
    </form>

    <p class="mt-6 text-center text-[13px] text-ink-soft sm:text-sm">
        <a href="{{ route('login') }}" class="font-semibold text-primary hover:text-primary-dark hover:underline">
            Kembali ke halaman masuk
        </a>
    </p>
@endsection
