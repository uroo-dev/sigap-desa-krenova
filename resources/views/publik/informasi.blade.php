@extends('layouts.app')

@section('title', 'Blog & Informasi Desa — SIGAP')

@section('content')
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4" data-gsap="fade-up">
            <div>
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs uppercase tracking-[0.08em] text-[10.5px] font-bold">BLOG &amp; KABAR DESA</span>
                <h1 class="font-heading text-2xl sm:text-[32px] font-extrabold tracking-tightest text-ink mt-2">Berita, Artikel &amp; Pengumuman Desa</h1>
                <p class="text-sm text-[#283830] mt-1">Kumpulan tulisan resmi pemerintah desa, kabar pembangunan, pengumuman warga, dan agenda kegiatan.</p>
            </div>

            <div class="inline-flex p-1 rounded-full bg-white ring-1 ring-primary/[0.15] shadow-[0_8px_20px_-8px_rgba(15,61,38,0.12)] gap-1 self-start">
                @foreach (['' => 'Semua Artikel', 'berita' => 'Berita', 'pengumuman' => 'Pengumuman', 'agenda' => 'Agenda'] as $filterKey => $filterLabel)
                    <a
                        href="{{ $filterKey === '' ? route('publik.informasi') : route('publik.informasi', ['tipe' => $filterKey]) }}"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition {{ request('tipe', '') === $filterKey ? 'bg-primary text-white shadow-green' : 'text-[#283830] hover:text-primary' }}"
                    >
                        {{ $filterLabel }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 space-y-6" data-gsap="fade-up">
                @if ($berita->isEmpty())
                    <x-card>
                        <x-empty-state icon="newspaper" title="Belum ada artikel blog terbit" description="Artikel berita resmi desa yang dipublikasikan akan tampil di daftar ini." />
                    </x-card>
                @else
                    @php
                        $featured = $berita->first();
                        $restPosts = $berita->skip(1);
                    @endphp

                    {{-- Artikel Utama (Featured Blog Post) --}}
                    @if ($featured)
                        <article class="rounded-[24px] overflow-hidden sigap-batik-card transition hover:-translate-y-0.5 hover:shadow-lift">
                            @if ($featured->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($featured->foto))
                                <a href="{{ route('publik.informasi.detail', $featured->slug) }}" class="block max-h-72 overflow-hidden bg-primary-softer">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($featured->foto) }}" alt="{{ $featured->judul }}" class="w-full h-72 object-cover hover:scale-[1.02] transition-transform duration-300">
                                </a>
                            @endif
                            <div class="p-6 sm:p-7 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <x-badge tone="primary">{{ ucfirst($featured->tipe) }}</x-badge>
                                        <span class="text-xs font-semibold text-primary">Pilihan Utama</span>
                                    </div>
                                    <span class="text-xs text-ink-muted tabular-nums">
                                        {{ $featured->published_at?->translatedFormat('d M Y') }}
                                        @if ($featured->user) · {{ $featured->user->name }} @endif
                                    </span>
                                </div>
                                <h2 class="font-heading text-xl sm:text-2xl font-extrabold tracking-tightest text-ink leading-snug">
                                    <a href="{{ route('publik.informasi.detail', $featured->slug) }}" class="hover:text-primary transition-colors">
                                        {{ $featured->judul }}
                                    </a>
                                </h2>
                                <p class="text-sm text-ink-soft leading-relaxed">
                                    {{ $featured->ringkasan ?: \Illuminate\Support\Str::limit(strip_tags($featured->isi), 210) }}
                                </p>
                                <div class="pt-2">
                                    <a href="{{ route('publik.informasi.detail', $featured->slug) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-primary hover:text-primary-dark">
                                        <span>Baca artikel lengkap</span>
                                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endif

                    {{-- Grid Artikel Blog Lainnya --}}
                    @if ($restPosts->isNotEmpty())
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            @foreach ($restPosts as $item)
                                <article class="flex flex-col rounded-[20px] overflow-hidden sigap-batik-card transition hover:-translate-y-0.5 hover:shadow-lift">
                                    @if ($item->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($item->foto))
                                        <a href="{{ route('publik.informasi.detail', $item->slug) }}" class="block h-44 overflow-hidden bg-primary-softer">
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->foto) }}" alt="{{ $item->judul }}" class="w-full h-44 object-cover">
                                        </a>
                                    @endif
                                    <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                                        <div class="space-y-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <x-badge tone="primary">{{ ucfirst($item->tipe) }}</x-badge>
                                                <span class="text-[11px] text-ink-muted tabular-nums">{{ $item->published_at?->translatedFormat('d M Y') }}</span>
                                            </div>
                                            <h3 class="font-heading text-base font-bold tracking-tightest text-ink leading-snug">
                                                <a href="{{ route('publik.informasi.detail', $item->slug) }}" class="hover:text-primary transition-colors">
                                                    {{ $item->judul }}
                                                </a>
                                            </h3>
                                            <p class="text-xs text-ink-soft leading-relaxed">
                                                {{ $item->ringkasan ?: \Illuminate\Support\Str::limit(strip_tags($item->isi), 130) }}
                                            </p>
                                        </div>
                                        <div class="pt-3 border-t border-primary/[0.06] flex items-center justify-between text-xs">
                                            <span class="text-ink-muted">{{ $item->user?->name ?? 'Redaksi Desa' }}</span>
                                            <a href="{{ route('publik.informasi.detail', $item->slug) }}" class="font-semibold text-primary hover:underline inline-flex items-center gap-1">
                                                Baca <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif

                    <div class="pt-2">{{ $berita->links() }}</div>
                @endif
            </div>

            <div class="lg:col-span-4 space-y-5" data-gsap="fade-up">
                <x-card title="Pengumuman Resmi" subtitle="Informasi penting &amp; mendesak warga">
                    @if ($pengumuman->isEmpty())
                        <p class="text-xs text-ink-soft">Belum ada pengumuman aktif.</p>
                    @else
                        <ul class="space-y-3">
                            @foreach ($pengumuman as $p)
                                <li class="pb-3 border-b border-primary/[0.06] last:border-0 last:pb-0">
                                    <a href="{{ route('publik.informasi.detail', $p->slug) }}" class="block text-sm font-semibold text-ink hover:text-primary transition-colors">
                                        {{ $p->judul }}
                                    </a>
                                    <span class="text-xs text-ink-muted tabular-nums">{{ $p->published_at?->translatedFormat('d M Y') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>

                <x-card title="Agenda Kegiatan Desa" subtitle="Jadwal kegiatan &amp; musyawarah mendatang">
                    @if ($agenda->isEmpty())
                        <p class="text-xs text-ink-soft">Belum ada agenda terjadwal.</p>
                    @else
                        <ul class="space-y-3">
                            @foreach ($agenda as $a)
                                <li class="pb-3 border-b border-primary/[0.06] last:border-0 last:pb-0">
                                    <a href="{{ route('publik.informasi.detail', $a->slug) }}" class="block text-sm font-semibold text-ink hover:text-primary transition-colors">
                                        {{ $a->judul }}
                                    </a>
                                    <span class="text-xs text-ink-muted tabular-nums">{{ $a->published_at?->translatedFormat('d M Y') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
@endsection
