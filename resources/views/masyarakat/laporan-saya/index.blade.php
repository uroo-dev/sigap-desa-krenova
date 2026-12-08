@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Laporan Saya — SIGAP')
@section('page-title', 'Laporan Saya')
@section('page-subtitle', 'Pantau status dan riwayat laporan Anda')

@section('content')
    @php
        $hasExtraFilter = request()->filled('status') || request()->filled('kategori_id');
        $hasAnyFilter = $hasExtraFilter || request()->filled('q');
    @endphp

    <div
        x-data="{ showFilters: {{ $hasExtraFilter ? 'true' : 'false' }} }"
        class="space-y-4"
        data-gsap="fade-up"
    >
        {{-- Bar Pencarian Kompak + Tombol Filter & Buat Laporan --}}
        <form method="GET" action="{{ route('masyarakat.laporan-saya.index') }}" class="space-y-2.5">
            <div class="flex items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari judul laporan..."
                        class="w-full h-10 pl-10 pr-3 rounded-full bg-white/95 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                    >
                </div>

                <button
                    type="button"
                    @click="showFilters = !showFilters"
                    :class="showFilters || {{ $hasExtraFilter ? 'true' : 'false' }} ? 'bg-primary-light text-primary ring-primary/25' : 'bg-white/95 text-ink-soft ring-primary/[0.12]'"
                    class="h-10 px-3.5 rounded-full ring-1 shadow-soft text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 cursor-pointer transition"
                    title="Filter Status & Kategori"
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

                <x-button :href="route('masyarakat.laporan.create')" :navigate="true" variant="primary" size="md" icon="plus" class="shrink-0">
                    <span class="hidden sm:inline">Buat Laporan</span>
                    <span class="sm:hidden">Buat</span>
                </x-button>
            </div>

            {{-- Filter Lanjutan Tersembunyi (Status & Kategori) --}}
            <div
                x-show="showFilters"
                x-cloak
                x-transition
                class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-3 grid grid-cols-1 sm:grid-cols-2 gap-2.5 items-end"
            >
                <x-select label="Status" name="status">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </x-select>

                <x-select label="Kategori" name="kategori_id">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoriList as $kategori)
                        <option value="{{ $kategori->id }}" @selected((string) request('kategori_id') === (string) $kategori->id)>{{ $kategori->nama }}</option>
                    @endforeach
                </x-select>

                <div class="sm:col-span-2 flex items-center justify-end gap-2 pt-1">
                    @if ($hasAnyFilter)
                        <x-button :href="route('masyarakat.laporan-saya.index')" :navigate="true" variant="ghost" size="sm" icon="rotate-ccw">
                            Reset
                        </x-button>
                    @endif
                    <x-button type="submit" variant="primary" size="sm" icon="check">
                        Terapkan
                    </x-button>
                </div>
            </div>
        </form>

        {{-- Daftar Laporan: Card Terpisah Jelas, Clean (Hanya Judul, Status, & Tombol Lihat) --}}
        @if ($laporanList->isEmpty())
            <x-card>
                <x-empty-state
                    icon="clipboard-list"
                    title="Belum Ada Laporan"
                    description="Tidak ada laporan yang cocok atau Anda belum membuat laporan."
                />
            </x-card>
        @else
            <div class="space-y-2.5 sm:space-y-3">
                @foreach ($laporanList as $laporan)
                    <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-4 md:px-5 md:py-4.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 md:gap-5 transition-all duration-150 hover:ring-primary/20 hover:shadow-lift">
                        <div class="min-w-0 flex-1">
                            <a
                                href="{{ route('masyarakat.laporan-saya.show', $laporan) }}"
                                wire:navigate
                                class="font-heading font-bold text-sm sm:text-base text-ink hover:text-primary transition-colors line-clamp-2"
                            >
                                {{ $laporan->judul }}
                            </a>

                            {{-- Detail tambahan hanya di layar desktop agar tidak terasa terlalu kosong/ramping --}}
                            @if (filled($laporan->deskripsi))
                                <p class="hidden md:line-clamp-1 text-xs text-ink-soft mt-1">
                                    {{ \Illuminate\Support\Str::limit((string) $laporan->deskripsi, 120) }}
                                </p>
                            @endif

                            <div class="hidden md:flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-ink-muted mt-1.5 tabular-nums">
                                <span class="font-mono font-semibold text-primary">{{ $laporan->nomor_laporan }}</span>
                                @if ($laporan->kategori)
                                    <span>· {{ $laporan->kategori->nama }}</span>
                                @endif
                                @if ($laporan->rt)
                                    <span>· {{ $laporan->rt->nama }}</span>
                                @endif
                                <span>· {{ $laporan->created_at?->format('d M Y') }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-primary/[0.06] flex-wrap">
                            <x-laporan-ai-badges :laporan="$laporan" :anonymous="true" />
                            <x-badge :status="$laporan->status" />
                            <x-button :href="route('masyarakat.laporan-saya.show', $laporan)" :navigate="true" variant="outline" size="sm" icon="eye">
                                Lihat
                            </x-button>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($laporanList->hasPages())
                <div class="pt-2">
                    {{ $laporanList->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
