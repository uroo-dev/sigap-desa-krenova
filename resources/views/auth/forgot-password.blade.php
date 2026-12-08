@extends('layouts.guest')

@section('title', 'Lupa Kata Sandi — SIGAP')

@section('content')
    <div class="mb-5 sm:mb-6">
        <p class="uppercase tracking-[0.08em] text-[10px] sm:text-[10.5px] font-bold text-primary/55 mb-1">PEMULIHAN AKUN</p>
        <h1 class="font-heading text-[22px] leading-[1.2] sm:text-2xl font-extrabold tracking-tightest text-ink">Lupa Kata Sandi</h1>
        <p class="mt-1.5 text-[13px] sm:text-sm text-ink-soft leading-relaxed">Masukkan email akun Anda untuk menerima tautan atur ulang kata sandi.</p>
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

    <p class="mt-5 sm:mt-6 text-center text-[13px] sm:text-sm text-ink-soft">
        <a href="{{ route('login') }}" class="font-semibold text-primary hover:text-primary-dark">Kembali ke halaman masuk</a>
    </p>
@endsection
