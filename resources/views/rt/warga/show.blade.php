@extends('layouts.dashboard-rt')

@section('title', "Detail Warga {$warga->nama_lengkap} — SIGAP")
@section('page-title', $warga->nama_lengkap)
@section('page-subtitle', 'Data kependudukan wilayah RT & pencatatan mutasi warga')

@section('content')
    <div
        x-data="{
            mobileTab: '{{ $errors->any() ? 'mutasi' : 'detail' }}',
            isDesktop: window.innerWidth >= 1024
        }"
        @resize.window="isDesktop = window.innerWidth >= 1024"
        class="space-y-4"
        data-gsap="fade-up"
    >
        {{-- Top Bar: Kembali + Status --}}
        <div class="flex items-center justify-between gap-3">
            <x-button :href="route('rt.warga.index')" :navigate="true" variant="outline" size="sm" icon="arrow-left">
                Kembali
            </x-button>

            <x-badge :tone="$warga->status_kependudukan === 'aktif' ? 'success' : ($warga->status_kependudukan === 'pindah' ? 'warning' : 'neutral')">
                Status: {{ ucfirst($warga->status_kependudukan) }}
            </x-badge>
        </div>

        {{-- Segmented Tab Switcher Mobile/Tablet (< lg) --}}
        <div class="grid lg:hidden grid-cols-3 gap-1 p-1 rounded-full bg-white/85 ring-1 ring-primary/[0.08] shadow-soft text-xs font-semibold">
            <button
                type="button"
                @click="mobileTab = 'detail'"
                :class="mobileTab === 'detail' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Identitas
            </button>
            <button
                type="button"
                @click="mobileTab = 'mutasi'"
                :class="mobileTab === 'mutasi' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Catat Mutasi
            </button>
            <button
                type="button"
                @click="mobileTab = 'riwayat'"
                :class="mobileTab === 'riwayat' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Riwayat
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
            {{-- Kolom Kiri (Desktop): Identitas Kependudukan & Riwayat Mutasi --}}
            <div class="lg:col-span-7 space-y-4">
                <div x-show="isDesktop || mobileTab === 'detail'" class="space-y-4">
                    <x-card title="Identitas Kependudukan">
                        <dl class="divide-y divide-primary/[0.06] text-xs sm:text-sm">
                            <div class="py-2.5 flex items-center justify-between gap-4">
                                <dt class="text-ink-soft">Nama Lengkap</dt>
                                <dd class="font-semibold text-ink text-right">{{ $warga->nama_lengkap }}</dd>
                            </div>
                            <div class="py-2.5 flex items-center justify-between gap-4">
                                <dt class="text-ink-soft">Nomor KK</dt>
                                <dd class="font-mono text-ink text-right">{{ $warga->keluarga?->no_kk ?? '-' }}</dd>
                            </div>
                            <div class="py-2.5 flex items-center justify-between gap-4">
                                <dt class="text-ink-soft">Tempat / Tanggal Lahir</dt>
                                <dd class="text-ink text-right tabular-nums">
                                    {{ $warga->tempat_lahir ?? '-' }}{{ $warga->tanggal_lahir ? ', ' . $warga->tanggal_lahir->format('d M Y') : '' }}
                                </dd>
                            </div>
                            <div class="py-2.5 flex items-center justify-between gap-4">
                                <dt class="text-ink-soft">Jenis Kelamin</dt>
                                <dd class="text-ink text-right">{{ $warga->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
                            </div>
                            <div class="py-2.5 flex items-center justify-between gap-4">
                                <dt class="text-ink-soft">Agama</dt>
                                <dd class="text-ink text-right">{{ $warga->agama ?? '-' }}</dd>
                            </div>
                            <div class="py-2.5 flex items-center justify-between gap-4">
                                <dt class="text-ink-soft">Pekerjaan</dt>
                                <dd class="text-ink text-right">{{ $warga->pekerjaan ?? '-' }}</dd>
                            </div>
                            <div class="py-2.5 flex items-start justify-between gap-4">
                                <dt class="text-ink-soft shrink-0">Alamat Domisili</dt>
                                <dd class="text-ink text-right">{{ $warga->alamat ?? ($warga->rt?->nama ?? '-') }}</dd>
                            </div>
                        </dl>
                    </x-card>

                    @if ($warga->keluarga && $warga->keluarga->anggota->isNotEmpty())
                        <x-card title="Anggota Keluarga (Satu KK)">
                            <div class="divide-y divide-primary/[0.06] text-xs">
                                @foreach ($warga->keluarga->anggota as $anggota)
                                    <div class="py-2.5 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink truncate">{{ $anggota->nama_lengkap }}</p>
                                            <p class="text-[11px] text-ink-soft">
                                                {{ $anggota->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                                @if ($anggota->tanggal_lahir)
                                                    &bull; {{ $anggota->tanggal_lahir->format('d M Y') }}
                                                @endif
                                            </p>
                                        </div>
                                        @if ($anggota->status_keluarga)
                                            <x-badge tone="neutral">{{ ucwords(str_replace('_', ' ', $anggota->status_keluarga)) }}</x-badge>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </x-card>
                    @endif
                </div>

                <div x-show="isDesktop || mobileTab === 'riwayat'" x-cloak>
                    <x-card title="Riwayat Mutasi Kependudukan">
                        @if ($warga->mutasi->isEmpty())
                            <p class="text-xs text-ink-soft">Belum ada riwayat mutasi untuk warga ini.</p>
                        @else
                            <div class="space-y-3 border-l-2 border-primary/15 pl-4 ml-1.5">
                                @foreach ($warga->mutasi as $mutasi)
                                    <div class="relative">
                                        <span class="w-2.5 h-2.5 rounded-full bg-primary ring-4 ring-white absolute -left-[22px] top-1"></span>
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-xs font-bold uppercase text-primary">{{ str_replace('_', ' ', (string) $mutasi->tipe) }}</span>
                                            <span class="text-[11px] font-mono text-ink-muted tabular-nums">{{ $mutasi->tanggal?->format('d M Y') }}</span>
                                        </div>
                                        <p class="mt-0.5 text-xs text-ink">{{ $mutasi->keterangan ?? 'Tidak ada keterangan tambahan.' }}</p>
                                        <p class="mt-0.5 text-[11px] text-ink-soft">Oleh: {{ $mutasi->user?->name ?? 'Sistem' }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </x-card>
                </div>
            </div>

            {{-- Kolom Kanan (Desktop) / Tab "Catat Mutasi" (Mobile) --}}
            <div x-show="isDesktop || mobileTab === 'mutasi'" x-cloak class="lg:col-span-5">
                <x-card title="Catat Mutasi Warga">
                    <form method="POST" action="{{ route('rt.warga.mutasi', $warga) }}" class="space-y-3.5">
                        @csrf
                        <div>
                            <label for="mutasi-tipe" class="block text-xs font-semibold text-ink mb-1.5">Jenis Mutasi <span class="text-danger">*</span></label>
                            <select id="mutasi-tipe" name="tipe" required class="w-full h-11 px-3.5 rounded-xl bg-white ring-1 ring-primary/[0.15] text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                                <option value="lahir">Kelahiran / Penambahan Anggota</option>
                                <option value="wafat">Wafat / Meninggal Dunia</option>
                                <option value="pindah_masuk">Pindah Masuk</option>
                                <option value="pindah_keluar">Pindah Keluar</option>
                            </select>
                        </div>

                        <x-input label="Tanggal Peristiwa" name="tanggal" type="date" :value="old('tanggal', now()->toDateString())" required />
                        <x-textarea label="Keterangan Tambahan (Opsional)" name="keterangan" rows="3" placeholder="Contoh: Pindah domisili ke luar kecamatan per surat pengantar..." />

                        <x-button type="submit" variant="primary" size="md" icon="save" class="w-full">
                            Simpan Catatan Mutasi
                        </x-button>
                    </form>
                </x-card>
            </div>
        </div>
    </div>
@endsection
