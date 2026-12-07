@extends('layouts.dashboard-rt')

@section('title', 'Pengantar Surat RT — SIGAP')
@section('page-title', 'Pengantar Surat Warga RT')
@section('page-subtitle', 'Verifikasi pengantar RT untuk pengajuan surat warga sebelum diteruskan ke Kepala Desa')

@section('content')
    @php
        $hasFilter = request()->filled('jenis_surat_id')
            || request()->filled('tanggal_dari')
            || request()->filled('tanggal_sampai');

        $tabs = [
            'menunggu' => 'Menunggu',
            'disetujui' => 'Disetujui / Diteruskan',
            'ditolak' => 'Ditolak',
            'semua' => 'Semua',
        ];
    @endphp

    <div
        x-data="{ showFilters: {{ $hasFilter ? 'true' : 'false' }} }"
        class="space-y-4"
        data-gsap="fade-up"
    >
        {{-- Bar Pilihan Status + Tombol Filter Sejajar --}}
        <div class="flex items-center justify-between gap-2.5">
            <div class="flex items-center gap-2 min-w-0 flex-1 sm:flex-initial">
                <div class="relative flex-1 sm:w-60 min-w-0">
                    <select
                        aria-label="Pilih status pengantar surat"
                        onchange="const u = this.value; if (window.Livewire?.navigate) { window.Livewire.navigate(u); } else { window.location.href = u; }"
                        class="w-full h-10 pl-4 pr-9 rounded-full bg-white/95 ring-1 ring-primary/[0.12] shadow-soft text-xs sm:text-sm font-semibold text-ink appearance-none focus:outline-none focus:ring-2 focus:ring-primary/30 cursor-pointer"
                    >
                        @foreach ($tabs as $tKey => $tLabel)
                            <option
                                value="{{ route('rt.surat.index', array_filter(['tab' => $tKey, 'jenis_surat_id' => request('jenis_surat_id'), 'tanggal_dari' => request('tanggal_dari'), 'tanggal_sampai' => request('tanggal_sampai')])) }}"
                                @selected($activeTab === $tKey)
                            >
                                Status: {{ $tLabel }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-ink-muted absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                </div>

                <button
                    type="button"
                    @click="showFilters = !showFilters"
                    :class="showFilters || {{ $hasFilter ? 'true' : 'false' }} ? 'bg-primary-light text-primary ring-primary/25' : 'bg-white/95 text-ink-soft ring-primary/[0.12]'"
                    class="h-10 px-3.5 rounded-full ring-1 shadow-soft text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 cursor-pointer transition"
                >
                    <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
                    <span>Filter</span>
                    @if ($hasFilter)
                        <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                    @endif
                </button>
            </div>

            <p class="hidden sm:block text-xs text-ink-soft tabular-nums shrink-0">
                <strong class="text-ink">{{ $surat->total() }}</strong> pengajuan
            </p>
        </div>

        {{-- Filter Jenis Surat & Tanggal (Collapsible agar mobile lega) --}}
        <form
            x-show="showFilters"
            x-cloak
            x-transition
            method="GET"
            action="{{ route('rt.surat.index') }}"
            class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-3.5 grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-end"
        >
            <input type="hidden" name="tab" value="{{ $activeTab }}">

            <x-select label="Jenis Surat" name="jenis_surat_id">
                <option value="">Semua Jenis Surat</option>
                @foreach ($jenisList as $jenis)
                    <option value="{{ $jenis->id }}" @selected((string) request('jenis_surat_id') === (string) $jenis->id)>{{ $jenis->nama }}</option>
                @endforeach
            </x-select>

            <x-input label="Dari Tanggal" name="tanggal_dari" type="date" :value="request('tanggal_dari')" />
            <x-input label="Sampai Tanggal" name="tanggal_sampai" type="date" :value="request('tanggal_sampai')" />

            <div class="sm:col-span-3 flex items-center justify-end gap-2 pt-1">
                @if ($hasFilter)
                    <x-button :href="route('rt.surat.index', ['tab' => $activeTab])" :navigate="true" variant="ghost" size="sm" icon="rotate-ccw">
                        Reset
                    </x-button>
                @endif
                <x-button type="submit" variant="primary" size="sm" icon="check">Terapkan Filter</x-button>
            </div>
        </form>

        @if ($surat->isEmpty())
            <x-card>
                <x-empty-state
                    icon="file-check-2"
                    title="Belum ada pengajuan surat pada status ini"
                    description="Ubah pilihan status atau reset filter tanggal/jenis surat untuk melihat data lainnya."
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
                                    <th class="px-6 py-3.5">Jenis Surat</th>
                                    <th class="px-6 py-3.5">Pemohon</th>
                                    <th class="px-6 py-3.5">Tanggal Ajuan</th>
                                    <th class="px-6 py-3.5">Status</th>
                                    <th class="px-6 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-primary/[0.06] text-sm">
                                @foreach ($surat as $item)
                                    @php
                                        $pemohonArr = is_array($item->data_isian['_pemohon'] ?? null) ? $item->data_isian['_pemohon'] : [];
                                        $warga = $item->user?->warga;
                                        $pemohonNama = $pemohonArr['nama'] ?? $warga?->nama_lengkap ?? $item->user?->name ?? '-';
                                        $maskedNik = $warga?->masked_nik ?? (! empty($pemohonArr['nik']) ? substr((string) $pemohonArr['nik'], 0, 4) . '••••••••' . substr((string) $pemohonArr['nik'], -4) : null);
                                    @endphp
                                    <tr class="hover:bg-primary-light/30 transition-colors">
                                        <td class="px-6 py-4">
                                            <a href="{{ route('rt.surat.show', $item) }}" wire:navigate class="font-semibold text-ink hover:text-primary">
                                                {{ $item->jenis?->nama ?? 'Surat Warga' }}
                                            </a>
                                            <div class="mt-0.5 font-mono text-[11px] text-primary">
                                                {{ $item->nomor_surat ?? ('#' . $item->id) }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-xs">
                                            <div class="font-medium text-ink">{{ $pemohonNama }}</div>
                                            @if ($maskedNik)
                                                <div class="font-mono text-[11px] text-ink-soft">{{ $maskedNik }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-xs text-ink-soft tabular-nums">
                                            {{ ($item->tanggal_pengajuan ?? $item->created_at)?->format('d M Y') }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <x-badge :status="$item->status" />
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <x-button :href="route('rt.surat.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye">
                                                Review
                                            </x-button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($surat->hasPages())
                        <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $surat->links() }}</div>
                    @endif
                </x-card>
            </div>

            {{-- Card List Mobile: Terpisah Jelas, Clean (Judul + Status + Pemohon + Tombol Review) --}}
            <div class="md:hidden space-y-2.5">
                @foreach ($surat as $item)
                    @php
                        $pemohonArr = is_array($item->data_isian['_pemohon'] ?? null) ? $item->data_isian['_pemohon'] : [];
                        $pemohonNama = $pemohonArr['nama'] ?? $item->user?->warga?->nama_lengkap ?? $item->user?->name ?? '-';
                    @endphp
                    <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft px-4 py-3.5 flex items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('rt.surat.show', $item) }}" wire:navigate class="font-heading font-bold text-sm text-ink hover:text-primary line-clamp-1">
                                {{ $item->jenis?->nama ?? 'Surat Warga' }}
                            </a>
                            <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                                <x-badge :status="$item->status" />
                                <span class="text-xs text-ink-soft truncate">{{ $pemohonNama }}</span>
                            </div>
                        </div>

                        <x-button :href="route('rt.surat.show', $item)" :navigate="true" variant="outline" size="sm" class="shrink-0">
                            Review
                        </x-button>
                    </div>
                @endforeach

                @if ($surat->hasPages())
                    <div class="pt-1">{{ $surat->links() }}</div>
                @endif
            </div>
        @endif
    </div>
@endsection
