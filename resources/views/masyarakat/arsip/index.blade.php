@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Arsip Surat — SIGAP')
@section('page-title', 'Arsip Surat')
@section('page-subtitle', 'Riwayat surat resmi yang sudah diterbitkan dan siap diunduh ulang')

@section('content')
    @php
        $hasExtraFilter = request()->filled('jenis_surat_id') || request()->filled('tahun');
        $hasAnyFilter = $hasExtraFilter || request()->filled('q');
    @endphp

    <div
        x-data="{ showFilters: {{ $hasExtraFilter ? 'true' : 'false' }} }"
        class="space-y-4"
        data-gsap="fade-up"
    >
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            @include('masyarakat.surat._subnav')
            <p class="hidden sm:block text-xs text-ink-soft tabular-nums">
                <strong class="text-ink">{{ $arsipList->total() }}</strong> arsip surat terbit
            </p>
        </div>

        {{-- Bar Pencarian Kompak + Filter --}}
        <form method="GET" action="{{ route('masyarakat.arsip.index') }}" class="space-y-2.5">
            <div class="flex items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari nomor atau nama surat..."
                        class="w-full h-10 pl-10 pr-3 rounded-full bg-white/95 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                    >
                </div>

                <button
                    type="button"
                    @click="showFilters = !showFilters"
                    :class="showFilters || {{ $hasExtraFilter ? 'true' : 'false' }} ? 'bg-primary-light text-primary ring-primary/25' : 'bg-white/95 text-ink-soft ring-primary/[0.12]'"
                    class="h-10 px-3.5 rounded-full ring-1 shadow-soft text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 cursor-pointer transition"
                    title="Filter Jenis & Tahun"
                >
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Filter</span>
                    @if ($hasExtraFilter)
                        <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                    @endif
                </button>

                <button
                    type="submit"
                    class="h-10 px-4 rounded-full bg-primary text-white text-xs font-semibold shadow-soft hover:bg-primary-mid cursor-pointer shrink-0 transition"
                >
                    Cari
                </button>
            </div>

            {{-- Filter Lanjutan Tersembunyi --}}
            <div
                x-show="showFilters"
                x-cloak
                x-transition
                class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-3 grid grid-cols-1 sm:grid-cols-2 gap-2.5 items-end"
            >
                <x-select label="Jenis Surat" name="jenis_surat_id">
                    <option value="">Semua Jenis</option>
                    @foreach ($jenisList as $jenis)
                        <option value="{{ $jenis->id }}" @selected((string) request('jenis_surat_id') === (string) $jenis->id)>{{ $jenis->nama }}</option>
                    @endforeach
                </x-select>

                <x-select label="Tahun Terbit" name="tahun">
                    <option value="">Semua Tahun</option>
                    @foreach ($availableYears as $tahun)
                        <option value="{{ $tahun }}" @selected((string) request('tahun') === (string) $tahun)>{{ $tahun }}</option>
                    @endforeach
                </x-select>

                <div class="sm:col-span-2 flex items-center justify-end gap-2 pt-1">
                    @if ($hasAnyFilter)
                        <x-button :href="route('masyarakat.arsip.index')" :navigate="true" variant="ghost" size="sm" icon="rotate-ccw">
                            Reset
                        </x-button>
                    @endif
                    <x-button type="submit" variant="primary" size="sm" icon="check">
                        Terapkan
                    </x-button>
                </div>
            </div>
        </form>

        {{-- Daftar Arsip: Kartu Terpisah Jelas & Clean --}}
        @if ($arsipList->isEmpty())
            <x-card>
                <x-empty-state
                    icon="archive"
                    title="Belum Ada Arsip Surat"
                    description="Surat yang sudah diterbitkan oleh desa akan otomatis tersimpan di arsip ini."
                />
            </x-card>
        @else
            <div class="space-y-2.5 sm:space-y-3">
                @foreach ($arsipList as $surat)
                    <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-4 sm:px-5 sm:py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-5 hover:ring-primary/20 hover:shadow-lift transition-all">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('masyarakat.pengajuan.show', $surat) }}" wire:navigate class="font-heading font-bold text-sm sm:text-base text-ink hover:text-primary transition-colors line-clamp-1">
                                {{ $surat->jenis?->nama ?? 'Surat Resmi' }}
                            </a>
                            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-ink-soft tabular-nums">
                                <span class="font-mono font-semibold text-primary">{{ $surat->nomor_surat ?? '-' }}</span>
                                <span aria-hidden="true" class="text-primary/25">&bull;</span>
                                <span>Terbit {{ ($surat->tanggal_terbit ?? $surat->created_at)?->format('d M Y') }}</span>
                                <span class="hidden sm:inline text-primary/25" aria-hidden="true">&bull;</span>
                                <span class="hidden sm:inline">{{ $surat->rt?->nama ?? '-' }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-2 pt-2.5 sm:pt-0 border-t sm:border-t-0 border-primary/[0.06] shrink-0">
                            <x-badge :status="$surat->status" />
                            <div class="flex items-center gap-1.5">
                                <x-button :href="route('masyarakat.pengajuan.show', $surat)" :navigate="true" variant="outline" size="sm" icon="eye">
                                    Detail
                                </x-button>
                                <x-button :href="route('masyarakat.pengajuan.pdf', $surat)" variant="primary" size="sm" icon="download">
                                    <span class="hidden sm:inline">Unduh PDF</span>
                                    <span class="sm:hidden">PDF</span>
                                </x-button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($arsipList->hasPages())
                <div class="pt-2">
                    {{ $arsipList->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
