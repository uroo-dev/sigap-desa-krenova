@extends('layouts.dashboard-rt')

@section('title', 'Laporan Wilayah RT — SIGAP')
@section('page-title', 'Laporan Wilayah RT')
@section('page-subtitle', 'Verifikasi aduan masuk, kelola penanganan mandiri, atau ajukan ke Kepala Desa')

@section('content')
    @php
        $hasFilter = request()->hasAny(['kategori_id', 'tanggal_dari', 'tanggal_sampai', 'status'])
            && (request()->filled('kategori_id') || request()->filled('tanggal_dari') || request()->filled('tanggal_sampai'));
    @endphp

    <div
        x-data="{ showFilters: {{ $hasFilter ? 'true' : 'false' }} }"
        class="space-y-4"
        data-gsap="fade-up"
    >
        {{-- Bar Tabs 1 Baris Horizontal Scroll + Tombol Filter --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div class="overflow-x-auto max-w-full">
                <div class="inline-flex items-center p-1 rounded-full bg-white/80 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                    @php
                        $tabs = [
                            'baru' => 'Baru',
                            'diverifikasi' => 'Diverifikasi',
                            'dalam_proses' => 'Dalam Proses',
                            'ajukan' => 'Ajukan Kades',
                            'selesai' => 'Selesai',
                            'semua' => 'Semua',
                        ];
                    @endphp
                    @foreach ($tabs as $tKey => $tLabel)
                        <a
                            href="{{ route('rt.laporan.index', ['tab' => $tKey]) }}"
                            wire:navigate
                            @class([
                                'px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full text-xs sm:text-[13px] font-semibold whitespace-nowrap shrink-0 inline-flex items-center justify-center transition-all',
                                'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $activeTab === $tKey,
                                'text-ink-soft hover:text-primary hover:bg-primary-light/60' => $activeTab !== $tKey,
                            ])
                        >
                            {{ $tLabel }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0">
                <p class="sm:hidden text-xs text-ink-soft tabular-nums">
                    <strong class="text-ink">{{ $laporan->total() }}</strong> laporan
                </p>

                <button
                    type="button"
                    @click="showFilters = !showFilters"
                    :class="showFilters || {{ $hasFilter ? 'true' : 'false' }} ? 'bg-primary-light text-primary ring-primary/25' : 'bg-white/95 text-ink-soft ring-primary/[0.12]'"
                    class="h-9 px-3.5 rounded-full ring-1 shadow-soft text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition"
                >
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                    <span>Filter</span>
                    @if ($hasFilter)
                        <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                    @endif
                </button>
            </div>
        </div>

        {{-- Filter Kategori & Tanggal (Collapsible agar mobile lega) --}}
        <form
            x-show="showFilters"
            x-cloak
            x-transition
            method="GET"
            action="{{ route('rt.laporan.index') }}"
            class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-3.5 grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-end"
        >
            <input type="hidden" name="tab" value="{{ $activeTab }}">

            <x-select label="Kategori" name="kategori_id">
                <option value="">Semua Kategori</option>
                @foreach ($kategoriList as $kat)
                    <option value="{{ $kat->id }}" @selected((string) request('kategori_id') === (string) $kat->id)>{{ $kat->nama }}</option>
                @endforeach
            </x-select>

            <x-input label="Dari Tanggal" name="tanggal_dari" type="date" :value="request('tanggal_dari')" />
            <x-input label="Sampai Tanggal" name="tanggal_sampai" type="date" :value="request('tanggal_sampai')" />

            <div class="sm:col-span-3 flex items-center justify-end gap-2 pt-1">
                @if ($hasFilter)
                    <x-button :href="route('rt.laporan.index', ['tab' => $activeTab])" :navigate="true" variant="ghost" size="sm" icon="rotate-ccw">
                        Reset
                    </x-button>
                @endif
                <x-button type="submit" variant="primary" size="sm" icon="check">Terapkan Filter</x-button>
            </div>
        </form>

        @if ($laporan->isEmpty())
            <x-card>
                <x-empty-state icon="clipboard-list" title="Belum ada laporan pada tab ini" description="Ubah tab status atau reset filter tanggal/kategori untuk melihat data lainnya." />
            </x-card>
        @else
            {{-- Tabel Desktop / Tablet --}}
            <div class="hidden md:block">
                <x-card :flush="true">
                    <div class="overflow-x-auto">
                        <table class="min-w-[720px] w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                    <th class="px-6 py-3.5">Nomor &amp; Judul</th>
                                    <th class="px-6 py-3.5">Kategori &amp; Jalur</th>
                                    <th class="px-6 py-3.5">Pelapor</th>
                                    <th class="px-6 py-3.5">Tanggal</th>
                                    <th class="px-6 py-3.5">Status</th>
                                    <th class="px-6 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-primary/[0.06] text-sm">
                                @foreach ($laporan as $item)
                                    <tr class="hover:bg-primary-light/30 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="font-mono text-xs font-bold text-primary">{{ $item->nomor_laporan }}</div>
                                            <a href="{{ route('rt.laporan.show', $item) }}" wire:navigate class="font-semibold text-ink hover:text-primary">{{ $item->judul }}</a>
                                        </td>
                                        <td class="px-6 py-4 text-xs">
                                            <div class="font-medium text-ink">{{ $item->kategori?->nama ?? '-' }}</div>
                                            @if ($item->jalur_penanganan)
                                                <span class="text-[11px] text-ink-soft">Jalur: {{ ucfirst($item->jalur_penanganan) }}</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-xs text-ink-soft">{{ $item->user?->name ?? '-' }}</td>
                                        <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">{{ $item->created_at?->format('d M Y') }}</td>
                                        <td class="px-6 py-4"><x-badge :status="$item->status" /></td>
                                        <td class="px-6 py-4 text-right">
                                            <x-button :href="route('rt.laporan.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye">Detail &amp; Proses</x-button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($laporan->hasPages())
                        <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $laporan->links() }}</div>
                    @endif
                </x-card>
            </div>

            {{-- Card List Mobile: Terpisah Jelas, Clean (Judul + Status + Nomor + Tombol Lihat) --}}
            <div class="md:hidden space-y-2.5">
                @foreach ($laporan as $item)
                    <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft px-4 py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('rt.laporan.show', $item) }}" wire:navigate class="font-heading font-bold text-sm text-ink hover:text-primary line-clamp-1">
                                {{ $item->judul }}
                            </a>
                            <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                                <x-badge :status="$item->status" />
                                <span class="font-mono text-[11px] font-semibold text-primary truncate">{{ $item->nomor_laporan }}</span>
                            </div>
                        </div>

                        <x-button :href="route('rt.laporan.show', $item)" :navigate="true" variant="outline" size="sm" class="shrink-0">
                            Proses
                        </x-button>
                    </div>
                @endforeach

                @if ($laporan->hasPages())
                    <div class="pt-1">{{ $laporan->links() }}</div>
                @endif
            </div>
        @endif
    </div>
@endsection
