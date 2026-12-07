@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Profil — SIGAP')
@section('page-title', 'Profil Masyarakat')
@section('page-subtitle', 'Kelola data diri, NIK, dan informasi akun Anda')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- Hero Profile Card --}}
        @include('masyarakat.profil._hero')

        {{-- Pill Tabs --}}
        @include('masyarakat.profil._subnav')

        {{-- Formulir Terpisah per Section --}}
        <form id="form-data-pribadi" method="POST" action="{{ route('masyarakat.profil.update') }}" class="fade-in space-y-4">
            @csrf
            @method('PUT')

            {{-- Card 1: Data Pribadi --}}
            <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
                <div class="flex items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                        <i data-lucide="user-round" class="h-4 w-4"></i>
                    </div>
                    <div>
                        <h3 class="font-heading text-[15px] font-bold text-ink">Data Pribadi</h3>
                        <p class="text-[11px] text-ink-soft">Informasi dasar akun Anda</p>
                    </div>
                </div>
                <div class="p-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="profil-name" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-ink-soft">
                                Nama Lengkap <span class="text-danger">*</span>
                            </label>
                            <input
                                id="profil-name"
                                type="text"
                                name="name"
                                value="{{ old('name', $user->name) }}"
                                required
                                class="h-11 w-full rounded-xl border-2 border-primary/15 bg-white px-3.5 text-[14px] text-ink focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15"
                            />
                            @error('name') <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="profil-email" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-ink-soft">
                                Email <span class="text-danger">*</span>
                            </label>
                            <input
                                id="profil-email"
                                type="email"
                                name="email"
                                value="{{ old('email', $user->email) }}"
                                required
                                class="h-11 w-full rounded-xl border-2 border-primary/15 bg-white px-3.5 text-[14px] text-ink focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15"
                            />
                            @error('email') <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <x-phone-input label="Nomor HP" name="no_hp" :value="$user->no_hp" helper="Dipakai untuk notifikasi status laporan dan pengajuan surat." />
                        </div>

                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-ink-soft">Wilayah RT / Role</label>
                            <input
                                type="text"
                                value="{{ $warga?->rt?->nama ?? ($user->wilayah?->nama ?? 'Belum diatur') }} — Masyarakat Desa"
                                disabled
                                class="h-11 w-full rounded-xl border-2 border-primary/[0.08] bg-canvas/60 px-3.5 text-[14px] text-ink-soft cursor-not-allowed"
                            />
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 2: Identitas Kependudukan --}}
            <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
                <div class="flex items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                        <i data-lucide="id-card" class="h-4 w-4"></i>
                    </div>
                    <div>
                        <h3 class="font-heading text-[15px] font-bold text-ink">Identitas Kependudukan</h3>
                        <p class="text-[11px] text-ink-soft">Data resmi sesuai KTP untuk verifikasi layanan surat</p>
                    </div>
                </div>
                <div class="p-5">
                    <div class="grid gap-4 sm:grid-cols-2">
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
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-1">
                <x-button :href="route('masyarakat.dashboard')" :navigate="true" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="save">Simpan Data Diri</x-button>
            </div>
        </form>

        {{-- Card 3: Zona Bahaya --}}
        <div x-data="{ openConfirm: false }" class="rounded-2xl bg-white shadow-soft ring-1 ring-danger/15 p-5">
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-danger/10 text-danger ring-1 ring-danger/15">
                    <i data-lucide="alert-triangle" class="h-4 w-4"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="font-heading text-[14px] font-bold text-ink">Nonaktifkan Akun</h3>
                    <p class="mt-0.5 text-[12px] text-ink-soft leading-relaxed">
                        Akun Anda akan dinonaktifkan dan tidak bisa login. Data laporan dan surat tetap tersimpan aman dan dapat diaktifkan kembali oleh Admin desa.
                    </p>

                    <button
                        type="button"
                        x-show="!openConfirm"
                        @click="openConfirm = true"
                        class="mt-3 inline-flex h-9 items-center gap-1.5 rounded-full bg-danger/10 px-4 text-[12px] font-semibold text-danger ring-1 ring-danger/20 transition hover:bg-danger/15 cursor-pointer"
                    >
                        <i data-lucide="user-x" class="h-3.5 w-3.5"></i>
                        <span>Nonaktifkan Akun</span>
                    </button>

                    <form
                        x-show="openConfirm"
                        x-cloak
                        method="POST"
                        action="{{ route('masyarakat.profil.deactivate') }}"
                        class="mt-3 rounded-xl bg-danger/5 p-3.5 ring-1 ring-danger/15 space-y-3"
                    >
                        @csrf
                        <label class="flex items-start gap-2 text-xs text-ink cursor-pointer">
                            <input type="checkbox" name="confirm_deactivate" value="1" required class="mt-0.5 rounded border-danger/40 text-danger focus:ring-danger/30">
                            <span>Saya yakin ingin menonaktifkan akun ini dan keluar dari sistem.</span>
                        </label>
                        @error('confirm_deactivate') <p class="text-xs text-danger font-medium">{{ $message }}</p> @enderror

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="submit"
                                class="inline-flex h-8 items-center gap-1.5 rounded-full bg-danger px-4 text-xs font-semibold text-white hover:bg-red-700 cursor-pointer"
                            >
                                Ya, Nonaktifkan
                            </button>
                            <button
                                type="button"
                                @click="openConfirm = false"
                                class="inline-flex h-8 items-center rounded-full bg-white px-3.5 text-xs font-semibold text-ink-soft ring-1 ring-primary/15 cursor-pointer"
                            >
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection