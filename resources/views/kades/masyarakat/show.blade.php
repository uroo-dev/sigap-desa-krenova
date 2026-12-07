@extends('layouts.kades')

@section('title', $warga->nama_lengkap . ' — Data Masyarakat')
@section('page-title', 'Detail Data Warga')
@section('page-subtitle', 'Ringkasan biodata kependudukan warga wilayah desa (mode baca)')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex items-center justify-between gap-3">
            <x-button :href="route('kades.masyarakat.index')" :navigate="true" variant="outline" size="sm" icon="arrow-left">
                Kembali
            </x-button>
            <x-badge tone="primary">Mode Baca (Read-Only)</x-badge>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-6">
                <x-card title="Biodata Kependudukan">
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Nama Lengkap</dt>
                            <dd class="font-semibold text-ink">{{ $warga->nama_lengkap }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Tempat / Tanggal Lahir</dt>
                            <dd class="text-ink">{{ $warga->tempat_lahir ?? '-' }}, {{ $warga->tanggal_lahir?->format('d M Y') }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Jenis Kelamin</dt>
                            <dd class="text-ink">{{ $warga->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Agama / Pekerjaan</dt>
                            <dd class="text-ink">{{ $warga->agama ?? '-' }} / {{ $warga->pekerjaan ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Status Kependudukan</dt>
                            <dd><x-badge :tone="$warga->status_kependudukan === 'aktif' ? 'success' : 'neutral'">{{ ucfirst($warga->status_kependudukan) }}</x-badge></dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5">
                            <dt class="text-ink-soft">Alamat / RT</dt>
                            <dd class="text-ink text-right">{{ $warga->alamat ?? '-' }} ({{ $warga->rt?->nama ?? '-' }})</dd>
                        </div>
                    </dl>
                </x-card>
            </div>

            <div class="lg:col-span-6 space-y-5">
                <x-card title="Kartu Keluarga Terkait" subtitle="Anggota keluarga yang terdaftar pada nomor KK yang sama">
                    @if (! $warga->keluarga)
                        <p class="text-xs text-ink-soft">Warga ini belum ditautkan ke Kartu Keluarga.</p>
                    @else
                        <p class="text-xs text-ink-soft mb-3">Alamat KK: <strong class="text-ink">{{ $warga->keluarga->alamat }}</strong></p>
                        <div class="divide-y divide-primary/[0.06] rounded-2xl ring-1 ring-primary/[0.06] bg-primary-softer/40">
                            @foreach ($warga->keluarga->anggota as $anggota)
                                <div class="px-4 py-2.5 flex items-center justify-between gap-3 text-xs">
                                    <div>
                                        <p class="font-semibold text-ink">{{ $anggota->nama_lengkap }}</p>
                                        <p class="text-ink-soft">
                                            {{ $anggota->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                            @if ($anggota->tanggal_lahir)
                                                &bull; {{ $anggota->tanggal_lahir->format('d M Y') }}
                                            @endif
                                        </p>
                                    </div>
                                    <x-badge tone="neutral">{{ ucwords(str_replace('_', ' ', (string) $anggota->status_keluarga)) }}</x-badge>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>

                <x-card title="Riwayat Mutasi" subtitle="Catatan kelahiran, perpindahan, atau status warga">
                    @if ($warga->mutasi->isEmpty())
                        <p class="text-xs text-ink-soft">Belum ada catatan mutasi untuk warga ini.</p>
                    @else
                        <div class="space-y-2 text-xs">
                            @foreach ($warga->mutasi as $mutasi)
                                <div class="p-3 rounded-xl bg-primary-softer/60">
                                    <div class="flex justify-between font-semibold text-ink">
                                        <span>{{ ucwords(str_replace('_', ' ', (string) ($mutasi->tipe ?? $mutasi->jenis ?? 'mutasi'))) }}</span>
                                        <span class="font-mono text-ink-soft">{{ $mutasi->tanggal?->format('d M Y') }}</span>
                                    </div>
                                    <p class="text-ink-soft mt-0.5">{{ $mutasi->keterangan ?? '-' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
@endsection
