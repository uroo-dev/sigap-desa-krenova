@extends('layouts.admin')

@section('title', 'Pratinjau & Cetak KTP / Biodata — SIGAP')
@section('page-title', 'Pratinjau KTP-el & Biodata Penduduk (F-1.01)')
@section('page-subtitle', $warga->nama_lengkap)

@section('content')
    @php
        $nikShow = $canViewFullNik ? $warga->nik : $warga->masked_nik;
        $rtNama = $warga->rt?->nama ?? '-';
        $rwNama = $warga->rt?->parent?->nama ?? '-';
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <x-button :href="route('admin.masyarakat.warga.show', $warga)" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Detail Warga
            </x-button>

            <div class="flex flex-wrap items-center gap-2">
                <x-button :href="route('admin.masyarakat.warga.preview', ['warga' => $warga, 'format' => 'pdf'])" target="_blank" variant="secondary" size="md" icon="file-down">
                    Unduh PDF F-1.01 &amp; KTP
                </x-button>
                <x-button type="button" onclick="window.print()" variant="primary" size="md" icon="printer">
                    Cetak Sekarang
                </x-button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Replika Visual Kartu Tanda Penduduk (KTP-el RI) --}}
            <div class="lg:col-span-5">
                <div class="rounded-2xl border-2 border-sky-600/80 bg-gradient-to-br from-sky-100 via-cyan-50 to-sky-200 shadow-lift p-5 text-slate-900">
                    <div class="text-center font-heading font-extrabold text-xs tracking-wide uppercase border-b border-sky-700/25 pb-2 mb-3">
                        <p>PROVINSI {{ strtoupper($identitas['provinsi'] ?: 'INDONESIA') }}</p>
                        <p>KABUPATEN {{ strtoupper($identitas['kabupaten'] ?: '-') }}</p>
                    </div>

                    <p class="font-mono text-base sm:text-lg font-extrabold tracking-wider text-slate-900 mb-3">
                        NIK : {{ $nikShow }}
                    </p>

                    <div class="flex items-start gap-3">
                        <table class="flex-1 text-[10.5px] leading-snug">
                            <tr><td class="w-28 font-medium">Nama</td><td class="font-bold">: {{ strtoupper($warga->nama_lengkap) }}</td></tr>
                            <tr><td>Tempat/Tgl Lahir</td><td>: {{ strtoupper($warga->tempat_lahir ?: '-') }}, {{ $warga->tanggal_lahir?->format('d-m-Y') ?? '-' }}</td></tr>
                            <tr><td>Jenis Kelamin</td><td>: {{ $warga->jenis_kelamin === 'P' ? 'PEREMPUAN' : 'LAKI-LAKI' }}</td></tr>
                            <tr><td>Gol. Darah</td><td>: {{ $warga->golongan_darah ?: '-' }}</td></tr>
                            <tr><td>Alamat</td><td>: {{ strtoupper($warga->alamat ?: '-') }}</td></tr>
                            <tr><td class="pl-2">RT/RW</td><td>: {{ strtoupper($rtNama) }} / {{ strtoupper($rwNama) }}</td></tr>
                            <tr><td class="pl-2">Kel/Desa</td><td>: {{ strtoupper($identitas['nama_desa']) }}</td></tr>
                            <tr><td class="pl-2">Kecamatan</td><td>: {{ strtoupper($identitas['kecamatan'] ?: '-') }}</td></tr>
                            <tr><td>Agama</td><td>: {{ strtoupper($warga->agama ?: '-') }}</td></tr>
                            <tr><td>Status Perkawinan</td><td>: {{ strtoupper($warga->status_perkawinan ?: '-') }}</td></tr>
                            <tr><td>Pekerjaan</td><td>: {{ strtoupper($warga->pekerjaan ?: '-') }}</td></tr>
                            <tr><td>Kewarganegaraan</td><td>: {{ strtoupper($warga->kewarganegaraan ?: 'WNI') }}</td></tr>
                            <tr><td>Berlaku Hingga</td><td>: SEUMUR HIDUP</td></tr>
                        </table>

                        <div class="w-20 shrink-0 text-center space-y-1">
                            <div class="w-20 h-24 rounded-lg bg-rose-600/90 text-white flex flex-col items-center justify-center ring-1 ring-sky-700/30">
                                <i data-lucide="user" class="w-9 h-9 opacity-85"></i>
                                <span class="text-[8px] font-bold tracking-wider uppercase mt-1">KTP-EL</span>
                            </div>
                            <p class="text-[9px] font-semibold uppercase leading-tight">{{ $identitas['kabupaten'] ?: '' }}</p>
                            <p class="text-[9px] font-mono">{{ now()->format('d-m-Y') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Formulir Biodata Penduduk Resmi F-1.01 --}}
            <div class="lg:col-span-7 bg-white rounded-[22px] ring-1 ring-primary/15 shadow-soft p-6 print:ring-0 print:shadow-none">
                <div class="border-b-2 border-slate-800 pb-3 mb-4 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-[10px] font-mono uppercase tracking-widest text-ink-soft">Dinas Kependudukan &amp; Pencatatan Sipil</p>
                        <h3 class="font-heading text-base font-extrabold text-slate-900">BIODATA PENDUDUK WNI (F-1.01)</h3>
                    </div>
                    <span class="px-2.5 py-1 rounded border border-slate-800 font-mono text-xs font-bold">F-1.01</span>
                </div>

                <dl class="divide-y divide-slate-200 text-xs sm:text-sm">
                    <div class="py-2 grid grid-cols-1 sm:grid-cols-3 gap-1"><dt class="text-slate-600">NIK</dt><dd class="sm:col-span-2 font-mono font-bold text-slate-900">{{ $nikShow }}</dd></div>
                    <div class="py-2 grid grid-cols-1 sm:grid-cols-3 gap-1"><dt class="text-slate-600">Nomor KK</dt><dd class="sm:col-span-2 font-mono text-slate-900">{{ $warga->keluarga ? ($canViewFullNik ? $warga->keluarga->no_kk : $warga->keluarga->masked_no_kk) : '-' }}</dd></div>
                    <div class="py-2 grid grid-cols-1 sm:grid-cols-3 gap-1"><dt class="text-slate-600">Nama Lengkap</dt><dd class="sm:col-span-2 font-bold text-slate-900">{{ strtoupper($warga->nama_lengkap) }}</dd></div>
                    <div class="py-2 grid grid-cols-1 sm:grid-cols-3 gap-1"><dt class="text-slate-600">Tempat, Tanggal Lahir</dt><dd class="sm:col-span-2">{{ $warga->tempat_lahir ?: '-' }}, {{ $warga->tanggal_lahir?->translatedFormat('d F Y') ?? '-' }}</dd></div>
                    <div class="py-2 grid grid-cols-1 sm:grid-cols-3 gap-1"><dt class="text-slate-600">Jenis Kelamin / Gol. Darah</dt><dd class="sm:col-span-2">{{ $warga->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }} · Gol. Darah {{ $warga->golongan_darah ?: '-' }}</dd></div>
                    <div class="py-2 grid grid-cols-1 sm:grid-cols-3 gap-1"><dt class="text-slate-600">Agama / Kewarganegaraan</dt><dd class="sm:col-span-2">{{ $warga->agama ?: '-' }} · {{ $warga->kewarganegaraan ?: 'WNI' }}</dd></div>
                    <div class="py-2 grid grid-cols-1 sm:grid-cols-3 gap-1"><dt class="text-slate-600">Pendidikan / Pekerjaan</dt><dd class="sm:col-span-2">{{ $warga->pendidikan ?: '-' }} · {{ $warga->pekerjaan ?: '-' }}</dd></div>
                    <div class="py-2 grid grid-cols-1 sm:grid-cols-3 gap-1"><dt class="text-slate-600">Status Perkawinan / KK</dt><dd class="sm:col-span-2">{{ $warga->status_perkawinan ?: '-' }} · {{ $warga->status_keluarga_label }}</dd></div>
                    <div class="py-2 grid grid-cols-1 sm:grid-cols-3 gap-1"><dt class="text-slate-600">Alamat Domisili</dt><dd class="sm:col-span-2">{{ $warga->alamat ?: '-' }} ({{ $rtNama }} / {{ $rwNama }}, {{ $identitas['nama_desa'] }})</dd></div>
                    <div class="py-2 grid grid-cols-1 sm:grid-cols-3 gap-1"><dt class="text-slate-600">No. Akta Lahir / Nikah</dt><dd class="sm:col-span-2 font-mono">{{ $warga->no_akta_lahir ?: '-' }} / {{ $warga->no_akta_nikah ?: '-' }}</dd></div>
                </dl>
            </div>
        </div>
    </div>
@endsection
