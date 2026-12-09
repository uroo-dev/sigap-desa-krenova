@extends('layouts.app')

@section('title', $pengumuman->judul.' — Pengumuman Resmi SIGAP')

@section('content')
    @php
        use Illuminate\Support\Facades\Storage;

        $sanitizedRaw = app(\App\Services\HtmlSanitizerService::class)->sanitize((string) $pengumuman->isi);
        $hasHtmlBlocks = preg_match('/<(p|br|div|ul|ol|li|h[1-6]|blockquote)\b/i', $sanitizedRaw) === 1;
        $sanitizedBody = $hasHtmlBlocks ? $sanitizedRaw : nl2br($sanitizedRaw);
        $plainWords = str_word_count(strip_tags($sanitizedBody));
        $readMinutes = max(1, (int) ceil($plainWords / 180));
        $shareUrl = route('publik.pengumuman.detail', $pengumuman);
        $authorName = $pengumuman->publishedBy?->name ?? 'Kepala Desa';
        $audienceLabel = $pengumuman->tipe === 'semua' ? 'Seluruh Masyarakat' : ($pengumuman->rt?->nama ?? 'Wilayah RT');
    @endphp

    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        {{-- Breadcrumb & Aksi Cepat --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3" data-gsap="fade-up">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs text-[#283830]">
                <a href="{{ route('home') }}" class="hover:text-primary font-medium transition-colors">Beranda</a>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#4A5A52]"></i>
                <a href="{{ route('home') }}#pengumuman-desa-heading" class="hover:text-primary font-medium transition-colors">Pengumuman Desa</a>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#4A5A52]"></i>
                <span class="font-semibold text-ink truncate max-w-[260px] sm:max-w-md">{{ $pengumuman->judul }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white ring-1 ring-primary/[0.15] shadow-xs text-xs font-medium text-[#283830]">
                    <i data-lucide="clock" class="w-3.5 h-3.5 text-primary"></i>
                    <span>Estimasi baca {{ $readMinutes }} menit</span>
                </span>
                <button
                    type="button"
                    x-data="{ copied: false }"
                    @click="navigator.clipboard?.writeText(@js($shareUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white ring-1 ring-primary/[0.15] shadow-xs text-xs font-semibold text-primary hover:bg-primary-light/60 transition-colors cursor-pointer"
                >
                    <i data-lucide="share-2" class="w-3.5 h-3.5"></i>
                    <span x-text="copied ? 'Tautan Tersalin' : 'Salin Tautan'"></span>
                </button>
                <x-button :href="route('home').'#pengumuman-desa-heading'" variant="outline" size="sm" icon="arrow-left" class="bg-white">
                    Kembali
                </x-button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Kolom Utama: Isi Pengumuman Lengkap --}}
            <article class="lg:col-span-8 rounded-[24px] sigap-batik-card overflow-hidden" data-gsap="fade-up">
                <div class="h-1.5 w-full bg-gradient-to-r from-primary via-primary-mid to-secondary"></div>

                <div class="p-6 sm:p-8 lg:p-10 space-y-6">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary-softer text-primary ring-1 ring-primary/15 text-[11px] font-bold uppercase tracking-[0.06em]">
                                <i data-lucide="megaphone" class="w-3.5 h-3.5"></i>
                                <span>Pengumuman Resmi</span>
                            </span>
                            <x-badge tone="primary">{{ $audienceLabel }}</x-badge>
                            <span class="inline-flex items-center gap-1.5 text-xs text-ink-soft tabular-nums">
                                <i data-lucide="calendar" class="w-3.5 h-3.5 text-primary/70"></i>
                                <span>{{ $pengumuman->published_at?->translatedFormat('l, d F Y') ?? '-' }}</span>
                                @if ($pengumuman->published_at)
                                    <span class="text-ink-muted">&middot; {{ $pengumuman->published_at->format('H:i') }} WIB</span>
                                @endif
                            </span>
                        </div>

                        <h1 class="font-heading text-2xl sm:text-3xl lg:text-[34px] font-extrabold tracking-tightest text-ink leading-[1.2]">
                            {{ $pengumuman->judul }}
                        </h1>

                        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-ink-soft pt-1">
                            <span class="inline-flex items-center gap-1.5">
                                <i data-lucide="user-check" class="w-3.5 h-3.5 text-primary/80"></i>
                                <span>Diterbitkan oleh <strong class="font-semibold text-ink">{{ $authorName }}</strong></span>
                            </span>
                            @if ($pengumuman->expires_at)
                                <span class="inline-flex items-center gap-1.5 tabular-nums">
                                    <i data-lucide="calendar-clock" class="w-3.5 h-3.5 text-warning"></i>
                                    <span>Berlaku hingga <strong class="font-semibold text-ink">{{ $pengumuman->expires_at->translatedFormat('d F Y') }}</strong></span>
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="sigap-prose pt-6 border-t border-primary/[0.08] text-[15px] sm:text-base text-ink leading-[1.8]">
                        {!! $sanitizedBody !!}
                    </div>

                    <div class="pt-6 border-t border-primary/[0.08] flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-primary-softer/45 -mx-6 -mb-6 sm:-mx-8 sm:-mb-8 lg:-mx-10 lg:-mb-10 px-6 sm:px-8 lg:px-10 py-5">
                        <div class="flex items-center gap-2.5 text-xs text-ink-soft">
                            <span class="w-8 h-8 rounded-xl bg-primary-light/80 text-primary flex items-center justify-center shrink-0">
                                <i data-lucide="shield-check" class="w-4 h-4"></i>
                            </span>
                            <div>
                                <p class="font-semibold text-ink">Siaran Resmi Pemerintah Desa</p>
                                <p class="text-[11px] text-ink-muted">Pengumuman aktif yang dipublikasikan melalui Portal SIGAP untuk warga.</p>
                            </div>
                        </div>
                        <x-button :href="route('publik.informasi')" variant="primary" size="sm" icon="newspaper">
                            Semua Informasi Desa
                        </x-button>
                    </div>
                </div>
            </article>

            {{-- Sidebar Kanan --}}
            <aside class="lg:col-span-4 space-y-5" data-gsap="fade-up">
                <x-card title="Ringkasan Pengumuman" subtitle="Detail metadata pengumuman resmi">
                    <dl class="divide-y divide-primary/[0.06] text-xs">
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <dt class="text-ink-muted">Sasaran</dt>
                            <dd class="font-semibold text-ink text-right">{{ $audienceLabel }}</dd>
                        </div>
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <dt class="text-ink-muted">Tanggal Terbit</dt>
                            <dd class="font-semibold text-ink tabular-nums">{{ $pengumuman->published_at?->translatedFormat('d M Y') ?? '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <dt class="text-ink-muted">Berlaku Hingga</dt>
                            <dd class="font-semibold text-ink tabular-nums">{{ $pengumuman->expires_at?->translatedFormat('d M Y') ?? 'Selama periode aktif' }}</dd>
                        </div>
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <dt class="text-ink-muted">Penerbit</dt>
                            <dd class="font-semibold text-ink text-right">{{ $authorName }}</dd>
                        </div>
                    </dl>
                </x-card>

                @if ($pengumumanLainnya->isNotEmpty())
                    <x-card title="Pengumuman Lainnya" subtitle="Pemberitahuan aktif dari pemerintah desa">
                        <ul class="space-y-3.5">
                            @foreach ($pengumumanLainnya as $lain)
                                <li class="pb-3.5 border-b border-primary/[0.06] last:border-0 last:pb-0">
                                    <a href="{{ route('publik.pengumuman.detail', $lain) }}" class="group block">
                                        <span class="text-[10px] font-bold uppercase tracking-[0.06em] text-primary/80">
                                            {{ $lain->published_at?->translatedFormat('d M Y') ?? '-' }}
                                        </span>
                                        <h3 class="text-xs font-bold text-ink leading-snug line-clamp-2 group-hover:text-primary transition-colors mt-0.5">
                                            {{ $lain->judul }}
                                        </h3>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </x-card>
                @endif

                @if ($beritaTerkait->isNotEmpty())
                    <x-card title="Kabar & Agenda Desa" subtitle="Informasi dan berita terbaru lainnya">
                        <div class="space-y-3.5">
                            @foreach ($beritaTerkait as $terkait)
                                @php
                                    $terkaitImg = filled($terkait->foto) && Storage::disk('public')->exists($terkait->foto)
                                        ? Storage::disk('public')->url($terkait->foto)
                                        : null;
                                @endphp
                                <a href="{{ route('publik.informasi.detail', $terkait->slug) }}" class="group flex items-start gap-3 pb-3.5 border-b border-primary/[0.06] last:border-0 last:pb-0">
                                    @if ($terkaitImg)
                                        <img src="{{ $terkaitImg }}" alt="{{ $terkait->judul }}" class="w-16 h-14 rounded-xl object-cover shrink-0 ring-1 ring-primary/[0.08]">
                                    @else
                                        <div class="w-16 h-14 rounded-xl bg-primary-softer text-primary/60 flex items-center justify-center shrink-0 ring-1 ring-primary/[0.08]">
                                            <i data-lucide="file-text" class="w-5 h-5"></i>
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <span class="text-[10px] font-bold uppercase tracking-[0.06em] text-primary/75">{{ ucfirst($terkait->tipe) }}</span>
                                        <h3 class="text-xs font-bold text-ink leading-snug line-clamp-2 group-hover:text-primary transition-colors mt-0.5">
                                            {{ $terkait->judul }}
                                        </h3>
                                        <p class="text-[11px] text-ink-muted mt-1 tabular-nums">
                                            {{ $terkait->published_at?->translatedFormat('d M Y') }}
                                        </p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </x-card>
                @endif

                <div class="rounded-[20px] p-5 bg-gradient-to-br from-primary to-primary-dark text-white shadow-green">
                    <div class="flex items-center gap-3 mb-2.5">
                        <img src="{{ asset('images/logo/sigap.png') }}" alt="SIGAP" class="w-8 h-8 rounded-lg bg-white/15 p-1 object-contain">
                        <div>
                            <p class="text-xs font-bold">Butuh Penjelasan Cepat?</p>
                            <p class="text-[11px] text-white/75">Tanyakan langsung ke SIGAP</p>
                        </div>
                    </div>
                    <p class="text-xs text-white/85 leading-relaxed mb-3.5">
                        Tanyakan informasi jadwal pengumuman, layanan surat, atau pengaduan warga secara langsung.
                    </p>
                    <a href="{{ route('sigap.chat') }}" class="inline-flex items-center justify-center gap-1.5 w-full px-3.5 py-2 rounded-xl bg-white text-primary text-xs font-bold hover:bg-primary-light transition-colors">
                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                        <span>Buka Halaman SIGAP</span>
                    </a>
                </div>
            </aside>
        </div>
    </div>
@endsection
