@extends('layouts.dashboard-rt')

@php
    use Illuminate\Support\Facades\Storage;
@endphp

@section('title', 'Profil Ketua RT — SIGAP')
@section('page-title', 'Profil &amp; Spesimen TTD Ketua RT')
@section('page-subtitle', 'Kelola informasi akun, spesimen tanda tangan pengantar, dan keamanan kata sandi')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start" data-gsap="fade-up">
        <div class="lg:col-span-7">
            <x-card title="Data Akun &amp; Spesimen Tanda Tangan" subtitle="Wilayah tugas: {{ $user->wilayah?->nama ?? '-' }}">
                <form method="POST" action="{{ route('rt.profil.update') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <x-input label="Nama Lengkap" name="name" :value="old('name', $user->name)" class="text-base sm:text-sm" required />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input label="Email" name="email" type="email" :value="old('email', $user->email)" class="text-base sm:text-sm" required />
                        <x-input label="Nomor HP / WhatsApp" name="no_hp" :value="old('no_hp', $user->no_hp)" class="text-base sm:text-sm" placeholder="08..." />
                    </div>

                    <div class="p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] space-y-3">
                        <label for="ttd-rt-input" class="block text-xs font-semibold text-ink">Unggah Spesimen TTD Pengantar RT (PNG/JPG, maks. 1 MB)</label>
                        @if ($user->ttd_path && Storage::disk('public')->exists($user->ttd_path))
                            <div class="flex items-center gap-4">
                                <img src="{{ Storage::disk('public')->url($user->ttd_path) }}" alt="TTD Ketua RT" class="h-20 bg-white rounded-xl p-2 ring-1 ring-primary/15 object-contain">
                                <label class="inline-flex items-center gap-2 text-xs text-danger cursor-pointer font-medium">
                                    <input type="checkbox" name="hapus_ttd" value="1" class="rounded border-danger/40 text-danger">
                                    <span>Hapus TTD saat disimpan</span>
                                </label>
                            </div>
                        @endif
                        <input id="ttd-rt-input" type="file" name="ttd" accept="image/png,image/jpeg" class="block w-full text-sm text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-primary-light file:text-primary file:font-semibold">
                        @error('ttd') <p class="text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <x-button type="submit" variant="primary" size="md" icon="save" class="w-full sm:w-auto min-h-[44px]">
                        Simpan Perubahan Profil
                    </x-button>
                </form>
            </x-card>
        </div>

        <div class="lg:col-span-5">
            <x-card title="Ubah Kata Sandi" subtitle="Gunakan minimal 8 karakter untuk keamanan akun Ketua RT">
                <form method="POST" action="{{ route('rt.profil.password') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <x-input label="Kata Sandi Baru" name="password" type="password" class="text-base sm:text-sm" required />
                    <x-input label="Konfirmasi Kata Sandi Baru" name="password_confirmation" type="password" class="text-base sm:text-sm" required />

                    <x-button type="submit" variant="secondary" size="md" icon="key" class="w-full min-h-[44px]">
                        Perbarui Kata Sandi
                    </x-button>
                </form>
            </x-card>
        </div>
    </div>
@endsection
