@extends('layouts.kades')

@section('title', 'Pengumuman Desa — Kepala Desa')
@section('page-title', 'Pengumuman Resmi Desa')
@section('page-subtitle', 'Publikasikan pengumuman resmi untuk seluruh warga desa atau khusus wilayah RT tertentu')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- Filter & Tombol Tambah --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="inline-flex flex-wrap p-1 rounded-full bg-white/80 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                @foreach (['' => 'Semua Target', 'semua' => 'Seluruh Desa', 'rt' => 'Khusus RT'] as $k => $label)
                    <a
                        href="{{ route('kades.pengumuman.index', array_filter(['tipe' => $k, 'q' => $search])) }}"
                        wire:navigate
                        @class([
                            'px-4 py-2 rounded-full text-xs font-semibold transition-all',
                            'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $tipe === $k,
                            'text-ink-soft hover:text-primary' => $tipe !== $k,
                        ])
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <form method="GET" action="{{ route('kades.pengumuman.index') }}" class="flex items-center gap-2">
                    @if ($tipe !== '')
                        <input type="hidden" name="tipe" value="{{ $tipe }}">
                    @endif
                    <div class="relative">
                        <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari pengumuman..."
                            class="h-10 pl-10 pr-4 rounded-full bg-white/90 ring-1 ring-primary/[0.12] shadow-soft text-xs text-ink focus:outline-none focus:ring-2 focus:ring-primary/30"
                        >
                    </div>
                </form>

                <x-button :href="route('kades.pengumuman.create')" :navigate="true" variant="primary" size="md" icon="plus">
                    Buat Pengumuman
                </x-button>
            </div>
        </div>

        @if ($pengumuman->isEmpty())
            <x-card>
                <x-empty-state
                    icon="megaphone"
                    title="Belum ada pengumuman"
                    description="Buat pengumuman resmi pertama untuk disampaikan kepada warga desa atau wilayah RT."
                />
            </x-card>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($pengumuman as $item)
                    @php
                        $isExpired = $item->expires_at && $item->expires_at->isPast();
                    @endphp
                    <x-card :interactive="true" class="flex flex-col justify-between">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                <x-badge :tone="$item->tipe === 'semua' ? 'primary' : 'info'">
                                    {{ $item->tipe === 'semua' ? 'Seluruh Masyarakat' : ($item->rt?->nama ?? 'RT Tertentu') }}
                                </x-badge>
                                @if (! $item->is_active)
                                    <x-badge tone="neutral">Nonaktif</x-badge>
                                @elseif ($isExpired)
                                    <x-badge tone="warning">Kedaluwarsa</x-badge>
                                @else
                                    <x-badge tone="success">Aktif</x-badge>
                                @endif
                            </div>

                            <h3 class="font-heading text-base font-bold tracking-tightest text-ink line-clamp-2">{{ $item->judul }}</h3>
                            <p class="text-xs text-ink-soft mt-2 line-clamp-3 leading-relaxed">
                                {{ \Illuminate\Support\Str::limit(html_entity_decode(strip_tags((string) $item->isi)), 140) }}
                            </p>
                        </div>

                        <div class="mt-4 pt-3 border-t border-primary/[0.06] space-y-3">
                            <div class="flex items-center justify-between text-[11px] text-ink-soft">
                                <span class="flex items-center gap-1 truncate">
                                    <i data-lucide="user" class="w-3 h-3 shrink-0"></i>
                                    <span class="truncate">{{ $item->publishedBy?->name ?? 'Kepala Desa' }}</span>
                                </span>
                                <span class="font-mono shrink-0">{{ $item->published_at?->format('d M Y') ?? '-' }}</span>
                            </div>

                            <div class="flex gap-2">
                                <x-button :href="route('kades.pengumuman.edit', $item)" :navigate="true" variant="outline" size="sm" icon="edit-2" class="flex-1">
                                    Edit
                                </x-button>
                                <form
                                    action="{{ route('kades.pengumuman.destroy', $item) }}"
                                    method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus pengumuman ini?')"
                                    class="flex-1"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full h-9 inline-flex items-center justify-center gap-1.5 px-3 rounded-full bg-white ring-1 ring-danger/40 text-xs font-semibold text-danger hover:bg-danger/5 transition cursor-pointer">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </x-card>
                @endforeach
            </div>

            @if ($pengumuman->hasPages())
                <div>{{ $pengumuman->links() }}</div>
            @endif
        @endif
    </div>
@endsection
