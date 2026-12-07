@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Ubah Kata Sandi — SIGAP')
@section('page-title', 'Ubah Kata Sandi')
@section('page-subtitle', 'Ganti kata sandi akun Anda (minimal 8 karakter, kombinasi huruf dan angka)')

@section('content')
    <div class="max-w-4xl space-y-4" data-gsap="fade-up">
        @include('masyarakat.profil._subnav')

        <form method="POST" action="{{ route('masyarakat.profil.password.update') }}" class="max-w-xl space-y-4">
            @csrf
            @method('PUT')

            <x-card title="Keamanan & Kata Sandi" subtitle="Gunakan minimal 8 karakter dengan kombinasi huruf dan angka">
                <div class="space-y-4">
                    <x-input label="Kata Sandi Lama" name="current_password" type="password" required helper="Masukkan kata sandi akun saat ini." />
                    <x-input label="Kata Sandi Baru" name="password" type="password" required helper="Minimal 8 karakter, kombinasi huruf dan angka." />
                    <x-input label="Konfirmasi Kata Sandi Baru" name="password_confirmation" type="password" required />
                </div>
            </x-card>

            <div class="flex justify-end gap-2.5 pt-1">
                <x-button :href="route('masyarakat.profil.index')" :navigate="true" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="key-round">Simpan Kata Sandi</x-button>
            </div>
        </form>
    </div>
@endsection
