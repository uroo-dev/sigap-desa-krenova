@extends('layouts.guest')

@section('title', 'Atur Ulang Kata Sandi — SIGAP')

@section('content')
    <div class="mb-5 sm:mb-6">
        <p class="uppercase tracking-[0.08em] text-[10px] sm:text-[10.5px] font-bold text-primary/55 mb-1">PEMULIHAN AKUN</p>
        <h1 class="font-heading text-[22px] leading-[1.2] sm:text-2xl font-extrabold tracking-tightest text-ink">Atur Ulang Kata Sandi</h1>
        <p class="mt-1.5 text-[13px] sm:text-sm text-ink-soft leading-relaxed">Buat kata sandi baru minimal 8 karakter untuk akun Anda.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-input
            label="Alamat Email"
            name="email"
            type="email"
            :value="$email"
            inputmode="email"
            autocapitalize="none"
            spellcheck="false"
            required
            autocomplete="email"
        />
        <x-input label="Kata Sandi Baru" name="password" type="password" placeholder="Minimal 8 karakter" required autocomplete="new-password" />
        <x-input label="Konfirmasi Kata Sandi" name="password_confirmation" type="password" placeholder="Ulangi kata sandi" required autocomplete="new-password" />

        <x-button type="submit" variant="primary" size="lg" class="w-full" icon="key-round">
            Simpan Kata Sandi Baru
        </x-button>
    </form>

    <p class="mt-5 sm:mt-6 text-center text-[13px] sm:text-sm text-ink-soft">
        <a href="{{ route('login') }}" class="font-semibold text-primary hover:text-primary-dark">Kembali ke halaman masuk</a>
    </p>
@endsection
