@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Data Keluarga — SIGAP')
@section('page-title', 'Data Keluarga')
@section('page-subtitle', 'Kartu keluarga, kepala keluarga, dan anggota keluarga Anda')

@section('content')
    <div
        x-data="{ showAddForm: {{ $errors->any() ? 'true' : 'false' }} }"
        class="space-y-5"
        data-gsap="fade-up"
    >
        {{-- Hero Profile Card --}}
        @include('masyarakat.profil._hero')

        {{-- Pill Tabs --}}
        @include('masyarakat.profil._subnav')

        {{-- Card 1: Kartu Keluarga --}}
        <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
            <div class="flex flex-wrap items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                    <i data-lucide="home" class="h-4 w-4"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="font-heading text-[15px] font-bold text-ink">Kartu Keluarga</h3>
                    <p class="text-[11px] text-ink-soft">Nomor KK dan kepala keluarga terdaftar</p>
                </div>
                <button
                    type="button"
                    @click="showAddForm = !showAddForm"
                    class="inline-flex h-9 items-center gap-1.5 rounded-full bg-gradient-to-b from-primary-mid to-primary-dark px-4 text-xs font-semibold text-white shadow-button transition hover:brightness-110 cursor-pointer"
                >
                    <i data-lucide="user-plus" class="h-3.5 w-3.5"></i>
                    <span x-text="showAddForm ? 'Tutup Form' : 'Tambah Anggota'">Tambah Anggota</span>
                </button>
            </div>
            <div class="p-5">
                @if ($keluarga)
                    <div>
                        <p class="font-heading text-lg font-extrabold tracking-tightest text-ink tabular-nums">
                            {{ $keluarga->masked_no_kk }}
                        </p>
                        <p class="mt-1 text-xs text-ink-soft">
                            Kepala keluarga: <strong class="text-ink">{{ $keluarga->anggota->firstWhere('status_keluarga', 'kepala_keluarga')?->nama_lengkap ?? $user->name }}</strong>
                        </p>
                    </div>
                @else
                    <x-empty-state
                        icon="users"
                        title="Belum Ada Kartu Keluarga"
                        description="Kartu keluarga akan dibuat otomatis saat pengajuan surat atau data diri lengkap."
                    />
                @endif
            </div>
        </div>

        {{-- Collapsible Form: Tambah Anggota --}}
        <div x-show="showAddForm" x-cloak x-transition>
            <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
                <div class="flex items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                        <i data-lucide="user-plus" class="h-4 w-4"></i>
                    </div>
                    <div>
                        <h3 class="font-heading text-[15px] font-bold text-ink">Tambah Anggota Keluarga</h3>
                        <p class="text-[11px] text-ink-soft">Lengkapi data anggota keluarga baru</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('masyarakat.profil.keluarga.store') }}" class="p-5 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <x-input label="NIK Anggota (16 Digit)" name="nik" required helper="Gunakan NIK kepala keluarga atau NIK anggota baru." />
                        <x-input label="Nama Lengkap" name="nama_lengkap" required />
                        <x-select label="Jenis Kelamin" name="jenis_kelamin" required>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </x-select>
                        <x-input label="Tanggal Lahir" name="tanggal_lahir" type="date" required />
                        <x-input label="Tempat Lahir" name="tempat_lahir" />
                        <x-input label="Agama" name="agama" />
                        <x-input label="Pekerjaan" name="pekerjaan" />
                        <x-select label="Status Hubungan" name="status_keluarga" required>
                            @foreach (['kepala_keluarga' => 'Kepala Keluarga', 'istri' => 'Istri', 'anak' => 'Anak', 'lainnya' => 'Lainnya'] as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-select>
                        <div class="md:col-span-2">
                            <x-textarea label="Alamat Anggota" name="alamat" rows="2" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2.5 pt-3 border-t border-primary/[0.06]">
                        <button type="button" @click="showAddForm = false" class="h-10 px-4 rounded-full bg-white ring-1 ring-primary/15 text-xs font-semibold text-ink-soft hover:text-ink cursor-pointer">
                            Batal
                        </button>
                        <x-button type="submit" variant="primary" size="md" icon="user-plus">Tambah Anggota</x-button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Card 2: Daftar Anggota Keluarga --}}
        <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
            <div class="flex items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                    <i data-lucide="users" class="h-4 w-4"></i>
                </div>
                <div>
                    <h3 class="font-heading text-[15px] font-bold text-ink">Daftar Anggota Keluarga</h3>
                    <p class="text-[11px] text-ink-soft">Anggota yang tercatat pada kartu keluarga</p>
                </div>
            </div>
            <div class="p-5">
                @if ($keluarga && $keluarga->anggota->isNotEmpty())
                    <div class="divide-y divide-primary/[0.06]">
                        @foreach ($keluarga->anggota as $anggota)
                            <div class="py-3.5 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold text-sm text-ink">{{ $anggota->nama_lengkap }}</p>
                                    <p class="text-xs text-ink-soft mt-0.5 tabular-nums">
                                        {{ $anggota->masked_nik }} &bull; {{ $anggota->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }} &bull; {{ $anggota->tanggal_lahir?->format('d M Y') }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button
                                        type="button"
                                        x-on:click="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-anggota-{{ $anggota->id }}' }))"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white text-xs font-semibold text-primary ring-1 ring-primary/20 hover:bg-primary-light/60 shadow-soft cursor-pointer transition-colors"
                                    >
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                        <span>Edit</span>
                                    </button>

                                    <form method="POST" action="{{ route('masyarakat.profil.keluarga.destroy', $anggota) }}" onsubmit="return confirm('Hapus anggota keluarga ini dari kartu keluarga?')">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            aria-label="Hapus anggota"
                                            title="Hapus anggota"
                                            class="w-8 h-8 rounded-full inline-flex items-center justify-center text-ink-muted hover:text-danger hover:bg-danger/10 transition cursor-pointer"
                                        >
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <x-empty-state
                        icon="users"
                        title="Belum Ada Anggota"
                        description="Tambahkan anggota keluarga pertama Anda untuk melengkapi data kependudukan."
                    />
                @endif
            </div>
        </div>
    </div>

    @php
        $anggotaKeluargaList = $keluarga?->anggota ?? collect();
    @endphp

    @foreach ($anggotaKeluargaList as $anggota)
        <x-modal
            name="edit-anggota-{{ $anggota->id }}"
            :show="false"
            :title="'Edit Anggota — '.$anggota->nama_lengkap"
            :subtitle="'Perbarui data anggota keluarga dengan NIK 16 digit'"
        >
            <form method="POST" action="{{ route('masyarakat.profil.keluarga.update', $anggota) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="NIK (16 Digit)" name="nik" :value="$anggota->nik" required />
                    <x-input label="Nama Lengkap" name="nama_lengkap" :value="$anggota->nama_lengkap" required />
                    <x-select label="Jenis Kelamin" name="jenis_kelamin" required>
                        <option value="L" @selected((string) $anggota->jenis_kelamin === 'L')>Laki-laki</option>
                        <option value="P" @selected((string) $anggota->jenis_kelamin === 'P')>Perempuan</option>
                    </x-select>
                    <x-input label="Tanggal Lahir" name="tanggal_lahir" type="date" :value="$anggota->tanggal_lahir?->format('Y-m-d')" required />
                    <x-input label="Tempat Lahir" name="tempat_lahir" :value="$anggota->tempat_lahir" />
                    <x-input label="Agama" name="agama" :value="$anggota->agama" />
                    <x-input label="Pekerjaan" name="pekerjaan" :value="$anggota->pekerjaan" />
                    <x-select label="Status Hubungan" name="status_keluarga" required>
                        @foreach (['kepala_keluarga' => 'Kepala Keluarga', 'istri' => 'Istri', 'anak' => 'Anak', 'lainnya' => 'Lainnya'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) $anggota->status_keluarga === $value)>{{ $label }}</option>
                        @endforeach
                    </x-select>
                    <x-textarea label="Alamat Anggota" name="alamat" :value="$anggota->alamat" rows="2" />
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                    <x-button type="button" x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: 'edit-anggota-{{ $anggota->id }}' }))" variant="outline" size="md">Batal</x-button>
                    <x-button type="submit" variant="primary" size="md" icon="save">Simpan Perubahan</x-button>
                </div>
            </form>
        </x-modal>
    @endforeach
@endsection
