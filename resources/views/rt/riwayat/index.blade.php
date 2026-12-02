@extends('layouts.dashboard-rt')

@section('title', 'Riwayat Penanganan RT — SIGAP')
@section('page-title', 'Riwayat Penanganan')
@section('page-subtitle', 'Arsip aduan warga yang telah diselesaikan RT maupun diputuskan Kepala Desa')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <form method="GET" action="{{ route('rt.riwayat.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-center gap-2.5 flex-1">
                <select name="status" aria-label="Filter status riwayat" class="w-full lg:w-auto min-h-[44px] px-4 rounded-full bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-base sm:text-sm text-ink">
                    <option value="">Semua Status Riwayat</option>
                    @foreach ($riwayatStatuses as $st)
                        <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>

                <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" aria-label="Tanggal mulai" class="w-full lg:w-auto min-h-[44px] px-4 rounded-full bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-base sm:text-sm text-ink">
                <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" aria-label="Tanggal selesai" class="w-full lg:w-auto min-h-[44px] px-4 rounded-full bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-base sm:text-sm text-ink">

                <x-button type="submit" variant="secondary" size="md" icon="filter" class="min-h-[44px] w-full sm:w-auto">Filter</x-button>
            </form>

            <x-button :href="route('rt.riwayat.export', request()->query())" variant="outline" size="md" icon="download" class="min-h-[44px] w-full lg:w-auto">
                Ekspor CSV
            </x-button>
        </div>

        <x-card :flush="true">
            @if ($laporan->isEmpty())
                <x-empty-state icon="history" title="Belum ada riwayat penanganan" description="Laporan yang sudah selesai RT atau divalidasi Kades akan tampil di arsip ini." />
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-[720px] w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3.5">Nomor &amp; Judul</th>
                                <th class="px-6 py-3.5">Kategori</th>
                                <th class="px-6 py-3.5">Jalur</th>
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
                                        <div class="font-semibold text-ink">{{ $item->judul }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-ink-soft">{{ $item->kategori?->nama ?? '-' }}</td>
                                    <td class="px-6 py-4 text-xs text-ink-soft">{{ $item->jalur_penanganan ? ucfirst($item->jalur_penanganan) : '-' }}</td>
                                    <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">{{ $item->updated_at?->format('d M Y') }}</td>
                                    <td class="px-6 py-4"><x-badge :status="$item->status" /></td>
                                    <td class="px-6 py-4 text-right">
                                        <x-button :href="route('rt.laporan.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye">Detail</x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden space-y-3 p-4">
                    @foreach ($laporan as $item)
                        <div class="rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08] p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <span class="font-mono text-xs font-bold text-primary">{{ $item->nomor_laporan }}</span>
                                <x-badge :status="$item->status" />
                            </div>
                            <p class="font-semibold text-sm text-ink">{{ $item->judul }}</p>
                            <p class="text-xs text-ink-soft">{{ $item->kategori?->nama ?? '-' }} · {{ $item->updated_at?->format('d M Y') }}</p>
                            <a href="{{ route('rt.laporan.show', $item) }}" wire:navigate class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full bg-white ring-1 ring-primary/20 text-primary text-sm font-semibold">
                                Lihat Detail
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
