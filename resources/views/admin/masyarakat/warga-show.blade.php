@extends('layouts.admin')

@section('title', 'Detail Warga — Admin SIGAP')
@section('page-title', 'Detail Penduduk')
@section('page-subtitle', $warga->nama_lengkap)

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('admin.masyarakat.index')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Data Masyarakat
            </x-button>
            <div class="flex flex-wrap items-center gap-2">
                @if ($warga->keluarga)
                    <x-button :href="route('admin.masyarakat.keluarga.show', $warga->keluarga)" :navigate="true" variant="secondary" size="md" icon="home">
                        Lihat Kartu Keluarga
                    </x-button>
                @endif
                <x-button :href="route('admin.masyarakat.warga.preview', $warga)" target="_blank" variant="outline" size="md" icon="printer">
                    Pratinjau &amp; Cetak KTP / F-1.01
                </x-button>
                <x-button :href="route('admin.masyarakat.warga.edit', $warga)" :navigate="true" variant="primary" size="md" icon="pencil">
                    Edit Data Warga
                </x-button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-7">
                <x-card title="Biodata Penduduk (Standar SIAK)" subtitle="Akses NIK &amp; KTP lengkap tercatat otomatis pada log keamanan">
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between items-center gap-4 py-2 border-b border-primary/[0.06]" x-data="{ showNik: true }">
                            <dt class="text-ink-soft">NIK</dt>
                            <dd class="inline-flex items-center gap-2 font-mono font-bold text-ink tabular-nums">
                                @if ($canViewFullNik)
                                    <span x-text="showNik ? '{{ $warga->nik }}' : '{{ $warga->masked_nik }}'">{{ $warga->nik }}</span>
                                    <button
                                        type="button"
                                        @click="showNik = !showNik"
                                        :title="showNik ? 'Sembunyikan NIK' : 'Tampilkan NIK lengkap'"
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-full text-ink-muted hover:text-primary hover:bg-primary-light/70 transition cursor-pointer"
                                    >
                                        <i x-show="!showNik" x-cloak data-lucide="eye" class="w-4 h-4"></i>
                                        <i x-show="showNik" data-lucide="eye-off" class="w-4 h-4"></i>
                                    </button>
                                @else
                                    <span>{{ $warga->masked_nik }}</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Nama Lengkap</dt>
                            <dd class="font-semibold text-ink">{{ $warga->nama_lengkap }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Jenis Kelamin</dt>
                            <dd class="text-ink">{{ $warga->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Tempat / Tanggal Lahir</dt>
                            <dd class="text-ink">{{ $warga->tempat_lahir ?? '-' }}, {{ $warga->tanggal_lahir?->format('d/m/Y') }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Agama / Gol. Darah / WN</dt>
                            <dd class="text-ink">{{ $warga->agama ?? '-' }} · {{ $warga->golongan_darah ?? '-' }} · {{ $warga->kewarganegaraan ?? 'WNI' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Pendidikan / Pekerjaan</dt>
                            <dd class="text-ink">{{ $warga->pendidikan ?? '-' }} · {{ $warga->pekerjaan ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Status Perkawinan</dt>
                            <dd class="text-ink">{{ $warga->status_perkawinan ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Hubungan Keluarga</dt>
                            <dd class="text-ink">{{ $warga->status_keluarga_label }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Wilayah (RT / RW / Dusun)</dt>
                            <dd class="text-ink text-right">
                                {{ $warga->rt?->nama ?? '-' }}
                                @if ($warga->rt?->parent) · {{ $warga->rt->parent->nama }}@endif
                                @if ($warga->rt?->dusun) · {{ $warga->rt->dusun->nama }}@endif
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">No. Akta Lahir / Nikah</dt>
                            <dd class="font-mono text-xs text-ink">{{ $warga->no_akta_lahir ?: '-' }} / {{ $warga->no_akta_nikah ?: '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Inklusi / Disabilitas</dt>
                            <dd class="text-ink">{{ $warga->disabilitas ?? 'Tidak Ada' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2">
                            <dt class="text-ink-soft">Status Kependudukan</dt>
                            <dd><x-badge tone="primary">{{ $warga->status_kependudukan_label }}</x-badge></dd>
                        </div>
                    </dl>

                    @if ($warga->foto_ktp && $canViewFullNik)
                        <div class="mt-4 pt-4 border-t border-primary/[0.06]">
                            <x-button :href="route('admin.masyarakat.warga.ktp', $warga)" target="_blank" variant="outline" size="sm" icon="id-card">
                                Buka Berkas Foto KTP (Privat)
                            </x-button>
                        </div>
                    @endif
                </x-card>
            </div>

            <div class="lg:col-span-5">
                <x-card title="Catat &amp; Riwayat Mutasi" subtitle="Kelahiran, kematian, pindah masuk/keluar">
                    <form method="POST" action="{{ route('admin.masyarakat.warga.mutasi', $warga) }}" class="space-y-3 mb-5 pb-5 border-b border-primary/[0.06]">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-select label="Jenis Mutasi" name="tipe" required>
                                <option value="lahir">Lahir</option>
                                <option value="wafat">Wafat</option>
                                <option value="pindah_masuk">Pindah Masuk</option>
                                <option value="pindah_keluar">Pindah Keluar</option>
                            </x-select>
                            <x-input label="Tanggal" name="tanggal" type="date" :value="now()->format('Y-m-d')" required />
                        </div>
                        <x-textarea label="Keterangan" name="keterangan" rows="2" placeholder="Catatan peristiwa mutasi..." />
                        <div class="flex justify-end">
                            <x-button type="submit" variant="primary" size="sm" icon="save">Catat Mutasi</x-button>
                        </div>
                    </form>

                    @if ($warga->mutasi->isEmpty())
                        <p class="text-xs text-ink-soft">Belum ada riwayat mutasi.</p>
                    @else
                        <div class="space-y-2 text-xs">
                            @foreach ($warga->mutasi as $mut)
                                <div class="p-3 rounded-xl bg-primary-softer/70 flex justify-between gap-3">
                                    <div>
                                        <span class="font-semibold text-ink">{{ ucwords(str_replace('_', ' ', $mut->tipe)) }}</span>
                                        @if ($mut->keterangan) <p class="text-ink-soft">{{ $mut->keterangan }}</p> @endif
                                    </div>
                                    <span class="font-mono text-ink-soft">{{ $mut->tanggal?->format('d/m/Y') }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
@endsection
