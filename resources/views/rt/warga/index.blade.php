@extends('layouts.dashboard-rt')

@section('title', 'Data Warga RT — SIGAP')
@section('page-title', 'Data Warga RT')
@section('page-subtitle', 'Daftar penduduk berdomisili di wilayah RT Anda (NIK disamarkan pada daftar)')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <form method="GET" action="{{ route('rt.warga.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-center gap-2.5">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama warga..."
                aria-label="Cari nama warga"
                class="w-full lg:w-72 min-h-[44px] px-4 rounded-full bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-base sm:text-sm text-ink placeholder-ink-muted"
            >

            <select name="status" aria-label="Filter status kependudukan" class="w-full lg:w-auto min-h-[44px] px-4 rounded-full bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-base sm:text-sm text-ink">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                <option value="pindah" @selected($status === 'pindah')>Pindah</option>
                <option value="wafat" @selected($status === 'wafat')>Wafat</option>
            </select>

            <div class="flex gap-2 w-full sm:col-span-2 lg:w-auto">
                <x-button type="submit" variant="secondary" size="md" icon="search" class="flex-1 lg:flex-none min-h-[44px]">Cari</x-button>
                @if ($search !== '' || $status !== '')
                    <x-button :href="route('rt.warga.index')" :navigate="true" variant="ghost" size="md" class="min-h-[44px]">Reset</x-button>
                @endif
            </div>
        </form>

        <x-card :flush="true">
            @if ($warga->isEmpty())
                <x-empty-state icon="users" title="Data warga belum tersedia" description="Tidak ditemukan warga di wilayah RT Anda untuk kriteria tersebut." />
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-[720px] w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3.5">Nama Lengkap</th>
                                <th class="px-6 py-3.5">NIK (Tersamar)</th>
                                <th class="px-6 py-3.5">L/P &amp; Lahir</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06] text-sm">
                            @foreach ($warga as $item)
                                <tr class="hover:bg-primary-light/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-ink">{{ $item->nama_lengkap }}</div>
                                        <div class="text-xs text-ink-soft">{{ $item->pekerjaan ?? '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4 font-mono text-xs text-ink-soft">{{ $item->masked_nik }}</td>
                                    <td class="px-6 py-4 text-xs text-ink-soft">
                                        {{ $item->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }} · {{ $item->tanggal_lahir?->format('d M Y') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-badge :tone="$item->status_kependudukan === 'aktif' ? 'success' : ($item->status_kependudukan === 'pindah' ? 'warning' : 'neutral')">
                                            {{ ucfirst($item->status_kependudukan) }}
                                        </x-badge>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <x-button :href="route('rt.warga.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye">Detail &amp; Mutasi</x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden space-y-3 p-4">
                    @foreach ($warga as $item)
                        <div class="rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08] p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-sm text-ink">{{ $item->nama_lengkap }}</p>
                                    <p class="font-mono text-xs text-ink-soft">{{ $item->masked_nik }}</p>
                                </div>
                                <x-badge :tone="$item->status_kependudukan === 'aktif' ? 'success' : 'neutral'">
                                    {{ ucfirst($item->status_kependudukan) }}
                                </x-badge>
                            </div>
                            <a href="{{ route('rt.warga.show', $item) }}" wire:navigate class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full bg-white ring-1 ring-primary/20 text-primary text-sm font-semibold">
                                Detail &amp; Catat Mutasi
                            </a>
                        </div>
                    @endforeach
                </div>

                @if ($warga->hasPages())
                    <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $warga->links() }}</div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
