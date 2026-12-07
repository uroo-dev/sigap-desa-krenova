@extends('layouts.admin')

@section('title', 'Detail Kartu Keluarga — Admin SIGAP')
@section('page-title', 'Detail & Kelola Kartu Keluarga')
@section('page-subtitle', $keluarga->masked_no_kk)

@section('content')
    @php
        $kepala = $keluarga->resolvedKepala();
    @endphp

    <div class="space-y-5" data-gsap="fade-up">
        {{-- Top Action & Cari KK Cepat --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <x-button :href="route('admin.masyarakat.index', ['tab' => 'keluarga'])" :navigate="true" variant="outline" size="md" icon="arrow-left">
                    Kembali ke Daftar KK
                </x-button>
                <x-button :href="route('admin.masyarakat.keluarga.preview', $keluarga)" target="_blank" variant="secondary" size="md" icon="printer">
                    Pratinjau &amp; Cetak KK Resmi RI
                </x-button>
                <x-button :href="route('admin.masyarakat.keluarga.edit', $keluarga)" :navigate="true" variant="primary" size="md" icon="pencil">
                    Edit KK
                </x-button>
            </div>

            <form method="GET" action="{{ route('admin.masyarakat.keluarga.lookup') }}" class="flex items-center gap-2">
                <input
                    type="text"
                    name="q"
                    placeholder="Cari No. KK lain atau nama kepala..."
                    class="h-10 px-4 rounded-full bg-white/90 ring-1 ring-primary/15 text-xs font-mono text-ink w-64 focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
                <x-button type="submit" variant="outline" size="sm" icon="search">Cari KK</x-button>
            </form>
        </div>

        {{-- Ringkasan Info Kartu Keluarga --}}
        <x-card title="Informasi Kartu Keluarga" subtitle="Akses No. KK lengkap tercatat otomatis pada log keamanan">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 text-sm">
                <div class="p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08]" x-data="{ showKk: true }">
                    <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary/60 mb-1">Nomor Kartu Keluarga</p>
                    <div class="flex items-center gap-2">
                        @if ($canViewFullKk)
                            <span class="font-mono font-extrabold text-base text-ink tabular-nums" x-text="showKk ? '{{ $keluarga->no_kk }}' : '{{ $keluarga->masked_no_kk }}'">{{ $keluarga->no_kk }}</span>
                            <button
                                type="button"
                                @click="showKk = !showKk"
                                class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-white ring-1 ring-primary/15 text-primary hover:bg-primary-light transition cursor-pointer"
                                title="Tampilkan / Sembunyikan No. KK"
                            >
                                <i x-show="!showKk" x-cloak data-lucide="eye" class="w-3.5 h-3.5"></i>
                                <i x-show="showKk" data-lucide="eye-off" class="w-3.5 h-3.5"></i>
                            </button>
                        @else
                            <span class="font-mono font-bold text-ink tabular-nums">{{ $keluarga->masked_no_kk }}</span>
                        @endif
                    </div>
                    <p class="mt-2 text-xs text-ink-soft">
                        Status: <strong class="text-primary">{{ \App\Support\SiakStandards::STATUS_KK[$keluarga->status_kk ?? 'aktif'] ?? 'Aktif' }}</strong>
                        @if ($keluarga->tanggal_terbit_kk) · Terbit {{ $keluarga->tanggal_terbit_kk->format('d/m/Y') }} @endif
                    </p>
                </div>

                <div class="p-4 rounded-2xl bg-white ring-1 ring-primary/[0.08]">
                    <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary/60 mb-1">Kepala Keluarga &amp; Wilayah</p>
                    <p class="font-semibold text-base text-ink">{{ $kepala?->nama_lengkap ?? 'Belum ditetapkan' }}</p>
                    <p class="text-xs text-ink-soft mt-1">
                        {{ $keluarga->rt?->nama ?? '-' }}
                        @if ($keluarga->rt?->parent) · {{ $keluarga->rt->parent->nama }} @endif
                        @if ($keluarga->rt?->dusun) · {{ $keluarga->rt->dusun->nama }} @endif
                    </p>
                </div>

                <div class="p-4 rounded-2xl bg-white ring-1 ring-primary/[0.08]">
                    <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary/60 mb-1">Alamat Domisili &amp; Klasifikasi</p>
                    <p class="text-sm text-ink">{{ $keluarga->alamat ?? '-' }}</p>
                    <p class="text-xs font-mono text-ink-soft mt-1">Kode Klasifikasi: {{ $keluarga->kode_klasifikasi ?? '-' }}</p>
                </div>
            </div>
        </x-card>

        {{-- Tabel Anggota Keluarga Saat Ini --}}
        <x-card title="Tabel Anggota Kartu Keluarga ({{ $keluarga->anggota->count() }} Orang)" subtitle="Daftar penduduk terdaftar pada Nomor KK ini" :flush="true">
            @if ($keluarga->anggota->isEmpty())
                <div class="p-6 text-center text-sm text-ink-soft">
                    Belum ada anggota terdaftar dalam Kartu Keluarga ini. Gunakan formulir di bawah untuk menambahkan anggota pertama.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-5 py-3">No</th>
                                <th class="px-5 py-3">Nama Lengkap</th>
                                <th class="px-5 py-3">NIK (Tombol Mata)</th>
                                <th class="px-5 py-3">L/P &amp; Tgl Lahir</th>
                                <th class="px-5 py-3">Hubungan KK</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06]">
                            @foreach ($keluarga->anggota as $idx => $ang)
                                <tr class="hover:bg-primary-softer/40 transition" x-data="{ openNik: false }">
                                    <td class="px-5 py-3.5 font-mono text-xs text-ink-soft">{{ $idx + 1 }}</td>
                                    <td class="px-5 py-3.5 font-semibold text-ink">{{ $ang->nama_lengkap }}</td>
                                    <td class="px-5 py-3.5 font-mono text-xs tabular-nums">
                                        @if ($canViewFullKk)
                                            <div class="inline-flex items-center gap-1.5">
                                                <span x-text="openNik ? '{{ $ang->nik }}' : '{{ $ang->masked_nik }}'">{{ $ang->masked_nik }}</span>
                                                <button type="button" @click="openNik = !openNik" class="w-6 h-6 inline-flex items-center justify-center rounded-full text-ink-muted hover:text-primary hover:bg-primary-light cursor-pointer">
                                                    <i x-show="!openNik" data-lucide="eye" class="w-3.5 h-3.5"></i>
                                                    <i x-show="openNik" x-cloak data-lucide="eye-off" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </div>
                                        @else
                                            {{ $ang->masked_nik }}
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-ink-soft">
                                        {{ $ang->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }} · {{ $ang->tanggal_lahir?->format('d/m/Y') }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <x-badge tone="{{ $ang->status_keluarga === 'kepala_keluarga' ? 'primary' : 'info' }}">{{ $ang->status_keluarga_label }}</x-badge>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <x-button :href="route('admin.masyarakat.warga.preview', $ang)" target="_blank" variant="ghost" size="sm" icon="id-card">KTP</x-button>
                                            <x-button :href="route('admin.masyarakat.warga.show', $ang)" :navigate="true" variant="outline" size="sm" icon="eye">Detail</x-button>
                                            <form method="POST" action="{{ route('admin.masyarakat.keluarga.anggota.remove', [$keluarga, $ang]) }}" onsubmit="return confirm('Keluarkan {{ addslashes($ang->nama_lengkap) }} dari KK ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" variant="ghost" size="sm" class="text-danger hover:bg-danger/10">Keluarkan</x-button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        {{-- Form Tambah Anggota Keluarga Langsung Di Bawah Tabel KK --}}
        <div x-data="{ mode: '{{ old('mode', 'baru') }}' }">
            <x-card title="Tambah Anggota Keluarga ke KK Ini" subtitle="Masukkan anggota baru atau tautkan warga yang sudah terdaftar langsung ke Kartu Keluarga ini">
                <x-slot:actions>
                    <div class="inline-flex p-1 rounded-full bg-primary-softer ring-1 ring-primary/10 gap-1">
                        <button type="button" @click="mode = 'baru'" :class="mode === 'baru' ? 'bg-primary text-white shadow-soft' : 'text-ink-soft hover:text-primary'" class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer">
                            Penduduk Baru
                        </button>
                        <button type="button" @click="mode = 'existing'" :class="mode === 'existing' ? 'bg-primary text-white shadow-soft' : 'text-ink-soft hover:text-primary'" class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer">
                            Tautkan Penduduk Lama
                        </button>
                    </div>
                </x-slot:actions>

                <form method="POST" action="{{ route('admin.masyarakat.keluarga.anggota.store', $keluarga) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="mode" :value="mode">

                    <div x-show="mode === 'existing'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <x-select label="Pilih Penduduk Terdaftar" name="existing_warga_id">
                            <option value="">Pilih penduduk...</option>
                            @foreach ($availableWarga as $opt)
                                <option value="{{ $opt->id }}">{{ $opt->nama_lengkap }}</option>
                            @endforeach
                        </x-select>
                        <x-select label="Hubungan Dalam Keluarga" name="status_keluarga">
                            @foreach (\App\Support\SiakStandards::STATUS_KELUARGA as $hkKey => $hkLabel)
                                <option value="{{ $hkKey }}" @selected(old('status_keluarga', 'anak') === $hkKey)>{{ $hkLabel }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <div x-show="mode === 'baru'" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <x-input label="NIK (16 Digit SIAK)" name="nik" maxlength="16" placeholder="3301xxxxxxxxxxxx" ::required="mode === 'baru'" />
                        <x-input label="Nama Lengkap (Sesuai KTP/Akta)" name="nama_lengkap" placeholder="Nama lengkap" ::required="mode === 'baru'" />
                        <x-select label="Hubungan Dalam Keluarga" name="status_keluarga">
                            @foreach (\App\Support\SiakStandards::STATUS_KELUARGA as $hkKey => $hkLabel)
                                <option value="{{ $hkKey }}" @selected(old('status_keluarga', 'anak') === $hkKey)>{{ $hkLabel }}</option>
                            @endforeach
                        </x-select>
                        <x-select label="Jenis Kelamin" name="jenis_kelamin">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </x-select>
                        <x-input label="Tempat Lahir" name="tempat_lahir" placeholder="Kota / Kabupaten" />
                        <x-input label="Tanggal Lahir" name="tanggal_lahir" type="date" ::required="mode === 'baru'" />
                        <x-select label="Agama" name="agama">
                            @foreach (\App\Support\SiakStandards::AGAMA as $ag)
                                <option value="{{ $ag }}">{{ $ag }}</option>
                            @endforeach
                        </x-select>
                        <x-select label="Status Perkawinan" name="status_perkawinan">
                            @foreach (\App\Support\SiakStandards::STATUS_PERKAWINAN as $sp)
                                <option value="{{ $sp }}">{{ $sp }}</option>
                            @endforeach
                        </x-select>
                        <x-input label="Pekerjaan" name="pekerjaan" placeholder="Pelajar / Petani / Wiraswasta" />
                    </div>

                    <div class="flex justify-end pt-3 border-t border-primary/[0.06]">
                        <x-button type="submit" variant="primary" size="md" icon="user-plus">
                            Simpan Anggota ke Kartu Keluarga
                        </x-button>
                    </div>
                </form>
            </x-card>
        </div>
    </div>
@endsection
