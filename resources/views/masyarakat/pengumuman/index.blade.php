@extends('layouts.dashboard')

@section('title', 'Pengumuman Desa — Warga')
@section('page-title', 'Pengumuman Desa')
@section('page-subtitle', 'Informasi terbaru dari Pemerintah Desa untuk warga')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="inline-flex p-1 rounded-full bg-white/75 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
            <a href="{{ route('masyarakat.pengumuman.index') }}" wire:navigate
                class="px-4 py-2 rounded-full text-xs font-semibold bg-gradient-to-r from-primary to-primary-mid text-white shadow-green">
                Semua
            </a>
        </div>

        @if ($pengumuman->isEmpty())
            <x-card>
                <x-empty-state
                    icon="bullhorn"
                    title="Belum ada pengumuman"
                    description="Belum ada pengumuman resmi dari Pemerintah Desa untuk RT Anda."
                />
            </x-card>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($pengumuman as $item)
                    <x-card :interactive="true">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <x-badge tone="{{ $item->tipe === 'semua' ? 'primary' : 'secondary' }}">
                                {{ $item->tipe === 'semua' ? 'Seluruh Masyarakat' : 'RT Tertentu' }}
                            </x-badge>
                            <span class="text-[11px] text-ink-soft">{{ $item->published_at?->format('d M Y') }}</span>
                        </div>
                        <h3 class="font-heading text-base font-bold tracking-tightest text-ink line-clamp-2">{{ $item->judul }}</h3>
                        <p class="text-xs text-ink-soft mt-1.5 line-clamp-3">{{ \Illuminate\Support\Str::limit(strip_tags($item->isi), 140) }}</p>

                        <div class="mt-3 pt-3 border-t border-primary/[0.06] flex items-center justify-between text-xs text-ink-muted">
                            <span class="flex items-center gap-1">
                                <i data-lucide="user" class="w-3 h-3"></i>
                                {{ $item->publishedBy?->name ?? '-' }}
                            </span>
                            <span class="flex items-center gap-1">
                                <i data-lucide="calendar" class="w-3 h-3"></i>
                                {{ $item->published_at?->format('d M Y H:i') }}
                            </span>
                        </div>

                        @if ($item->expires_at)
                            <div class="mt-2 text-[10px] text-warning font-medium">
                                ⚠ Berlaku hingga {{ $item->expires_at->format('d M Y H:i') }}
                            </div>
                        @endif
                    </x-card>
                @endforeach
            </div>

            @if ($pengumuman->hasPages())
                <div>{{ $pengumuman->links() }}</div>
            @endif
        @endif
    </div>
@endsection
