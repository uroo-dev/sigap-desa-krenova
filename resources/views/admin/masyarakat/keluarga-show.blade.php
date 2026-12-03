@extends('layouts.admin')

@section('title', 'Detail Kartu Keluarga — Admin SIGAP')
@section('page-title', 'Detail Kartu Keluarga')
@section('page-subtitle', $keluarga->masked_no_kk)

@section('content')
    @php
        $kepala = $keluarga->resolvedKepala();
    @endphp

    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('admin.masyarakat.index', ['tab' => 'keluarga'])" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Daftar KK
            </x-button>
            <x-button :href="route('admin.masyarakat.keluarga.edit', $keluarga)" :navigate="true" variant="primary" size="md" icon="pencil">
                Edit Kartu Keluarga
            </x-button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-5">
                <x-card title="Informasi Kartu Keluarga" subtitle="Akses No. KK lengkap tercatat pada log keamanan">
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Nomor KK</dt>
                            <dd class="font-mono font-bold text-ink tabular-nums">{{ $canViewFullKk ? $keluarga->no_kk : $keluarga->masked_no_kk }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Kepala Keluarga</dt>
                            <dd class="font-semibold text-ink">{{ $kepala?->nama_lengkap ?? 'Belum ditetapkan' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Wilayah RT / RW / Dusun</dt>
                            <dd class="text-ink text-right">
                                {{ $keluarga->rt?->nama ?? '-' }}
                                @if ($keluarga->rt?->parent) · {{ $keluarga->rt->parent->nama }}@endif
                                @if ($keluarga->rt?->dusun) · {{ $keluarga->rt->dusun->nama }}@endif
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Tanggal Terbit KK</dt>
                            <dd class="font-mono text-ink">{{ $keluarga->tanggal_terbit_kk?->format('d/m/Y') ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Status KK</dt>
                            <dd><x-badge tone="primary">{{ \App\Support\SiakStandards::STATUS_KK[$keluarga->status_kk ?? 'aktif'] ?? 'Aktif' }}</x-badge></dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Kode Klasifikasi</dt>
                            <dd class="font-mono text-xs text-ink">{{ $keluarga->kode_klasifikasi ?? '-' }}</dd>
                        </div>
                        <div class="pt-2">
                            <dt class="text-ink-soft text-xs mb-1">Alamat Domisili</dt>
                            <dd class="text-ink">{{ $keluarga->alamat ?? '-' }}</dd>
                        </div>
                    </dl>
                </x-card>
            </div>

            <div class="lg:col-span-7">
                <x-card title="Anggota Keluarga ({{ $keluarga->anggota->count() }} Orang)" subtitle="Daftar penduduk terdaftar pada Nomor KK ini">
                    @if ($keluarga->anggota->isEmpty())
                        <p class="text-xs text-ink-soft">Belum ada anggota terdaftar dalam Kartu Keluarga ini.</p>
                    @else
                        <div class="divide-y divide-primary/[0.06]">
                            @foreach ($keluarga->anggota as $ang)
                                <div class="py-3 flex flex-wrap items-center justify-between gap-3 text-sm">
                                    <div>
                                        <p class="font-semibold text-ink">{{ $ang->nama_lengkap }}</p>
                                        <p class="font-mono text-xs text-ink-soft">
                                            {{ $ang->masked_nik }} · {{ $ang->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }} · Lahir {{ $ang->tanggal_lahir?->format('d/m/Y') }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <x-badge tone="{{ $ang->status_keluarga === 'kepala_keluarga' ? 'primary' : 'info' }}">{{ $ang->status_keluarga_label }}</x-badge>
                                        <x-button :href="route('admin.masyarakat.warga.show', $ang)" :navigate="true" variant="ghost" size="sm" icon="eye">Detail</x-button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
@endsection
