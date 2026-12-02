@extends('layouts.dashboard-rt')

@section('title', 'Notifikasi Ketua RT — SIGAP')
@section('page-title', 'Pusat Notifikasi RT')
@section('page-subtitle', 'Pemberitahuan laporan masuk, pengantar surat, dan pembaruan status wilayah')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="inline-flex p-1.5 rounded-full bg-white/80 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1 w-full sm:w-auto">
                <a href="{{ route('rt.notifikasi.index', ['filter' => 'all']) }}" wire:navigate @class([
                    'flex-1 sm:flex-none text-center min-h-[40px] px-4 py-2 rounded-full text-xs sm:text-sm font-semibold transition-all',
                    'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $filter === 'all',
                    'text-ink-soft hover:text-primary' => $filter !== 'all',
                ])>Semua</a>
                <a href="{{ route('rt.notifikasi.index', ['filter' => 'unread']) }}" wire:navigate @class([
                    'flex-1 sm:flex-none text-center min-h-[40px] px-4 py-2 rounded-full text-xs sm:text-sm font-semibold transition-all',
                    'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $filter === 'unread',
                    'text-ink-soft hover:text-primary' => $filter !== 'unread',
                ])>Belum Dibaca</a>
            </div>

            <form method="POST" action="{{ route('rt.notifikasi.read-all') }}" class="w-full sm:w-auto">
                @csrf
                <x-button type="submit" variant="secondary" size="md" icon="check-check" class="w-full sm:w-auto min-h-[44px]">
                    Tandai Semua Dibaca
                </x-button>
            </form>
        </div>

        <x-card :flush="true">
            @if ($notifikasi->isEmpty())
                <x-empty-state icon="bell" title="Tidak ada notifikasi" description="Semua pemberitahuan Ketua RT akan tampil di halaman ini." />
            @else
                <div class="divide-y divide-primary/[0.06]">
                    @foreach ($notifikasi as $n)
                        <div @class([
                            'p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4',
                            'bg-primary-light/25' => $n->read_at === null,
                        ])>
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    @if ($n->read_at === null)
                                        <span class="w-2 h-2 rounded-full bg-primary"></span>
                                    @endif
                                    <p class="font-semibold text-sm text-ink">{{ $n->judul }}</p>
                                </div>
                                <p class="text-xs text-ink-soft leading-relaxed">{{ $n->pesan }}</p>
                                <p class="text-[11px] font-mono text-ink-muted">{{ $n->created_at?->format('d M Y H:i') }}</p>
                            </div>

                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                                @if ($n->url)
                                    <x-button :href="$n->url" :navigate="true" variant="outline" size="sm" icon="external-link" class="min-h-[44px] w-full sm:w-auto">Buka</x-button>
                                @endif
                                @if ($n->read_at === null)
                                    <form method="POST" action="{{ route('rt.notifikasi.read', $n) }}">
                                        @csrf
                                        <x-button type="submit" variant="primary" size="sm" icon="check" class="min-h-[44px] w-full sm:w-auto">Tandai Dibaca</x-button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($notifikasi->hasPages())
                    <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $notifikasi->links() }}</div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
