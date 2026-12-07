@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Aktivitas Saya — SIGAP')
@section('page-title', 'Profil Saya')
@section('page-subtitle', 'Riwayat aktivitas terbaru akun Anda di SIGAP')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        @include('masyarakat.profil._hero')
        @include('masyarakat.profil._subnav')

        <div class="fade-in space-y-4">
            <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
                <div class="flex flex-wrap items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                        <i data-lucide="history" class="h-4 w-4"></i>
                    </div>
                    <div>
                        <h3 class="font-heading text-[15px] font-bold text-ink">Aktivitas Terbaru</h3>
                        <p class="text-[11px] text-ink-soft tabular-nums">{{ $totalActivities }} aksi tercatat pada akun Anda</p>
                    </div>

                    <div class="ml-auto flex flex-wrap items-center gap-1.5">
                        @foreach ([
                            '' => 'Semua',
                            'profil_masyarakat' => 'Profil',
                            'masyarakat_surat' => 'Surat',
                            'laporan_lampiran' => 'Laporan',
                        ] as $katKey => $katLabel)
                            <a
                                href="{{ route('masyarakat.profil.aktivitas', $katKey !== '' ? ['kategori' => $katKey] : []) }}"
                                wire:navigate
                                @class([
                                    'inline-flex h-8 items-center rounded-full px-3 text-[11.5px] font-semibold transition',
                                    'bg-primary text-white shadow-soft' => (string) ($selectedKategori ?? '') === $katKey,
                                    'bg-white text-ink-soft ring-1 ring-primary/15 hover:text-primary' => (string) ($selectedKategori ?? '') !== $katKey,
                                ])
                            >
                                {{ $katLabel }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="p-5">
                    @if ($activities->isEmpty())
                        <x-empty-state
                            icon="history"
                            title="Belum Ada Aktivitas"
                            description="Aktivitas laporan, pengajuan surat, dan pembaruan profil Anda akan tercatat di sini."
                        />
                    @else
                        <div class="relative space-y-5 before:absolute before:left-[15px] before:top-2 before:bottom-2 before:w-px before:bg-primary/10">
                            @foreach ($activities as $act)
                                @php
                                    $badgeStyle = match ($act->log_name) {
                                        'masyarakat_surat' => ['bg-info/15 text-info', 'file-check'],
                                        'laporan_lampiran', 'masyarakat_peninjauan' => ['bg-warning/15 text-warning', 'clipboard-list'],
                                        default => ['bg-gradient-to-br from-primary-mid to-primary-dark text-white', 'check'],
                                    };
                                @endphp
                                <div class="relative flex gap-3">
                                    <div class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full ring-4 ring-white {{ $badgeStyle[0] }}">
                                        <i data-lucide="{{ $badgeStyle[1] }}" class="h-3.5 w-3.5"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-[13px] font-semibold text-ink">{{ $act->description }}</p>
                                        <p class="mt-1 text-[10.5px] text-ink-muted flex items-center gap-1 tabular-nums">
                                            <i data-lucide="clock" class="h-3 w-3"></i>
                                            {{ $act->created_at?->diffForHumans() }} &bull; {{ $act->created_at?->format('d M Y H:i') }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($activities->hasPages())
                    <div class="border-t border-primary/[0.06] bg-canvas/40 px-5 py-3">
                        {{ $activities->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
