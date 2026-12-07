@extends('layouts.admin')

@section('title', 'Pratinjau & Cetak KK RI — SIGAP')
@section('page-title', 'Pratinjau Kartu Keluarga (Format Resmi RI)')
@section('page-subtitle', 'Tampilan siap cetak standar Kartu Keluarga Republik Indonesia')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <x-button :href="route('admin.masyarakat.keluarga.show', $keluarga)" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Detail KK
            </x-button>

            <div class="flex flex-wrap items-center gap-2">
                <x-button :href="route('admin.masyarakat.keluarga.preview', ['keluarga' => $keluarga, 'format' => 'pdf'])" target="_blank" variant="secondary" size="md" icon="file-down">
                    Unduh PDF Resmi
                </x-button>
                <x-button type="button" onclick="window.print()" variant="primary" size="md" icon="printer">
                    Cetak Sekarang
                </x-button>
            </div>
        </div>

        <div class="overflow-x-auto bg-white rounded-[22px] ring-1 ring-primary/15 shadow-lift p-4 sm:p-8 print:p-0 print:ring-0 print:shadow-none">
            <div class="min-w-[920px] bg-gradient-to-b from-slate-50/70 to-white border-2 border-slate-700 p-6 rounded-md print:border-0">
                @php
                    $noKkDisplay = $canViewFull ? $keluarga->no_kk : $keluarga->masked_no_kk;
                    $anggota = $keluarga->anggota;
                    $rtNama = $keluarga->rt?->nama ?? '-';
                    $rwNama = $keluarga->rt?->parent?->nama ?? '-';
                    $minRows = max(8, $anggota->count());
                @endphp

                <div class="text-center mb-4">
                    <p class="font-heading text-2xl font-extrabold tracking-[0.2em] text-slate-900">KARTU KELUARGA</p>
                    <p class="font-mono text-lg font-bold tracking-wider text-slate-800 mt-0.5">No. {{ $noKkDisplay }}</p>
                </div>

                <div class="grid grid-cols-2 gap-6 text-xs mb-4 text-slate-800">
                    <table class="w-full">
                        <tr><td class="w-36 py-0.5">Nama Kepala Keluarga</td><td class="w-3">:</td><td class="font-bold">{{ strtoupper($kepala?->nama_lengkap ?? '-') }}</td></tr>
                        <tr><td class="py-0.5">Alamat</td><td>:</td><td>{{ strtoupper($keluarga->alamat ?: '-') }}</td></tr>
                        <tr><td class="py-0.5">RT / RW</td><td>:</td><td>{{ strtoupper($rtNama) }} / {{ strtoupper($rwNama) }}</td></tr>
                        <tr><td class="py-0.5">Kode Pos</td><td>:</td><td>{{ $identitas['kode_pos'] ?: '-' }}</td></tr>
                    </table>
                    <table class="w-full">
                        <tr><td class="w-36 py-0.5">Desa / Kelurahan</td><td class="w-3">:</td><td>{{ strtoupper($identitas['nama_desa']) }}</td></tr>
                        <tr><td class="py-0.5">Kecamatan</td><td>:</td><td>{{ strtoupper($identitas['kecamatan'] ?: '-') }}</td></tr>
                        <tr><td class="py-0.5">Kabupaten / Kota</td><td>:</td><td>{{ strtoupper($identitas['kabupaten'] ?: '-') }}</td></tr>
                        <tr><td class="py-0.5">Provinsi</td><td>:</td><td>{{ strtoupper($identitas['provinsi'] ?: '-') }}</td></tr>
                    </table>
                </div>

                {{-- Tabel Bagian 1 --}}
                <table class="w-full border-collapse border border-slate-800 text-[11px] mb-4">
                    <thead>
                        <tr class="bg-slate-100 text-slate-900 font-bold text-center">
                            <th class="border border-slate-800 px-1.5 py-1.5 w-7">No</th>
                            <th class="border border-slate-800 px-2 py-1.5">Nama Lengkap</th>
                            <th class="border border-slate-800 px-2 py-1.5">NIK</th>
                            <th class="border border-slate-800 px-2 py-1.5">Jenis Kelamin</th>
                            <th class="border border-slate-800 px-2 py-1.5">Tempat Lahir</th>
                            <th class="border border-slate-800 px-2 py-1.5">Tanggal Lahir</th>
                            <th class="border border-slate-800 px-2 py-1.5">Agama</th>
                            <th class="border border-slate-800 px-2 py-1.5">Pendidikan</th>
                            <th class="border border-slate-800 px-2 py-1.5">Jenis Pekerjaan</th>
                            <th class="border border-slate-800 px-1.5 py-1.5">Gol. Darah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for ($i = 0; $i < $minRows; $i++)
                            @php $row = $anggota->get($i); @endphp
                            <tr class="odd:bg-white even:bg-slate-50/40">
                                <td class="border border-slate-800 px-1.5 py-1 text-center font-mono">{{ $i + 1 }}</td>
                                <td class="border border-slate-800 px-2 py-1 font-medium">{{ $row ? strtoupper($row->nama_lengkap) : '' }}</td>
                                <td class="border border-slate-800 px-2 py-1 font-mono">{{ $row ? ($canViewFull ? $row->nik : $row->masked_nik) : '' }}</td>
                                <td class="border border-slate-800 px-2 py-1">{{ $row ? ($row->jenis_kelamin === 'P' ? 'PEREMPUAN' : 'LAKI-LAKI') : '' }}</td>
                                <td class="border border-slate-800 px-2 py-1">{{ $row ? strtoupper($row->tempat_lahir ?: '-') : '' }}</td>
                                <td class="border border-slate-800 px-2 py-1 text-center font-mono">{{ $row?->tanggal_lahir?->format('d-m-Y') ?? '' }}</td>
                                <td class="border border-slate-800 px-2 py-1">{{ $row ? strtoupper($row->agama ?: '-') : '' }}</td>
                                <td class="border border-slate-800 px-2 py-1">{{ $row ? strtoupper($row->pendidikan ?: '-') : '' }}</td>
                                <td class="border border-slate-800 px-2 py-1">{{ $row ? strtoupper($row->pekerjaan ?: '-') : '' }}</td>
                                <td class="border border-slate-800 px-1.5 py-1 text-center">{{ $row ? strtoupper($row->golongan_darah ?: '-') : '' }}</td>
                            </tr>
                        @endfor
                    </tbody>
                </table>

                {{-- Tabel Bagian 2 --}}
                <table class="w-full border-collapse border border-slate-800 text-[11px] mb-5">
                    <thead>
                        <tr class="bg-slate-100 text-slate-900 font-bold text-center">
                            <th class="border border-slate-800 px-1.5 py-1.5 w-7">No</th>
                            <th class="border border-slate-800 px-2 py-1.5">Status Perkawinan</th>
                            <th class="border border-slate-800 px-2 py-1.5">Tanggal Perkawinan</th>
                            <th class="border border-slate-800 px-2 py-1.5">Status Hubungan Dalam Keluarga</th>
                            <th class="border border-slate-800 px-2 py-1.5">Kewarganegaraan</th>
                            <th class="border border-slate-800 px-2 py-1.5">No. Akta Lahir / Nikah</th>
                            <th class="border border-slate-800 px-2 py-1.5">Status Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        @for ($i = 0; $i < $minRows; $i++)
                            @php $row = $anggota->get($i); @endphp
                            <tr class="odd:bg-white even:bg-slate-50/40">
                                <td class="border border-slate-800 px-1.5 py-1 text-center font-mono">{{ $i + 1 }}</td>
                                <td class="border border-slate-800 px-2 py-1">{{ $row ? strtoupper($row->status_perkawinan ?: '-') : '' }}</td>
                                <td class="border border-slate-800 px-2 py-1 text-center">{{ $row && filled($row->no_akta_nikah) ? 'TERCATAT' : '-' }}</td>
                                <td class="border border-slate-800 px-2 py-1">{{ $row ? strtoupper($row->status_keluarga_label) : '' }}</td>
                                <td class="border border-slate-800 px-2 py-1 text-center">{{ $row ? strtoupper($row->kewarganegaraan ?: 'WNI') : '' }}</td>
                                <td class="border border-slate-800 px-2 py-1 font-mono">{{ $row ? ($row->no_akta_lahir ?: ($row->no_akta_nikah ?: '-')) : '' }}</td>
                                <td class="border border-slate-800 px-2 py-1">{{ $row ? strtoupper($row->status_kependudukan_label) : '' }}</td>
                            </tr>
                        @endfor
                    </tbody>
                </table>

                <div class="grid grid-cols-3 text-center text-xs text-slate-900 pt-2">
                    <div>
                        <p>Mengetahui,</p>
                        <p class="font-bold">KEPALA KELUARGA</p>
                        <div class="h-14"></div>
                        <p class="font-bold underline">{{ strtoupper($kepala?->nama_lengkap ?? '........................') }}</p>
                        <p class="text-[10px] text-slate-600">Tanda Tangan / Cap Jempol</p>
                    </div>
                    <div>
                        <p>Dikeluarkan Tanggal</p>
                        <p class="font-mono font-bold">{{ ($keluarga->tanggal_terbit_kk ?? now())->format('d-m-Y') }}</p>
                    </div>
                    <div>
                        <p>{{ $identitas['nama_desa'] }}, {{ now()->translatedFormat('d F Y') }}</p>
                        <p class="font-bold">PEMERINTAH {{ strtoupper($identitas['nama_desa']) }}</p>
                        <div class="h-14"></div>
                        <p class="font-bold underline">{{ strtoupper($namaKepalaPemerintahan) }}</p>
                        <p class="text-[10px] text-slate-600">Kepala Desa</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
