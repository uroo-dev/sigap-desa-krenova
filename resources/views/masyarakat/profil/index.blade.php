@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Profil — SIGAP')
@section('page-title', 'Profil Masyarakat')
@section('page-subtitle', 'Kelola data diri, NIK, dan informasi akun Anda')

@section('content')
    @php
        $totalLaporan = $user->laporan()->count();
        $laporanSelesai = $user->laporan()->whereIn('status', ['selesai_rt', 'divalidasi_kades'])->count();
        $laporanProses = $user->laporan()->whereIn('status', ['diinstruksikan', 'dalam_proses', 'diajukan_ke_kades'])->count();
    @endphp

    <div class="max-w-4xl space-y-4" data-gsap="fade-up">
        {{-- Navigasi Section Profil --}}
        @include('masyarakat.profil._subnav')

        {{-- Section 1: Ringkasan Profil & Aktivitas --}}
        <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-4 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <span class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-primary-mid to-primary-dark flex items-center justify-center text-white text-xl font-bold shadow-green shrink-0">
                        {{ strtoupper(substr((string) $user->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-heading text-lg sm:text-xl font-extrabold tracking-tightest text-ink truncate">
                                {{ $user->name }}
                            </h2>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-success/10 text-success text-[10.5px] font-bold">
                                <i data-lucide="check-circle-2" class="w-3 h-3 shrink-0"></i>
                                Aktif
                            </span>
                        </div>
                        <p class="text-xs text-ink-soft mt-0.5 truncate">{{ $user->email }}</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-ink-muted tabular-nums">
                            <span>NIK: <strong class="font-mono text-ink">{{ $warga?->nik ?? '-' }}</strong></span>
                            <span aria-hidden="true" class="text-primary/25">&bull;</span>
                            <span>{{ $warga?->rt?->nama ?? ($user->rt?->nama ?? 'RT belum diatur') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Mini Statistik Laporan (3 kolom sejajar) --}}
                <div class="grid grid-cols-3 gap-2 sm:w-64 shrink-0 pt-3 sm:pt-0 border-t sm:border-t-0 border-primary/[0.06]">
                    <div class="rounded-xl bg-primary-softer/70 px-2.5 py-2 text-center">
                        <p class="text-sm font-extrabold text-ink tabular-nums">{{ $totalLaporan }}</p>
                        <p class="text-[10px] font-semibold text-ink-soft">Laporan</p>
                    </div>
                    <div class="rounded-xl bg-warning/10 px-2.5 py-2 text-center">
                        <p class="text-sm font-extrabold text-warning tabular-nums">{{ $laporanProses }}</p>
                        <p class="text-[10px] font-semibold text-warning">Proses</p>
                    </div>
                    <div class="rounded-xl bg-success/10 px-2.5 py-2 text-center">
                        <p class="text-sm font-extrabold text-success tabular-nums">{{ $laporanSelesai }}</p>
                        <p class="text-[10px] font-semibold text-success">Selesai</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Formulir Terpisah per Section --}}
        <form method="POST" action="{{ route('masyarakat.profil.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            {{-- Section 2: Informasi Akun --}}
            <x-card title="Informasi Akun" subtitle="Nama tampilan, email login, dan nomor WhatsApp notifikasi">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Nama Akun" name="name" :value="$user->name" required />
                    <x-input label="Alamat Email" name="email" type="email" :value="$user->email" required />
                    <div class="sm:col-span-2">
                        <x-phone-input label="No. HP / WhatsApp" name="no_hp" :value="$user->no_hp" helper="Dipakai untuk notifikasi status laporan dan pengajuan surat." />
                    </div>
                </div>
            </x-card>

            {{-- Section 3: Identitas Kependudukan --}}
            <x-card title="Identitas Kependudukan" subtitle="Data sesuai KTP untuk verifikasi dan pengajuan layanan surat">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="NIK (16 Digit)" name="nik" :value="$warga?->nik" required helper="Harus 16 digit angka sesuai KTP." />
                    <x-input label="Nama Lengkap (Sesuai KTP)" name="nama_lengkap" :value="$warga?->nama_lengkap" required />
                    <x-select label="Jenis Kelamin" name="jenis_kelamin" required>
                        <option value="L" @selected((string) old('jenis_kelamin', $warga?->jenis_kelamin ?? 'L') === 'L')>Laki-laki</option>
                        <option value="P" @selected((string) old('jenis_kelamin', $warga?->jenis_kelamin ?? 'L') === 'P')>Perempuan</option>
                    </x-select>
                    <x-select label="Status dalam Keluarga" name="status_keluarga" required>
                        @foreach (['kepala_keluarga' => 'Kepala Keluarga', 'istri' => 'Istri', 'anak' => 'Anak', 'lainnya' => 'Lainnya'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status_keluarga', $warga?->status_keluarga ?? 'kepala_keluarga') === $value)>{{ $label }}</option>
                        @endforeach
                    </x-select>
                    <x-input label="Tempat Lahir" name="tempat_lahir" :value="$warga?->tempat_lahir" />
                    <x-input label="Tanggal Lahir" name="tanggal_lahir" type="date" :value="$warga?->tanggal_lahir?->format('Y-m-d')" required />
                    <x-input label="Agama" name="agama" :value="$warga?->agama" />
                    <x-input label="Pekerjaan" name="pekerjaan" :value="$warga?->pekerjaan" />
                </div>
            </x-card>

            <div class="flex items-center justify-end gap-2.5 pt-1">
                <x-button :href="route('masyarakat.dashboard')" :navigate="true" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="save">Simpan Data Diri</x-button>
            </div>
        </form>
    </div>
@endsection