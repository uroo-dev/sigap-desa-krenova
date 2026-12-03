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
