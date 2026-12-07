@extends('layouts.admin')

@section('title', 'Aparatur Desa — Admin SIGAP')
@section('page-title', 'Data Aparatur & Pemerintah Desa')
@section('page-subtitle', 'Kelola struktur perangkat desa, kepala dusun, RW, RT, masa jabatan, dan SK pengangkatan (Permendagri 47/2016)')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- Ringkasan Aparatur --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white shadow-green p-5 flex items-center justify-between">
                <div>
                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-white/75">APARATUR AKTIF</p>
                    <p class="font-heading text-[28px] font-extrabold mt-1 tabular-nums">{{ number_format($aktifCount) }}</p>
                </div>
                <div class="w-11 h-11 rounded-[14px] bg-white/15 ring-1 ring-white/20 flex items-center justify-center">
                    <i data-lucide="badge-check" class="w-5 h-5"></i>
                </div>
            </div>

            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-5 flex items-center justify-between">
                <div>
                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">TOTAL TERDATA</p>
                    <p class="font-heading text-[28px] font-extrabold text-ink mt-1 tabular-nums">{{ number_format($totalCount) }}</p>
                </div>
                <div class="w-11 h-11 rounded-[14px] bg-secondary-light text-primary flex items-center justify-center">
                    <i data-lucide="users" class="w-5 h-5"></i>
                </div>
            </div>

            <div class="rounded-2xl bg-white/90 ring-1 ring-black/[0.03] shadow-soft p-5 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-ink">Tambah Perangkat / Ketua Wilayah</p>
                    <p class="text-[11px] text-ink-soft mt-0.5">Foto formal 3:4 &amp; arsip SK PDF</p>
                </div>
                <x-button :href="route('admin.aparatur.create')" :navigate="true" variant="primary" size="md" icon="plus">
                    Tambah
                </x-button>
            </div>
        </div>

        {{-- Bagan Cabang-Cabang Pemerintahan Desa (Permendagri 47/2016) --}}
        <x-card title="Bagan Cabang Pemerintahan Desa" subtitle="Struktur organisasi perangkat desa dari Kepala Desa hingga Sekretariat, Pelaksana Teknis, dan Kewilayahan (Dusun/RW/RT)">
            @php
                $hasAnyHierarchy = collect($hierarchy ?? [])->flatten()->isNotEmpty();
            @endphp

            @if (! $hasAnyHierarchy)
                <x-empty-state icon="git-fork" title="Bagan pemerintahan belum terisi" description="Tambahkan Kepala Desa, Sekretaris Desa, Kaur/Kasi, dan Kepala Wilayah untuk membentuk bagan cabang pemerintahan." />
            @else
                <div class="space-y-6">
                    {{-- Level 1: Kepala Desa --}}
                    <div class="flex flex-col items-center">
                        <div class="flex flex-wrap justify-center gap-4">
                            @forelse ($hierarchy['kades'] as $node)
                                <a href="{{ route('admin.aparatur.edit', $node) }}" wire:navigate class="group w-64 rounded-2xl bg-gradient-to-br from-primary-mid to-primary-dark text-white p-4 shadow-green ring-2 ring-primary/20 transition hover:-translate-y-0.5">
                                    <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-secondary-light">Pimpinan Pemerintahan</p>
                                    <p class="font-heading font-extrabold text-base mt-1">{{ $node->nama_lengkap }}</p>
                                    <p class="text-xs text-white/85 mt-0.5">{{ $node->jabatan_label }}</p>
                                    <p class="text-[11px] font-mono text-white/70 mt-1.5">{{ $node->nip ? 'NIP ' . $node->nip : ($node->no_hp ?? '-') }}</p>
                                </a>
                            @empty
                                <div class="w-64 rounded-2xl border-2 border-dashed border-primary/25 p-4 text-center text-xs text-ink-soft">
                                    Jabatan Kepala Desa belum terisi
                                </div>
                            @endforelse
                        </div>
                        <div class="hidden md:block w-0.5 h-6 bg-primary/30"></div>
                    </div>

                    {{-- Garis Percabangan 3 Pilar Pemerintah Desa --}}
                    <div class="relative pt-2 md:pt-5 md:border-t-2 md:border-primary/25 grid grid-cols-1 lg:grid-cols-3 gap-5">
                        {{-- Cabang 1: Sekretariat Desa (Sekdes + Kaur) --}}
                        <div class="rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2 pb-2 border-b border-primary/10">
                                <div>
                                    <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/70">CABANG 1</p>
                                    <h4 class="font-heading font-bold text-sm text-ink">Sekretariat Desa</h4>
                                </div>
                                <x-badge tone="primary">Unsur Staf</x-badge>
                            </div>

                            @foreach ($hierarchy['sekdes'] as $node)
                                <a href="{{ route('admin.aparatur.edit', $node) }}" wire:navigate class="block rounded-xl bg-white p-3 ring-1 ring-primary/15 shadow-soft hover:ring-primary/40 transition">
                                    <p class="text-[10.5px] font-bold uppercase text-primary">{{ $node->jabatan_label }}</p>
                                    <p class="font-semibold text-sm text-ink mt-0.5">{{ $node->nama_lengkap }}</p>
                                    <p class="text-[11px] font-mono text-ink-soft">{{ $node->nip ? 'NIP ' . $node->nip : ($node->no_hp ?? '-') }}</p>
                                </a>
                            @endforeach

                            <div class="pl-3 border-l-2 border-primary/25 space-y-2">
                                @forelse ($hierarchy['kaur'] as $node)
                                    <a href="{{ route('admin.aparatur.edit', $node) }}" wire:navigate class="block rounded-xl bg-white/95 p-3 ring-1 ring-primary/[0.08] hover:bg-primary-light/40 transition">
                                        <p class="text-[10.5px] font-bold uppercase text-primary/80">{{ $node->jabatan_label }}</p>
                                        <p class="font-semibold text-xs text-ink mt-0.5">{{ $node->nama_lengkap }}</p>
                                        <p class="text-[11px] text-ink-soft">{{ $node->keterangan ?: ($node->no_hp ?? '-') }}</p>
                                    </a>
                                @empty
                                    <p class="text-xs text-ink-muted italic">Belum ada Kaur Keuangan / Umum</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- Cabang 2: Pelaksana Teknis (Kasi) --}}
                        <div class="rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2 pb-2 border-b border-primary/10">
                                <div>
                                    <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/70">CABANG 2</p>
                                    <h4 class="font-heading font-bold text-sm text-ink">Pelaksana Teknis (Kasi)</h4>
                                </div>
                                <x-badge tone="secondary">Operasional</x-badge>
                            </div>

                            <div class="space-y-2">
                                @forelse ($hierarchy['kasi'] as $node)
                                    <a href="{{ route('admin.aparatur.edit', $node) }}" wire:navigate class="block rounded-xl bg-white p-3 ring-1 ring-primary/10 hover:ring-primary/40 transition">
                                        <p class="text-[10.5px] font-bold uppercase text-primary">{{ $node->jabatan_label }}</p>
                                        <p class="font-semibold text-sm text-ink mt-0.5">{{ $node->nama_lengkap }}</p>
                                        <p class="text-[11px] text-ink-soft">{{ $node->keterangan ?: ($node->no_hp ?? '-') }}</p>
                                    </a>
                                @empty
                                    <p class="text-xs text-ink-muted italic">Belum ada Kepala Seksi tercatat</p>
                                @endforelse
                            </div>

                            @if ($hierarchy['staf']->isNotEmpty())
                                <div class="pt-2 border-t border-primary/10 space-y-1.5">
                                    <p class="text-[10px] font-bold uppercase text-ink-muted">Staf Administrasi</p>
                                    @foreach ($hierarchy['staf'] as $st)
                                        <div class="text-xs font-medium text-ink bg-white/80 rounded-lg px-2.5 py-1.5 ring-1 ring-primary/[0.06]">{{ $st->nama_lengkap }}</div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Cabang 3: Pelaksana Kewilayahan (Kadus -> RW -> RT) --}}
                        <div class="rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2 pb-2 border-b border-primary/10">
                                <div>
                                    <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/70">CABANG 3</p>
                                    <h4 class="font-heading font-bold text-sm text-ink">Pelaksana Kewilayahan</h4>
                                </div>
                                <x-badge tone="info">Dusun / RW / RT</x-badge>
                            </div>

                            <div class="space-y-2">
                                @foreach ($hierarchy['kadus'] as $node)
                                    <a href="{{ route('admin.aparatur.edit', $node) }}" wire:navigate class="block rounded-xl bg-white p-3 ring-1 ring-primary/15 hover:ring-primary/40 transition">
                                        <p class="text-[10.5px] font-bold uppercase text-primary">{{ $node->jabatan_label }} @if($node->wilayah) · {{ $node->wilayah->nama }} @endif</p>
                                        <p class="font-semibold text-sm text-ink mt-0.5">{{ $node->nama_lengkap }}</p>
                                    </a>
                                @endforeach

                                <div class="pl-3 border-l-2 border-primary/25 space-y-2">
                                    @forelse ($hierarchy['rw_rt'] as $node)
                                        <a href="{{ route('admin.aparatur.edit', $node) }}" wire:navigate class="block rounded-xl bg-white/95 p-2.5 ring-1 ring-primary/[0.08] hover:bg-primary-light/40 transition">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[10.5px] font-bold uppercase text-info">{{ $node->jabatan_label }}</span>
                                                @if ($node->wilayah)
                                                    <span class="text-[10.5px] font-mono text-ink-soft">{{ $node->wilayah->nama }}</span>
                                                @endif
                                            </div>
                                            <p class="font-semibold text-xs text-ink mt-0.5">{{ $node->nama_lengkap }}</p>
                                            @if ($node->parent)
                                                <p class="text-[10.5px] text-ink-muted">Koordinasi: {{ $node->parent->nama_lengkap }}</p>
                                            @endif
                                        </a>
                                    @empty
                                        <p class="text-xs text-ink-muted italic">Belum ada Ketua RW / Ketua RT tercatat</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </x-card>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.aparatur.index') }}" class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama, NIP, atau email..."
                class="flex-1 min-w-[200px] max-w-sm h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
            >
            <select name="jabatan" class="h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink">
                <option value="">Semua Jabatan</option>
                @foreach (\App\Enums\JabatanAparatur::options() as $val => $lbl)
                    <option value="{{ $val }}" @selected($jabatanFilter === $val)>{{ $lbl }}</option>
                @endforeach
            </select>
            <select name="status" class="h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
                <option value="tidak_aktif" @selected($statusFilter === 'tidak_aktif')>Tidak Aktif</option>
            </select>
            <x-button type="submit" variant="secondary" size="md" icon="search">Filter</x-button>
        </form>

        <x-card :flush="true">
            @if ($aparatur->isEmpty())
                <x-empty-state icon="badge-check" title="Belum ada data aparatur desa" description="Tambahkan Kepala Desa, Sekretaris, Kaur/Kasi, Kadus, RW, dan RT." />
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3.5">Pejabat &amp; NIP</th>
                                <th class="px-6 py-3.5">Jabatan &amp; Wilayah</th>
                                <th class="px-6 py-3.5">Masa Jabatan</th>
                                <th class="px-6 py-3.5">Status &amp; SK</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06] text-sm">
                            @foreach ($aparatur as $item)
                                <tr class="hover:bg-primary-light/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-12 rounded-xl overflow-hidden bg-primary-softer ring-1 ring-primary/10 shrink-0 flex items-center justify-center">
                                                @if ($item->foto)
                                                    <img src="{{ Storage::url($item->foto) }}" alt="{{ $item->nama_lengkap }}" class="w-full h-full object-cover">
                                                @else
                                                    <i data-lucide="user" class="w-4 h-4 text-primary/60"></i>
                                                @endif
                                            </div>
                                            <div>
                                                <p class="font-semibold text-ink">{{ $item->nama_lengkap }}</p>
                                                <p class="text-xs text-ink-soft font-mono">
                                                    {{ $item->nip ? 'NIP ' . $item->nip : ($item->no_hp ?: 'Tanpa NIP') }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-badge tone="primary">{{ $item->jabatan_label }}</x-badge>
                                        <div class="text-xs text-ink-soft mt-1">
                                            @if ($item->wilayah) Wilayah: {{ $item->wilayah->nama }} @endif
                                            @if ($item->parent) · Atasan: {{ $item->parent->nama_lengkap }} @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-mono text-ink-soft">
                                        {{ $item->masa_jabatan_mulai?->format('d/m/Y') ?? '-' }} — {{ $item->masa_jabatan_selesai?->format('d/m/Y') ?? 'Sekarang' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <x-badge :tone="$item->status === 'aktif' ? 'success' : 'neutral'">
                                                {{ $item->status === 'aktif' ? 'Aktif' : 'Tidak Aktif' }}
                                            </x-badge>
                                            @if ($item->sk_pengangkatan)
                                                <a href="{{ route('admin.aparatur.sk', $item) }}" target="_blank" class="text-xs font-semibold text-primary hover:underline">
                                                    SK PDF
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <x-button :href="route('admin.aparatur.edit', $item)" :navigate="true" variant="outline" size="sm" icon="pencil">Edit</x-button>
                                            <form method="POST" action="{{ route('admin.aparatur.destroy', $item) }}" onsubmit="return confirm('Hapus data aparatur {{ addslashes($item->nama_lengkap) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" variant="ghost" size="sm" class="text-danger hover:bg-danger/10">Hapus</x-button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="md:hidden divide-y divide-primary/[0.06]">
                    @foreach ($aparatur as $item)
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-sm text-ink">{{ $item->nama_lengkap }}</p>
                                    <p class="text-xs text-primary font-medium">{{ $item->jabatan_label }}</p>
                                </div>
                                <x-badge :tone="$item->status === 'aktif' ? 'success' : 'neutral'">{{ ucfirst(str_replace('_', ' ', $item->status)) }}</x-badge>
                            </div>
                            <p class="text-xs text-ink-soft">
                                {{ $item->wilayah?->nama ?? 'Kantor Desa' }} · {{ $item->no_hp ?? '-' }}
                            </p>
                            <div class="flex items-center gap-2">
                                <x-button :href="route('admin.aparatur.edit', $item)" :navigate="true" variant="outline" size="sm" class="flex-1">Edit</x-button>
                                @if ($item->sk_pengangkatan)
                                    <x-button :href="route('admin.aparatur.sk', $item)" target="_blank" variant="ghost" size="sm">SK</x-button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
@endsection
