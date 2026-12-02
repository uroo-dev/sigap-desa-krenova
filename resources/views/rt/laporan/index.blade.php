@extends('layouts.dashboard-rt')

@section('title', 'Laporan Wilayah RT — SIGAP')
@section('page-title', 'Laporan Wilayah RT')
@section('page-subtitle', 'Verifikasi aduan masuk, kelola penanganan mandiri, atau ajukan ke Kepala Desa')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- Bar Tabs --}}
        <div class="flex flex-wrap p-1.5 rounded-2xl sm:rounded-full bg-white/80 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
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
                        'min-h-[40px] px-4 py-2 rounded-full text-xs sm:text-sm font-semibold inline-flex items-center justify-center transition-all',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $activeTab === $tKey,
                        'text-ink-soft hover:text-primary' => $activeTab !== $tKey,
                    ])
                >
                    {{ $tLabel }}
                </a>
            @endforeach
        </div>

        {{-- Filter Kategori & Tanggal --}}
        <form method="GET" action="{{ route('rt.laporan.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-center gap-2.5">
            <input type="hidden" name="tab" value="{{ $activeTab }}">

            <select name="kategori_id" aria-label="Filter kategori" class="w-full lg:w-auto min-h-[44px] px-4 rounded-full bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-base sm:text-sm text-ink">
                <option value="">Semua Kategori</option>
                @foreach ($kategoriList as $kat)
                    <option value="{{ $kat->id }}" @selected((string) request('kategori_id') === (string) $kat->id)>{{ $kat->nama }}</option>
                @endforeach
            </select>

            <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" aria-label="Tanggal dari" class="w-full lg:w-auto min-h-[44px] px-4 rounded-full bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-base sm:text-sm text-ink">
            <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" aria-label="Tanggal sampai" class="w-full lg:w-auto min-h-[44px] px-4 rounded-full bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-base sm:text-sm text-ink">

            <div class="flex gap-2 w-full sm:col-span-2 lg:w-auto">
                <x-button type="submit" variant="secondary" size="md" icon="filter" class="flex-1 lg:flex-none min-h-[44px]">Filter</x-button>
                @if (request()->hasAny(['kategori_id', 'tanggal_dari', 'tanggal_sampai', 'status']))
                    <x-button :href="route('rt.laporan.index', ['tab' => $activeTab])" :navigate="true" variant="ghost" size="md" class="min-h-[44px]">Reset</x-button>
                @endif
            </div>
        </form>

        <x-card :flush="true">
            @if ($laporan->isEmpty())
                <x-empty-state icon="clipboard-list" title="Belum ada laporan pada tab ini" description="Ubah tab status atau reset filter tanggal/kategori untuk melihat data lainnya." />
            @else
                {{-- Tabel Desktop / Tablet --}}
                <div class="hidden md:block overflow-x-auto">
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

                {{-- Card List Mobile --}}
                <div class="md:hidden space-y-3 p-4">
                    @foreach ($laporan as $item)
                        <div class="rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08] p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <span class="font-mono text-xs font-bold text-primary">{{ $item->nomor_laporan }}</span>
                                <x-badge :status="$item->status" />
                            </div>
                            <p class="font-semibold text-sm text-ink">{{ $item->judul }}</p>
                            <div class="grid grid-cols-2 gap-2 text-xs text-ink-soft">
                                <div><span class="block text-[10.5px] uppercase text-ink-muted">Kategori</span>{{ $item->kategori?->nama ?? '-' }}</div>
                                <div><span class="block text-[10.5px] uppercase text-ink-muted">Tanggal</span>{{ $item->created_at?->format('d M Y') }}</div>
                            </div>
                            <a href="{{ route('rt.laporan.show', $item) }}" wire:navigate class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full bg-gradient-to-r from-primary to-primary-mid text-white text-sm font-semibold shadow-soft">
                                Detail &amp; Proses
                            </a>
                        </div>
                    @endforeach
                </div>

                @if ($laporan->hasPages())
                    <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $laporan->links() }}</div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
