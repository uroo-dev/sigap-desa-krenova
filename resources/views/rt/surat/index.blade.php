@extends('layouts.dashboard-rt')

@section('title', 'Pengantar Surat RT — SIGAP')
@section('page-title', 'Pengantar Surat Warga RT')
@section('page-subtitle', 'Verifikasi pengantar RT untuk pengajuan surat warga sebelum diteruskan ke Kepala Desa')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap p-1.5 rounded-2xl sm:rounded-full bg-white/80 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
            @php
                $tabs = [
                    'menunggu' => 'Menunggu',
                    'disetujui' => 'Disetujui / Diteruskan',
                    'ditolak' => 'Ditolak',
                    'semua' => 'Semua',
                ];
            @endphp
            @foreach ($tabs as $tKey => $tLabel)
                <a
                    href="{{ route('rt.surat.index', ['tab' => $tKey]) }}"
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

        <form method="GET" action="{{ route('rt.surat.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-center gap-2.5">
            <input type="hidden" name="tab" value="{{ $activeTab }}">

            <select name="jenis_surat_id" aria-label="Filter jenis surat" class="w-full lg:w-auto min-h-[44px] px-4 rounded-full bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-base sm:text-sm text-ink">
                <option value="">Semua Jenis Surat</option>
                @foreach ($jenisList as $jenis)
                    <option value="{{ $jenis->id }}" @selected((string) request('jenis_surat_id') === (string) $jenis->id)>{{ $jenis->nama }}</option>
                @endforeach
            </select>

            <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" aria-label="Tanggal mulai" class="w-full lg:w-auto min-h-[44px] px-4 rounded-full bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-base sm:text-sm text-ink">
            <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" aria-label="Tanggal selesai" class="w-full lg:w-auto min-h-[44px] px-4 rounded-full bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-base sm:text-sm text-ink">

            <div class="flex gap-2 w-full sm:col-span-2 lg:w-auto">
                <x-button type="submit" variant="secondary" size="md" icon="filter" class="flex-1 lg:flex-none min-h-[44px]">Filter</x-button>
                @if (request()->hasAny(['jenis_surat_id', 'tanggal_dari', 'tanggal_sampai']))
                    <x-button :href="route('rt.surat.index', ['tab' => $activeTab])" :navigate="true" variant="ghost" size="md" class="min-h-[44px]">Reset</x-button>
                @endif
            </div>
        </form>

        <x-card :flush="true">
            @if ($surat->isEmpty())
                <x-empty-state icon="file-text" title="Belum ada pengajuan surat" description="Permohonan pengantar surat warga pada tab ini masih kosong." />
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-[720px] w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3.5">Jenis Surat</th>
                                <th class="px-6 py-3.5">Pemohon</th>
                                <th class="px-6 py-3.5">NIK (Tersamar)</th>
                                <th class="px-6 py-3.5">Tanggal Ajuan</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06] text-sm">
                            @foreach ($surat as $item)
                                <tr class="hover:bg-primary-light/30 transition-colors">
                                    <td class="px-6 py-4 font-semibold text-ink">{{ $item->jenis?->nama ?? '-' }}</td>
                                    <td class="px-6 py-4 text-xs text-ink-soft">{{ $item->user?->name ?? ($item->data_isian['nama_pemohon'] ?? '-') }}</td>
                                    <td class="px-6 py-4 font-mono text-xs text-ink-soft">{{ $item->user?->warga?->masked_nik ?? '-' }}</td>
                                    <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">{{ ($item->tanggal_pengajuan ?? $item->created_at)?->format('d M Y') }}</td>
                                    <td class="px-6 py-4"><x-badge :status="$item->status" /></td>
                                    <td class="px-6 py-4 text-right">
                                        <x-button :href="route('rt.surat.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye">Review</x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden space-y-3 p-4">
                    @foreach ($surat as $item)
                        <div class="rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08] p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <span class="font-semibold text-sm text-ink">{{ $item->jenis?->nama ?? '-' }}</span>
                                <x-badge :status="$item->status" />
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-xs text-ink-soft">
                                <div><span class="block text-[10.5px] uppercase text-ink-muted">Pemohon</span>{{ $item->user?->name ?? ($item->data_isian['nama_pemohon'] ?? '-') }}</div>
                                <div><span class="block text-[10.5px] uppercase text-ink-muted">NIK</span>{{ $item->user?->warga?->masked_nik ?? '-' }}</div>
                            </div>
                            <a href="{{ route('rt.surat.show', $item) }}" wire:navigate class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full bg-gradient-to-r from-primary to-primary-mid text-white text-sm font-semibold">
                                Review Pengantar
                            </a>
                        </div>
                    @endforeach
                </div>

                @if ($surat->hasPages())
                    <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $surat->links() }}</div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
