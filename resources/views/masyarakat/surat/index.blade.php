@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Layanan Surat — SIGAP')
@section('page-title', 'Layanan Surat')
@section('page-subtitle', 'Pilih jenis surat, cek persyaratan, dan ajukan secara online')

@section('content')
    <div class="space-y-4" data-gsap="fade-up">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            @include('masyarakat.surat._subnav')
            <p class="hidden sm:block text-xs text-ink-soft tabular-nums">
                <strong class="text-ink">{{ $jenisList->count() }}</strong> layanan surat tersedia
            </p>
        </div>

        @if (! $profilStatus['lengkap'])
            <div class="px-4 py-3 rounded-2xl bg-warning/10 ring-1 ring-warning/25 text-xs text-ink flex items-start gap-2.5">
                <i data-lucide="alert-circle" class="w-4 h-4 text-warning shrink-0 mt-0.5"></i>
                <div class="min-w-0">
                    <p class="font-semibold text-warning">Data Profil Belum Lengkap</p>
                    <p class="text-ink-soft mt-0.5 leading-relaxed">
                        Belum tercatat di data kependudukan: <strong>{{ implode(', ', $profilStatus['missing']) }}</strong>. Lengkapi saat mengisi formulir pengajuan.
                    </p>
                </div>
            </div>
        @endif

        {{-- Bar Pencarian Kompak --}}
        <form method="GET" action="{{ route('masyarakat.surat.index') }}" class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari jenis surat (Domisili, Usaha, SKCK...)"
                    class="w-full h-10 pl-10 pr-3 rounded-full bg-white/95 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
            </div>

            @if (request()->filled('q'))
                <x-button :href="route('masyarakat.surat.index')" :navigate="true" variant="ghost" size="md" icon="rotate-ccw" class="shrink-0">
                    <span class="hidden sm:inline">Reset</span>
                </x-button>
            @endif

            <button
                type="submit"
                class="h-10 px-4 sm:px-5 rounded-full bg-primary text-white text-xs font-semibold shadow-soft hover:bg-primary-mid cursor-pointer shrink-0 transition"
            >
                Cari
            </button>
        </form>

        {{-- Katalog Jenis Surat (Langsung tanpa kartu bersarang) --}}
        @if ($jenisList->isEmpty())
            <x-card>
                <x-empty-state
                    icon="file-text"
                    title="Jenis Surat Tidak Ditemukan"
                    description="Belum ada jenis surat aktif atau tidak cocok dengan kata kunci pencarian."
                />
            </x-card>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4">
                @foreach ($jenisList as $item)
                    @php
                        $syaratCount = count(is_array($item->persyaratan) ? $item->persyaratan : []);
                        $estimasiHari = data_get($item->template_settings, 'estimasi_hari', 2);
                    @endphp
                    <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-4 sm:p-5 flex flex-col justify-between gap-3.5 hover:ring-primary/20 hover:shadow-lift transition-all">
                        <div class="space-y-2.5">
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 rounded-xl bg-primary-light text-primary flex items-center justify-center shrink-0 mt-0.5">
                                    <i data-lucide="file-text" class="w-4 h-4"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="font-heading text-sm sm:text-[15px] font-bold text-ink leading-snug">
                                            {{ $item->nama }}
                                        </h3>
                                        @if ($item->kode_klasifikasi)
                                            <span class="shrink-0 px-2 py-0.5 rounded-full bg-primary-softer text-[10px] font-bold text-primary ring-1 ring-primary/10 tabular-nums">
                                                {{ $item->kode_klasifikasi }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-1 text-[11px] text-ink-soft tabular-nums">
                                        <span class="inline-flex items-center gap-1 font-semibold {{ $item->requiresKadesApproval() ? 'text-warning' : 'text-primary' }}">
                                            <i data-lucide="{{ $item->requiresKadesApproval() ? 'stamp' : 'user-check' }}" class="w-3 h-3"></i>
                                            {{ $item->alurPersetujuan()->shortLabel() }}
                                        </span>
                                        <span aria-hidden="true" class="text-primary/25">&bull;</span>
                                        <span class="inline-flex items-center gap-1">
                                            <i data-lucide="clock" class="w-3 h-3 text-primary/70"></i>
                                            {{ $estimasiHari }} hari kerja
                                        </span>
                                        <span aria-hidden="true" class="text-primary/25">&bull;</span>
                                        <span class="inline-flex items-center gap-1">
                                            <i data-lucide="check-square" class="w-3 h-3 text-primary/70"></i>
                                            {{ $syaratCount }} persyaratan
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <p class="text-xs text-ink-soft leading-relaxed line-clamp-2">
                                {{ $item->deskripsi ?: 'Pengajuan layanan surat administrasi resmi desa.' }}
                            </p>
                        </div>

                        <div class="pt-3 border-t border-primary/[0.06] grid grid-cols-2 gap-2">
                            <x-button :href="route('masyarakat.surat.persyaratan', $item)" :navigate="true" variant="outline" size="sm" icon="list-checks" class="w-full justify-center">
                                Cek Syarat
                            </x-button>
                            <x-button :href="route('masyarakat.surat.create', $item)" :navigate="true" variant="primary" size="sm" iconEnd="arrow-right" class="w-full justify-center">
                                Ajukan
                            </x-button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
