@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Dashboard Masyarakat — SIGAP')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Ringkasan laporan dan layanan surat Anda')

@section('content')
    <div
        x-data="{
            mobileTab: 'surat',
            isDesktop: window.innerWidth >= 768
        }"
        @resize.window="isDesktop = window.innerWidth >= 768"
        class="space-y-4 sm:space-y-5"
        data-gsap="fade-up"
    >
        {{-- 1. Hero Ringkas + 2-Side CTA Buttons di Mobile --}}
        <section class="rounded-[22px] bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white p-4 sm:p-6 shadow-green">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="inline-flex items-center gap-1.5 text-[10.5px] font-bold uppercase tracking-[0.08em] text-secondary-light">
                        <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                        <span>Portal Masyarakat</span>
                    </div>
                    <h2 class="font-heading text-xl sm:text-2xl font-extrabold tracking-tightest text-white">
                        {{ $sapaan }}, {{ $namaUser }}
                    </h2>
                    <p class="text-xs sm:text-sm text-white/80">
                        <span class="font-semibold text-white tabular-nums">{{ number_format($laporan['laporan_menunggu']) }}</span> menunggu ·
                        <span class="font-semibold text-white tabular-nums">{{ number_format($laporan['laporan_dalam_proses']) }}</span> diproses ·
                        <span class="font-semibold text-white tabular-nums">{{ number_format($laporan['laporan_selesai']) }}</span> selesai
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5 shrink-0">
                    <x-button :href="route('masyarakat.laporan.create')" :navigate="true" variant="secondary" size="md" icon="plus" class="justify-center">
                        Buat Laporan
                    </x-button>
                    <x-button :href="route('masyarakat.surat.index')" :navigate="true" variant="outline" size="md" icon="file-check" class="bg-white/95 border-0 justify-center">
                        Ajukan Surat
                    </x-button>
                </div>
            </div>
        </section>

        {{-- 2. Stat Cards: Selalu 2-Side (2 Kolom) di Mobile, 4 Kolom di Desktop --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="rounded-2xl bg-white/95 ring-1 ring-black/[0.04] shadow-soft p-3.5 sm:p-5 flex flex-col justify-between transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-center justify-between gap-2">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-secondary-light text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                    </div>
                    <span class="text-[10px] font-semibold text-ink-muted">Semua</span>
                </div>
                <div class="mt-3">
                    <p class="font-heading text-2xl sm:text-[28px] font-extrabold tracking-tightest tabular-nums text-ink leading-none">
                        {{ number_format($laporan['total_laporan']) }}
                    </p>
                    <p class="mt-1.5 text-[11px] sm:text-xs font-medium text-ink-soft truncate">Total Laporan</p>
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 ring-1 ring-black/[0.04] shadow-soft p-3.5 sm:p-5 flex flex-col justify-between transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-center justify-between gap-2">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-warning/10 text-warning flex items-center justify-center shrink-0">
                        <i data-lucide="clock" class="w-4 h-4"></i>
                    </div>
                    <span class="text-[10px] font-semibold text-warning">Baru</span>
                </div>
                <div class="mt-3">
                    <p class="font-heading text-2xl sm:text-[28px] font-extrabold tracking-tightest tabular-nums text-ink leading-none">
                        {{ number_format($laporan['laporan_menunggu']) }}
                    </p>
                    <p class="mt-1.5 text-[11px] sm:text-xs font-medium text-ink-soft truncate">Menunggu</p>
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 ring-1 ring-black/[0.04] shadow-soft p-3.5 sm:p-5 flex flex-col justify-between transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-center justify-between gap-2">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-info/10 text-info flex items-center justify-center shrink-0">
                        <i data-lucide="loader" class="w-4 h-4"></i>
                    </div>
                    <span class="text-[10px] font-semibold text-info">Aktif</span>
                </div>
                <div class="mt-3">
                    <p class="font-heading text-2xl sm:text-[28px] font-extrabold tracking-tightest tabular-nums text-ink leading-none">
                        {{ number_format($laporan['laporan_dalam_proses']) }}
                    </p>
                    <p class="mt-1.5 text-[11px] sm:text-xs font-medium text-ink-soft truncate">Dalam Proses</p>
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 ring-1 ring-black/[0.04] shadow-soft p-3.5 sm:p-5 flex flex-col justify-between transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-center justify-between gap-2">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-success/10 text-success flex items-center justify-center shrink-0">
                        <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                    </div>
                    <span class="text-[10px] font-semibold text-success">Tuntas</span>
                </div>
                <div class="mt-3">
                    <p class="font-heading text-2xl sm:text-[28px] font-extrabold tracking-tightest tabular-nums text-ink leading-none">
                        {{ number_format($laporan['laporan_selesai']) }}
                    </p>
                    <p class="mt-1.5 text-[11px] sm:text-xs font-medium text-ink-soft truncate">Selesai</p>
                </div>
            </div>
        </section>

        {{-- 3. Segmented Tab Switcher Mobile (Mencegah layar penuh & bertumpuk) --}}
        <div class="grid md:hidden grid-cols-3 gap-1 p-1 rounded-full bg-white/85 ring-1 ring-primary/[0.08] shadow-soft text-xs font-semibold">
            <button
                type="button"
                @click="mobileTab = 'surat'"
                :class="mobileTab === 'surat' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Surat &amp; Menu
            </button>
            <button
                type="button"
                @click="mobileTab = 'notif'"
                :class="mobileTab === 'notif' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Notifikasi ({{ $notifikasiTerbaru->count() }})
            </button>
            <button
                type="button"
                @click="mobileTab = 'info'"
                :class="mobileTab === 'info' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Pengumuman
            </button>
        </div>

        {{-- 4. Bento Asimetris (Desktop 7/5 Grid, Mobile Fokus per Tab) --}}
        <section class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
            {{-- Kiri: Pengajuan Surat Aktif + Pintasan 2-Side --}}
            <div x-show="isDesktop || mobileTab === 'surat'" class="md:col-span-7 space-y-4 sm:space-y-5">
                <div class="rounded-[20px] bg-white/95 ring-1 ring-black/[0.04] shadow-soft p-4 sm:p-6">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-primary/[0.06]">
                        <div>
                            <h3 class="font-heading text-sm sm:text-base font-bold text-ink">Pengajuan Surat Aktif</h3>
                            <p class="text-[11px] text-ink-soft">Status pengajuan surat terbaru Anda</p>
                        </div>
                        <a href="{{ route('masyarakat.pengajuan.index') }}" wire:navigate class="text-xs font-semibold text-primary hover:underline shrink-0">
                            Semua
                        </a>
                    </div>

                    @if ($suratAktif)
                        <a href="{{ route('masyarakat.pengajuan.show', $suratAktif) }}" wire:navigate class="mt-4 flex items-center justify-between gap-3 group">
                            <div class="min-w-0">
                                <p class="font-heading text-sm font-bold text-ink truncate group-hover:text-primary transition-colors">
                                    {{ $suratAktif->jenis?->nama }}
                                </p>
                                <p class="font-mono text-[11px] text-ink-soft mt-1">
                                    {{ $suratAktif->created_at?->format('d M Y') ?? '-' }}
                                </p>
                            </div>
                            <x-badge :status="$suratAktif->status" />
                        </a>
                    @else
                        <div class="mt-4">
                            <x-empty-state
                                icon="file-check"
                                title="Belum ada pengajuan surat"
                                description="Ajukan layanan surat digital Anda kapan saja tanpa antre."
                            />
                        </div>
                    @endif
                </div>

                {{-- Pintasan Cepat 2-Side --}}
                <div class="grid grid-cols-2 gap-3">
                    <a
                        href="{{ route('masyarakat.peta.index') }}"
                        wire:navigate
                        class="rounded-2xl bg-white/95 ring-1 ring-black/[0.04] shadow-soft p-3.5 sm:p-4 flex items-center gap-3 hover:-translate-y-0.5 active:scale-[0.98] transition"
                    >
                        <span class="w-9 h-9 rounded-xl bg-primary-light text-primary flex items-center justify-center shrink-0">
                            <i data-lucide="map-pin" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="font-heading text-xs sm:text-sm font-bold text-ink truncate">Peta Wilayah</p>
                            <p class="text-[11px] text-ink-soft truncate">Sebaran laporan</p>
                        </div>
                    </a>

                    <a
                        href="{{ route('masyarakat.profil.index') }}"
                        wire:navigate
                        class="rounded-2xl bg-white/95 ring-1 ring-black/[0.04] shadow-soft p-3.5 sm:p-4 flex items-center gap-3 hover:-translate-y-0.5 active:scale-[0.98] transition"
                    >
                        <span class="w-9 h-9 rounded-xl bg-secondary-light text-primary flex items-center justify-center shrink-0">
                            <i data-lucide="user-round" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="font-heading text-xs sm:text-sm font-bold text-ink truncate">Profil &amp; KK</p>
                            <p class="text-[11px] text-ink-soft truncate">Data kependudukan</p>
                        </div>
                    </a>
                </div>
            </div>

            {{-- Kanan: Notifikasi & Pengumuman --}}
            <div class="md:col-span-5 space-y-4 sm:space-y-5">
                <div x-show="isDesktop || mobileTab === 'notif'" class="rounded-[20px] bg-white/95 ring-1 ring-black/[0.04] shadow-soft p-4 sm:p-5">
                    <div class="flex items-center justify-between pb-3 border-b border-primary/[0.06]">
                        <h3 class="font-heading text-sm sm:text-base font-bold text-ink">Notifikasi Terbaru</h3>
                        <a href="{{ route('masyarakat.notifikasi.index') }}" wire:navigate class="text-xs font-semibold text-primary hover:underline">
                            Lihat Semua
                        </a>
                    </div>

                    @if ($notifikasiTerbaru->isNotEmpty())
                        <div class="divide-y divide-primary/[0.06] mt-1">
                            @foreach ($notifikasiTerbaru as $notifikasi)
                                <a href="{{ route('masyarakat.notifikasi.show', $notifikasi) }}" class="block py-3 first:pt-2 last:pb-1 group">
                                    <div class="flex items-center gap-2">
                                        @if ($notifikasi->read_at === null)
                                            <span class="w-2 h-2 rounded-full bg-primary shrink-0"></span>
                                        @endif
                                        <p class="text-xs sm:text-sm font-semibold text-ink group-hover:text-primary transition-colors truncate">{{ $notifikasi->judul }}</p>
                                    </div>
                                    <p class="text-[11px] text-ink-soft mt-0.5 leading-relaxed line-clamp-2">{{ $notifikasi->pesan }}</p>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="mt-3">
                            <x-empty-state
                                icon="bell"
                                title="Belum ada notifikasi"
                                description="Kabar status laporan dan surat akan muncul di sini."
                            />
                        </div>
                    @endif
                </div>

                <div x-show="isDesktop || mobileTab === 'info'" class="rounded-[20px] bg-white/95 ring-1 ring-black/[0.04] shadow-soft p-4 sm:p-5">
                    <div class="flex items-center justify-between pb-3 border-b border-primary/[0.06]">
                        <h3 class="font-heading text-sm sm:text-base font-bold text-ink">Pengumuman Desa / RT</h3>
                        <span class="text-[11px] font-medium text-ink-soft">Terbaru</span>
                    </div>

                    @if ($pengumumanList->isNotEmpty())
                        <div class="grid grid-cols-2 md:grid-cols-1 gap-2.5 mt-3">
                            @foreach ($pengumumanList as $pengumuman)
                                <article class="p-3 rounded-xl bg-primary-softer/80 ring-1 ring-primary/[0.06]">
                                    <p class="font-semibold text-xs sm:text-sm text-ink line-clamp-2">{{ $pengumuman->judul }}</p>
                                    @if ($pengumuman->ringkasan)
                                        <p class="text-[11px] text-ink-soft mt-1 leading-relaxed line-clamp-2">{{ \Illuminate\Support\Str::limit((string) $pengumuman->ringkasan, 100) }}</p>
                                    @endif
                                    <p class="font-mono text-[10px] text-primary/70 mt-1.5 tabular-nums">{{ ($pengumuman->published_at?->format('d M Y')) ?? '-' }}</p>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="mt-3">
                            <x-empty-state
                                icon="megaphone"
                                title="Belum Ada Pengumuman"
                                description="Pengumuman dari RT atau desa akan ditampilkan di sini."
                            />
                        </div>
                    @endif
                </div>
            </div>
        </section>
    </div>
@endsection
