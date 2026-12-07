@extends('layouts.dashboard-rt')

@section('title', 'Data Warga & Keluarga RT — SIGAP')
@section('page-title', 'Data Warga & Keluarga RT')
@section('page-subtitle', 'Kelola penduduk dan daftar Kartu Keluarga (KK) di wilayah RT Anda')

@section('content')
    @php
        $hasSearch = $search !== '';
        $statusOptions = [
            '' => 'Semua',
            'aktif' => 'Aktif',
            'pindah' => 'Pindah',
            'wafat' => 'Wafat',
        ];
        $activeCount = $activeTab === 'keluarga' ? ($keluarga?->total() ?? 0) : ($warga?->total() ?? 0);
    @endphp

    <div
        x-data="{ showSearch: {{ $hasSearch ? 'true' : 'false' }} }"
        class="space-y-4"
        data-gsap="fade-up"
    >
        {{-- Switcher Penduduk / Data Keluarga (KK) --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="inline-flex items-center p-1 rounded-full bg-white/85 ring-1 ring-primary/[0.08] shadow-soft gap-1">
                <a
                    href="{{ route('rt.warga.index', array_filter(['tab' => 'warga', 'q' => $search !== '' ? $search : null])) }}"
                    wire:navigate
                    @class([
                        'px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full text-xs font-semibold transition-all',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $activeTab === 'warga',
                        'text-ink-soft hover:text-primary hover:bg-primary-light/60' => $activeTab !== 'warga',
                    ])
                >
                    Penduduk
                </a>
                <a
                    href="{{ route('rt.warga.index', array_filter(['tab' => 'keluarga', 'q' => $search !== '' ? $search : null])) }}"
                    wire:navigate
                    @class([
                        'px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full text-xs font-semibold transition-all',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $activeTab === 'keluarga',
                        'text-ink-soft hover:text-primary hover:bg-primary-light/60' => $activeTab !== 'keluarga',
                    ])
                >
                    Data Keluarga (KK)
                </a>
            </div>

            <div class="flex items-center gap-2.5">
                @if ($activeTab === 'warga')
                    <div class="relative sm:w-48">
                        <select
                            aria-label="Filter status kependudukan"
                            onchange="const u = this.value; if (window.Livewire?.navigate) { window.Livewire.navigate(u); } else { window.location.href = u; }"
                            class="w-full h-10 pl-4 pr-9 rounded-full bg-white/95 ring-1 ring-primary/[0.12] shadow-soft text-xs font-semibold text-ink appearance-none focus:outline-none focus:ring-2 focus:ring-primary/30 cursor-pointer"
                        >
                            @foreach ($statusOptions as $sKey => $sLabel)
                                <option
                                    value="{{ route('rt.warga.index', array_filter(['tab' => 'warga', 'status' => $sKey, 'q' => $search !== '' ? $search : null])) }}"
                                    @selected($status === $sKey)
                                >
                                    Status: {{ $sLabel }}
                                </option>
                            @endforeach
                        </select>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-ink-muted absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    </div>
                @endif

                <button
                    type="button"
                    @click="showSearch = !showSearch"
                    :class="showSearch || {{ $hasSearch ? 'true' : 'false' }} ? 'bg-primary-light text-primary ring-primary/25' : 'bg-white/95 text-ink-soft ring-primary/[0.12]'"
                    class="h-10 px-3.5 rounded-full ring-1 shadow-soft text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 cursor-pointer transition"
                >
                    <i data-lucide="search" class="w-3.5 h-3.5"></i>
                    <span>Cari</span>
                    @if ($hasSearch)
                        <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                    @endif
                </button>

                <p class="hidden md:block text-xs text-ink-soft tabular-nums shrink-0">
                    <strong class="text-ink">{{ $activeCount }}</strong> {{ $activeTab === 'keluarga' ? 'KK' : 'warga' }}
                </p>
            </div>
        </div>

        {{-- Kolom Pencarian (Collapsible agar mobile lega) --}}
        <form
            x-show="showSearch"
            x-cloak
            x-transition
            method="GET"
            action="{{ route('rt.warga.index') }}"
            class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-3.5 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5"
        >
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            @if ($activeTab === 'warga' && $status !== '')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif

            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="{{ $activeTab === 'keluarga' ? 'Cari nama kepala keluarga, anggota, atau alamat KK...' : 'Cari nama lengkap warga...' }}"
                    aria-label="Cari data warga atau keluarga"
                    class="w-full h-10 pl-10 pr-4 rounded-xl bg-primary-softer/50 ring-1 ring-primary/[0.1] text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
            </div>

            <div class="flex items-center justify-end gap-2 shrink-0">
                @if ($hasSearch || $status !== '')
                    <x-button :href="route('rt.warga.index', ['tab' => $activeTab])" :navigate="true" variant="ghost" size="sm" icon="rotate-ccw">
                        Reset
                    </x-button>
                @endif
                <x-button type="submit" variant="primary" size="sm" icon="check">Terapkan</x-button>
            </div>
        </form>

        @if ($activeTab === 'keluarga')
            @if ($keluarga->isEmpty())
                <x-card>
                    <x-empty-state icon="users" title="Data Kartu Keluarga belum tersedia" description="Belum ada data Kartu Keluarga di wilayah RT Anda." />
                </x-card>
            @else
                {{-- Tabel KK Desktop --}}
                <div class="hidden md:block">
                    <x-card :flush="true">
                        <div class="overflow-x-auto">
                            <table class="min-w-[680px] w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                        <th class="px-6 py-3.5">Kepala Keluarga &amp; No. KK</th>
                                        <th class="px-6 py-3.5">Alamat KK</th>
                                        <th class="px-6 py-3.5">Anggota</th>
                                        <th class="px-6 py-3.5">Status KK</th>
                                        <th class="px-6 py-3.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-primary/[0.06] text-sm">
                                    @foreach ($keluarga as $kk)
                                        @php
                                            $kepala = $kk->resolvedKepala() ?? $kk->anggota->first();
                                        @endphp
                                        <tr class="hover:bg-primary-light/30 transition-colors">
                                            <td class="px-6 py-4">
                                                <div class="font-semibold text-ink">{{ $kepala?->nama_lengkap ?? 'Kepala Belum Ditentukan' }}</div>
                                                <div class="font-mono text-xs text-ink-soft">{{ $kk->masked_no_kk }}</div>
                                            </td>
                                            <td class="px-6 py-4 text-xs text-ink-soft">{{ $kk->alamat ?? '-' }}</td>
                                            <td class="px-6 py-4 text-xs font-semibold text-primary tabular-nums">{{ $kk->anggota_count }} anggota</td>
                                            <td class="px-6 py-4">
                                                <x-badge :tone="$kk->status_kk === 'aktif' ? 'success' : 'neutral'">
                                                    {{ ucfirst((string) $kk->status_kk) }}
                                                </x-badge>
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                @if ($kepala)
                                                    <x-button :href="route('rt.warga.show', $kepala)" :navigate="true" variant="outline" size="sm" icon="eye">
                                                        Lihat Anggota
                                                    </x-button>
                                                @else
                                                    <span class="text-xs text-ink-muted">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($keluarga->hasPages())
                            <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $keluarga->links() }}</div>
                        @endif
                    </x-card>
                </div>

                {{-- Card List KK Mobile --}}
                <div class="md:hidden space-y-2.5">
                    @foreach ($keluarga as $kk)
                        @php
                            $kepala = $kk->resolvedKepala() ?? $kk->anggota->first();
                        @endphp
                        <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft px-4 py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="font-heading font-bold text-sm text-ink line-clamp-1">
                                    {{ $kepala?->nama_lengkap ?? 'Keluarga RT' }}
                                </p>
                                <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                                    <x-badge tone="primary">{{ $kk->anggota_count }} anggota</x-badge>
                                    <span class="font-mono text-xs text-ink-soft">{{ $kk->masked_no_kk }}</span>
                                </div>
                            </div>

                            @if ($kepala)
                                <x-button :href="route('rt.warga.show', $kepala)" :navigate="true" variant="outline" size="sm" class="shrink-0">
                                    Anggota
                                </x-button>
                            @endif
                        </div>
                    @endforeach

                    @if ($keluarga->hasPages())
                        <div class="pt-1">{{ $keluarga->links() }}</div>
                    @endif
                </div>
            @endif
        @else
            @if ($warga->isEmpty())
                <x-card>
                    <x-empty-state icon="users" title="Data warga belum tersedia" description="Tidak ditemukan warga di wilayah RT Anda untuk kriteria tersebut." />
                </x-card>
            @else
                {{-- Tabel Penduduk Desktop / Tablet --}}
                <div class="hidden md:block">
                    <x-card :flush="true">
                        <div class="overflow-x-auto">
                            <table class="min-w-[640px] w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                        <th class="px-6 py-3.5">Nama Lengkap</th>
                                        <th class="px-6 py-3.5">Jenis Kelamin &amp; Lahir</th>
                                        <th class="px-6 py-3.5">Status</th>
                                        <th class="px-6 py-3.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-primary/[0.06] text-sm">
                                    @foreach ($warga as $item)
                                        <tr class="hover:bg-primary-light/30 transition-colors">
                                            <td class="px-6 py-4">
                                                <a href="{{ route('rt.warga.show', $item) }}" wire:navigate class="font-semibold text-ink hover:text-primary">
                                                    {{ $item->nama_lengkap }}
                                                </a>
                                                <div class="text-xs text-ink-soft">{{ $item->pekerjaan ?? '-' }}</div>
                                            </td>
                                            <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">
                                                {{ $item->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                                @if ($item->tanggal_lahir)
                                                    &bull; {{ $item->tanggal_lahir->format('d M Y') }}
                                                @endif
                                            </td>
                                            <td class="px-6 py-4">
                                                <x-badge :tone="$item->status_kependudukan === 'aktif' ? 'success' : ($item->status_kependudukan === 'pindah' ? 'warning' : 'neutral')">
                                                    {{ ucfirst($item->status_kependudukan) }}
                                                </x-badge>
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <x-button :href="route('rt.warga.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye">
                                                    Detail &amp; Mutasi
                                                </x-button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($warga->hasPages())
                            <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $warga->links() }}</div>
                        @endif
                    </x-card>
                </div>

                {{-- Card List Penduduk Mobile: Terpisah Jelas, Clean (Nama + Status + Info Singkat + Detail) --}}
                <div class="md:hidden space-y-2.5">
                    @foreach ($warga as $item)
                        <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft px-4 py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('rt.warga.show', $item) }}" wire:navigate class="font-heading font-bold text-sm text-ink hover:text-primary line-clamp-1">
                                    {{ $item->nama_lengkap }}
                                </a>
                                <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                                    <x-badge :tone="$item->status_kependudukan === 'aktif' ? 'success' : ($item->status_kependudukan === 'pindah' ? 'warning' : 'neutral')">
                                        {{ ucfirst($item->status_kependudukan) }}
                                    </x-badge>
                                    <span class="text-xs text-ink-soft truncate">
                                        {{ $item->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                        @if ($item->pekerjaan)
                                            &bull; {{ $item->pekerjaan }}
                                        @endif
                                    </span>
                                </div>
                            </div>

                            <x-button :href="route('rt.warga.show', $item)" :navigate="true" variant="outline" size="sm" class="shrink-0">
                                Detail
                            </x-button>
                        </div>
                    @endforeach

                    @if ($warga->hasPages())
                        <div class="pt-1">{{ $warga->links() }}</div>
                    @endif
                </div>
            @endif
        @endif
    </div>
@endsection
