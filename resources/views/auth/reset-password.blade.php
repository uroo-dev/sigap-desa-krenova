@extends('layouts.guest')

@section('title', 'Atur Ulang Kata Sandi — SIGAP')
@section('auth_image', asset('images/landing/cta-desa.jpg'))
@section('auth_eyebrow', 'Keamanan Akun Warga')
@section('auth_heading', 'Buat Kata Sandi Baru')
@section('auth_subheading', 'Gunakan kombinasi huruf dan angka yang kuat untuk menjaga keamanan data kependudukan dan layanan Anda.')

@section('content')
    <div class="mb-6 text-center">
        <div class="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-softer text-primary ring-1 ring-primary/15 shadow-xs">
            <i data-lucide="lock-keyhole" class="h-5 w-5"></i>
        </div>
        <p class="mb-1 text-[10px] font-bold uppercase tracking-[0.08em] text-primary/70">PEMULIHAN AKUN</p>
        <h1 class="font-heading text-2xl font-extrabold leading-tight tracking-tightest text-ink sm:text-[26px]">
            Atur Ulang Kata Sandi
        </h1>
        <p class="mt-1.5 text-[13px] leading-relaxed text-ink-soft sm:text-sm">
            Buat kata sandi baru minimal 8 karakter untuk akun Anda.
        </p>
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
        <x-input label="Kata Sandi Baru" name="password" toggleable placeholder="Minimal 8 karakter" required autocomplete="new-password" />
        <x-input label="Konfirmasi Kata Sandi" name="password_confirmation" toggleable placeholder="Ulangi kata sandi" required autocomplete="new-password" />

        <x-button type="submit" variant="primary" size="lg" class="w-full" icon="key-round">
            Simpan Kata Sandi Baru
        </x-button>
    </form>

    <p class="mt-6 text-center text-[13px] text-ink-soft sm:text-sm">
        <a href="{{ route('login') }}" class="font-semibold text-primary hover:text-primary-dark hover:underline">
            Kembali ke halaman masuk
        </a>
    </p>
@endsection
