@extends('layouts.dashboard-rt')

@section('title', 'Riwayat Penanganan & Aktivitas RT — SIGAP')
@section('page-title', 'Riwayat & Aktivitas RT')
@section('page-subtitle', 'Arsip aduan selesai serta log aktivitas tindakan Ketua RT')

@section('content')
    @php
        $hasDateFilter = request()->filled('tanggal_dari') || request()->filled('tanggal_sampai');
    @endphp

    <div
        x-data="{ showFilters: {{ $hasDateFilter ? 'true' : 'false' }} }"
        class="space-y-4"
        data-gsap="fade-up"
    >
        {{-- Switcher Riwayat Penanganan vs Riwayat Aktivitas --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="inline-flex items-center p-1 rounded-full bg-white/85 ring-1 ring-primary/[0.08] shadow-soft gap-1">
                <a
                    href="{{ route('rt.riwayat.index', ['tab' => 'laporan']) }}"
                    wire:navigate
                    @class([
                        'px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full text-xs font-semibold transition-all',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $activeTab === 'laporan',
                        'text-ink-soft hover:text-primary hover:bg-primary-light/60' => $activeTab !== 'laporan',
                    ])
                >
                    Riwayat Penanganan
                </a>
                <a
                    href="{{ route('rt.riwayat.index', ['tab' => 'aktivitas']) }}"
                    wire:navigate
                    @class([
                        'px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full text-xs font-semibold transition-all',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $activeTab === 'aktivitas',
                        'text-ink-soft hover:text-primary hover:bg-primary-light/60' => $activeTab !== 'aktivitas',
                    ])
                >
                    Riwayat Aktivitas
                </a>
            </div>

            @if ($activeTab === 'laporan')
                <x-button :href="route('rt.riwayat.export', request()->query())" variant="outline" size="sm" icon="download">
                    <span class="hidden sm:inline">Ekspor CSV</span>
                    <span class="sm:hidden">CSV</span>
                </x-button>
            @endif
        </div>

        @if ($activeTab === 'aktivitas')
            <x-card title="Log Aktivitas Ketua RT">
                @if ($activities->isEmpty())
                    <x-empty-state icon="history" title="Belum ada aktivitas tercatat" description="Setiap tindakan verifikasi, surat, mutasi, dan pembaruan profil RT akan tercatat di sini." />
                @else
                    <div class="space-y-3 border-l-2 border-primary/15 pl-4 ml-1.5">
                        @foreach ($activities as $act)
                            <div class="relative">
                                <span class="w-2.5 h-2.5 rounded-full bg-primary ring-4 ring-white absolute -left-[22px] top-1"></span>
                                <p class="text-xs sm:text-sm font-medium text-ink">{{ $act->description }}</p>
                                <p class="mt-0.5 text-[11px] text-ink-muted tabular-nums">
                                    {{ $act->created_at?->diffForHumans() }} &bull; {{ $act->created_at?->format('d M Y, H:i') }}
                                </p>
                            </div>
                        @endforeach
                    </div>

                    @if ($activities->hasPages())
                        <div class="mt-4 pt-3 border-t border-primary/[0.06]">{{ $activities->links() }}</div>
                    @endif
                @endif
            </x-card>
        @else
            {{-- Bar Pilihan Status + Filter Tanggal --}}
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0 flex-1">
                    <div class="relative flex-1 sm:flex-initial sm:w-56 min-w-0">
                        <select
                            aria-label="Filter status riwayat"
                            onchange="const u = this.value; if (window.Livewire?.navigate) { window.Livewire.navigate(u); } else { window.location.href = u; }"
                            class="w-full h-10 pl-4 pr-9 rounded-full bg-white/95 ring-1 ring-primary/[0.12] shadow-soft text-xs sm:text-sm font-semibold text-ink appearance-none focus:outline-none focus:ring-2 focus:ring-primary/30 cursor-pointer"
                        >
                            <option
                                value="{{ route('rt.riwayat.index', array_filter(['tab' => 'laporan', 'tanggal_dari' => request('tanggal_dari'), 'tanggal_sampai' => request('tanggal_sampai')])) }}"
                                @selected($statusFilter === '')
                            >
                                Status: Semua
                            </option>
                            @foreach ($riwayatStatuses as $st)
                                <option
                                    value="{{ route('rt.riwayat.index', array_filter(['tab' => 'laporan', 'status' => $st->value, 'tanggal_dari' => request('tanggal_dari'), 'tanggal_sampai' => request('tanggal_sampai')])) }}"
                                    @selected($statusFilter === $st->value)
                                >
                                    Status: {{ $st->label() }}
                                </option>
                            @endforeach
                        </select>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-ink-muted absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    </div>

                    <button
                        type="button"
                        @click="showFilters = !showFilters"
                        :class="showFilters || {{ $hasDateFilter ? 'true' : 'false' }} ? 'bg-primary-light text-primary ring-primary/25' : 'bg-white/95 text-ink-soft ring-primary/[0.12]'"
                        class="h-10 px-3.5 rounded-full ring-1 shadow-soft text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 cursor-pointer transition"
                        aria-label="Filter tanggal"
                    >
                        <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                        <span class="hidden sm:inline">Tanggal</span>
                        @if ($hasDateFilter)
                            <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                        @endif
                    </button>
                </div>

                <p class="hidden md:block text-xs text-ink-soft tabular-nums shrink-0">
                    <strong class="text-ink">{{ $laporan->total() }}</strong> riwayat
                </p>
            </div>

            {{-- Filter Tanggal (Collapsible agar mobile lega) --}}
            <form
                x-show="showFilters"
                x-cloak
                x-transition
                method="GET"
                action="{{ route('rt.riwayat.index') }}"
                class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-3.5 grid grid-cols-1 sm:grid-cols-2 gap-2.5 items-end"
            >
                <input type="hidden" name="tab" value="laporan">
                @if ($statusFilter !== '')
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif

                <x-input label="Dari Tanggal" name="tanggal_dari" type="date" :value="request('tanggal_dari')" />
                <x-input label="Sampai Tanggal" name="tanggal_sampai" type="date" :value="request('tanggal_sampai')" />

                <div class="sm:col-span-2 flex items-center justify-end gap-2 pt-1">
                    @if ($hasDateFilter || $statusFilter !== '')
                        <x-button :href="route('rt.riwayat.index')" :navigate="true" variant="ghost" size="sm" icon="rotate-ccw">
                            Reset
                        </x-button>
                    @endif
                    <x-button type="submit" variant="primary" size="sm" icon="check">Terapkan Filter</x-button>
                </div>
            </form>

            @if ($laporan->isEmpty())
                <x-card>
                    <x-empty-state
                        icon="history"
                        title="Belum ada riwayat penanganan"
                        description="Laporan yang sudah selesai RT atau diputuskan Kepala Desa akan tampil di arsip ini."
                    />
                </x-card>
            @else
                {{-- Tabel Desktop / Tablet --}}
                <div class="hidden md:block">
                    <x-card :flush="true">
                        <div class="overflow-x-auto">
                            <table class="min-w-[700px] w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                        <th class="px-6 py-3.5">Nomor &amp; Judul</th>
                                        <th class="px-6 py-3.5">Kategori &amp; Jalur</th>
                                        <th class="px-6 py-3.5">Diperbarui</th>
                                        <th class="px-6 py-3.5">Status</th>
                                        <th class="px-6 py-3.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-primary/[0.06] text-sm">
                                    @foreach ($laporan as $item)
                                        <tr class="hover:bg-primary-light/30 transition-colors">
                                            <td class="px-6 py-4">
                                                <div class="font-mono text-xs font-bold text-primary">{{ $item->nomor_laporan }}</div>
                                                <a href="{{ route('rt.laporan.show', $item) }}" wire:navigate class="font-semibold text-ink hover:text-primary">
                                                    {{ $item->judul }}
                                                </a>
                                            </td>
                                            <td class="px-6 py-4 text-xs">
                                                <div class="font-medium text-ink">{{ $item->kategori?->nama ?? '-' }}</div>
                                                @if ($item->jalur_penanganan)
                                                    <span class="text-[11px] text-ink-soft">Jalur {{ ucfirst($item->jalur_penanganan) }}</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">{{ $item->updated_at?->format('d M Y') }}</td>
                                            <td class="px-6 py-4"><x-badge :status="$item->status" /></td>
                                            <td class="px-6 py-4 text-right">
                                                <x-button :href="route('rt.laporan.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye">
                                                    Detail
                                                </x-button>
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

                {{-- Card List Mobile --}}
                <div class="md:hidden space-y-2.5">
                    @foreach ($laporan as $item)
                        <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft px-4 py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('rt.laporan.show', $item) }}" wire:navigate class="font-heading font-bold text-sm text-ink hover:text-primary line-clamp-1">
                                    {{ $item->judul }}
                                </a>
                                <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                                    <x-badge :status="$item->status" />
                                    <span class="text-xs text-ink-soft tabular-nums">{{ $item->updated_at?->format('d M Y') }}</span>
                                </div>
                            </div>

                            <x-button :href="route('rt.laporan.show', $item)" :navigate="true" variant="outline" size="sm" class="shrink-0">
                                Detail
                            </x-button>
                        </div>
                    @endforeach

                    @if ($laporan->hasPages())
                        <div class="pt-1">{{ $laporan->links() }}</div>
                    @endif
                </div>
            @endif
        @endif
    </div>
@endsection
