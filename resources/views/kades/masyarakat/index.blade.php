@extends('layouts.kades')

@section('title', 'Data Masyarakat — Kepala Desa')
@section('page-title', 'Data Kependudukan Desa (Read-Only)')
@section('page-subtitle', 'Monitoring demografi warga per RT dan pencarian biodata kependudukan')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- Ringkasan Statistik Penduduk --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
            <div class="rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white p-5 shadow-green">
                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-white/75">TOTAL PENDUDUK AKTIF</p>
                <p class="font-heading text-3xl font-extrabold tracking-tightest tabular-nums mt-1">{{ number_format($totalPenduduk) }}</p>
                <p class="text-xs text-white/80 mt-1">Tersebar di {{ $rtStats->count() }} wilayah RT</p>
            </div>

            <x-card title="Komposisi Gender" subtitle="Penduduk aktif terdata">
                <div class="flex items-center justify-between gap-4 text-sm">
                    <div>
                        <p class="text-xs text-ink-soft">Laki-laki</p>
                        <p class="font-heading text-2xl font-extrabold tabular-nums text-ink">{{ number_format($genderStats['L']) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-ink-soft">Perempuan</p>
                        <p class="font-heading text-2xl font-extrabold tabular-nums text-ink">{{ number_format($genderStats['P']) }}</p>
                    </div>
                </div>
            </x-card>

            <x-card title="Kelompok Usia" subtitle="Sebaran demografi penduduk">
                <div class="grid grid-cols-3 gap-2 text-xs">
                    @foreach ($ageGroups as $range => $count)
                        <div class="p-2 rounded-xl bg-primary-softer/70 text-center">
                            <p class="text-ink-soft font-medium">{{ $range }} th</p>
                            <p class="font-mono font-bold text-primary tabular-nums">{{ $count }}</p>
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>

        {{-- Filter Search Nama & RT --}}
        <form method="GET" action="{{ route('kades.masyarakat.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
            <div class="relative sm:col-span-5">
                <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama warga..."
                    class="w-full h-11 pl-11 pr-4 rounded-2xl bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
            </div>

            <div class="sm:col-span-4">
                <x-select name="rt_id" placeholder="Cari wilayah RT...">
                    <option value="">Semua Wilayah RT</option>
                    @foreach ($rtStats as $rt)
                        <option value="{{ $rt->id }}" @selected($rtId === $rt->id)>{{ $rt->nama }} ({{ $rt->warga_count }})</option>
                    @endforeach
                </x-select>
            </div>

            <div class="sm:col-span-3 flex items-center gap-2">
                <x-button type="submit" variant="secondary" size="md" icon="filter" class="flex-1">Tampilkan</x-button>
                @if ($search !== '' || $rtId !== null)
                    <x-button :href="route('kades.masyarakat.index')" :navigate="true" variant="ghost" size="md">Reset</x-button>
                @endif
            </div>
        </form>

        @if ($warga->isEmpty())
            <x-card>
                <x-empty-state icon="users" title="Data warga tidak ditemukan" description="Ubah kata kunci pencarian atau pilihan wilayah RT." />
            </x-card>
        @else
            {{-- Tabel Read-Only Warga Desktop (Tanpa NIK) --}}
            <div class="hidden md:block">
                <x-card :flush="true">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                    <th class="px-6 py-3.5">Nama Lengkap</th>
                                    <th class="px-6 py-3.5">L/P · Pekerjaan</th>
                                    <th class="px-6 py-3.5">Wilayah RT</th>
                                    <th class="px-6 py-3.5">Status</th>
                                    <th class="px-6 py-3.5 text-right">Detail</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-primary/[0.06] text-sm">
                                @foreach ($warga as $item)
                                    <tr class="hover:bg-primary-light/30 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-ink">{{ $item->nama_lengkap }}</div>
                                            <div class="text-xs text-ink-soft">{{ $item->tempat_lahir ?? '-' }}, {{ $item->tanggal_lahir?->format('d M Y') }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-xs text-ink-soft">
                                            {{ $item->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }} · {{ $item->pekerjaan ?? '-' }}
                                        </td>
                                        <td class="px-6 py-4 text-xs font-medium text-ink">{{ $item->rt?->nama ?? '-' }}</td>
                                        <td class="px-6 py-4">
                                            <x-badge :tone="$item->status_kependudukan === 'aktif' ? 'success' : 'neutral'">
                                                {{ ucfirst($item->status_kependudukan) }}
                                            </x-badge>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <x-button :href="route('kades.masyarakat.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye">
                                                Detail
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

            {{-- Card List Mobile: Terpisah Jelas, Clean (Tanpa NIK) --}}
            <div class="md:hidden space-y-2.5">
                @foreach ($warga as $item)
                    <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft px-4 py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('kades.masyarakat.show', $item) }}" wire:navigate class="font-heading font-bold text-sm text-ink hover:text-primary line-clamp-1">
                                {{ $item->nama_lengkap }}
                            </a>
                            <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                                <x-badge :tone="$item->status_kependudukan === 'aktif' ? 'success' : 'neutral'">
                                    {{ ucfirst($item->status_kependudukan) }}
                                </x-badge>
                                <span class="text-xs text-ink-soft truncate">{{ $item->rt?->nama ?? '-' }}</span>
                            </div>
                        </div>

                        <x-button :href="route('kades.masyarakat.show', $item)" :navigate="true" variant="outline" size="sm" class="shrink-0">
                            Detail
                        </x-button>
                    </div>
                @endforeach

                @if ($warga->hasPages())
                    <div class="pt-1">{{ $warga->links() }}</div>
                @endif
            </div>
        @endif
    </div>
@endsection
