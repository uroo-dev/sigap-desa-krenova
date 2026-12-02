@extends('layouts.dashboard-rt')

@php
    use Illuminate\Support\Facades\Storage;
    $hasTtd = filled($user->ttd_path) && Storage::disk('public')->exists($user->ttd_path);
@endphp

@section('title', 'Profil Ketua RT — SIGAP')
@section('page-title', 'Profil &amp; Tanda Tangan Ketua RT')
@section('page-subtitle', 'Kelola informasi akun, buat tanda tangan pengantar langsung di web, dan atur kata sandi')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start" data-gsap="fade-up">
        <div class="lg:col-span-7">
            <x-card title="Data Akun &amp; Tanda Tangan Digital RT" subtitle="Wilayah tugas: {{ $user->wilayah?->nama ?? '-' }}">
                <form method="POST" action="{{ route('rt.profil.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <x-input label="Nama Lengkap" name="name" :value="old('name', $user->name)" class="text-base sm:text-sm" required />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input label="Email" name="email" type="email" :value="old('email', $user->email)" class="text-base sm:text-sm" required />
                        <x-input label="Nomor HP / WhatsApp" name="no_hp" :value="old('no_hp', $user->no_hp)" class="text-base sm:text-sm" placeholder="08..." />
                    </div>

                    <div class="pt-1">
                        <x-signature-pad
                            name="ttd_data"
                            label="Kanvas Tanda Tangan Ketua RT"
                            :existingUrl="$hasTtd ? Storage::disk('public')->url($user->ttd_path) : null"
                            hapusName="hapus_ttd"
                        />
                        @error('ttd_data') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                        @error('ttd') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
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
