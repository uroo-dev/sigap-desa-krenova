@extends('layouts.app')

@section('title', 'SIGAP — Desa Terhubung, Masyarakat Terlayani')

@section('content')
    @php
        use Illuminate\Support\Facades\Storage;

        $namaDesa = $desa?->nama ?? pengaturan('nama_desa', 'Desa Digital Terpadu');
        $fallbackBeritaImages = [
            asset('images/landing/berita-1.jpg'),
            asset('images/landing/berita-2.jpg'),
        ];

        $container = 'max-w-[1440px] mx-auto w-full px-4 sm:px-6 lg:px-8';
        $glassBtn = 'group relative bg-white/[0.04] hover:bg-white/[0.12] backdrop-blur-2xl backdrop-saturate-[1.8] border border-white/15 text-white font-semibold h-12 px-7 rounded-full inline-flex items-center gap-2 transition-all duration-300 shadow-[0_8px_32px_rgba(0,0,0,0.15),inset_0_1px_0_rgba(255,255,255,0.2)] text-sm overflow-hidden';
    @endphp

{{-- SECTION 1 — HERO & STATISTIK --}}
<section class="relative w-full min-h-[82dvh] flex flex-col justify-center pt-20 pb-36 lg:pb-40">
    <div class="absolute inset-0 z-0 overflow-hidden" data-reveal="fade">
        <div
            class="sigap-parallax absolute inset-0 bg-cover bg-center"
            style="background-image: url('{{ asset('images/landing/hero-desa.jpg') }}'); transform: scale(1.06);"
            data-parallax
            data-parallax-speed="0.12"
            data-parallax-scale="1.06">
            <div class="absolute inset-0 bg-gradient-to-br from-primary-dark/80 via-black/45 to-primary-dark/70"></div>
        </div>
    </div>

    <div class="relative z-10 {{ $container }} flex flex-col gap-12 lg:gap-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
            <div class="lg:col-span-7">
                <div data-reveal="up" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/15 text-xs font-semibold text-white/90 mb-5">
                    <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                    <span>Portal Resmi {{ $namaDesa }}</span>
                </div>

                <h1 data-reveal="up"
                    class="font-heading text-4xl sm:text-5xl lg:text-[64px] font-extrabold tracking-tightest text-white leading-[1.06] text-balance mb-8">
                    Desa Terhubung.<br>
                    Masyarakat Terlayani.
                </h1>

                <div class="flex flex-wrap items-center gap-3" data-reveal-stagger data-reveal-stagger-step="90">
                    <a href="{{ route('publik.peta') }}" data-reveal="up" class="{{ $glassBtn }}">
                        <span class="absolute inset-0 bg-gradient-to-b from-white/[0.12] via-transparent to-transparent opacity-60 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></span>
                        <span class="relative">Jelajahi Peta Desa</span>
                        <i data-lucide="arrow-right" class="relative w-4 h-4 transition-transform group-hover:translate-x-1"></i>
                    </a>
                    <a href="{{ route('publik.laporan') }}" data-reveal="up" class="{{ $glassBtn }}">
                        <span class="absolute inset-0 bg-gradient-to-b from-white/[0.12] via-transparent to-transparent opacity-60 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></span>
                        <i data-lucide="clipboard-list" class="relative w-4 h-4 text-secondary"></i>
                        <span class="relative">Pantau Laporan</span>
                    </a>
                </div>
            </div>

            <div class="lg:col-span-5 flex lg:justify-end lg:relative lg:top-4" data-reveal="right" data-reveal-delay="140">
                <div class="relative w-full max-w-md bg-white/[0.08] backdrop-blur-xl backdrop-saturate-150 border border-white/15 rounded-2xl p-6 shadow-[0_16px_40px_rgba(0,0,0,0.28),inset_0_1px_0_rgba(255,255,255,0.18)]">
                    <div class="absolute left-0 top-5 bottom-5 w-1 bg-secondary rounded-full"></div>
                    <div class="pl-4">
                        <div class="flex items-center gap-2 mb-3">
                            <div class="w-6 h-6 rounded-full bg-secondary/30 flex items-center justify-center">
                                <i data-lucide="info" class="w-3.5 h-3.5 text-secondary"></i>
                            </div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-white/75">Tentang SIGAP</span>
                        </div>
                        <p class="text-white/90 text-sm leading-relaxed">
                            Platform digital terpadu untuk menyampaikan aspirasi berbasis peta wilayah (GIS), memantau transparansi desa, dan mengakses layanan surat resmi secara cepat.
                        </p>
                        <div class="mt-4 pt-3.5 border-t border-white/15 flex flex-wrap gap-2">
                            <a href="#data-penting-heading" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white/10 hover:bg-white/20 text-[11px] font-semibold text-white transition">
                                <i data-lucide="bar-chart-3" class="w-3 h-3 text-secondary"></i>
                                <span>Data Desa</span>
                            </a>
                            <a href="#jajaran-desa-heading" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white/10 hover:bg-white/20 text-[11px] font-semibold text-white transition">
                                <i data-lucide="users" class="w-3 h-3 text-secondary"></i>
                                <span>Jajaran Desa</span>
                            </a>
                            <a href="{{ route('sigap.chat') }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white/10 hover:bg-white/20 text-[11px] font-semibold text-white transition">
                                <i data-lucide="sparkles" class="w-3 h-3 text-secondary"></i>
                                <span>Tanya SIGAP</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Statistik menumpang di batas bawah hero --}}
    <div class="absolute bottom-0 left-1/2 -translate-x-1/2 translate-y-1/2 w-[94%] max-w-6xl z-20">
        <div class="bg-white rounded-[24px] sigap-shadow-green-card ring-1 ring-primary/[0.15] p-4 md:p-6">
            <div class="grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 lg:divide-x divide-primary/[0.08]"
                 data-reveal-stagger data-reveal-stagger-step="80">
                <div class="flex items-center gap-3.5 px-2 py-2.5 sm:px-4 lg:px-5 sm:py-1" data-reveal="scale">
                    <div class="w-11 h-11 rounded-[14px] bg-primary-light/80 text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="users-round" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="font-heading text-xl sm:text-2xl font-extrabold tracking-tightest text-ink tabular-nums leading-none">
                            <span data-count>{{ number_format($totalWarga, 0, ',', '.') }}</span>
                            <span class="ml-1 text-xs font-semibold text-ink-muted">jiwa</span>
                        </p>
                        <p class="text-xs text-ink-soft font-medium mt-1.5">Warga Terdaftar</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 px-2 py-2.5 sm:px-4 lg:px-5 sm:py-1" data-reveal="scale">
                    <div class="w-11 h-11 rounded-[14px] bg-secondary-light text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="home" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="font-heading text-xl sm:text-2xl font-extrabold tracking-tightest text-ink tabular-nums leading-none">
                            <span data-count>{{ number_format($totalKk ?? 0, 0, ',', '.') }}</span>
                            <span class="ml-1 text-xs font-semibold text-ink-muted">KK</span>
                        </p>
                        <p class="text-xs text-ink-soft font-medium mt-1.5">Kepala Keluarga</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 px-2 py-2.5 sm:px-4 lg:px-5 sm:py-1" data-reveal="scale">
                    <div class="w-11 h-11 rounded-[14px] bg-primary-light/80 text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="map-pinned" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="font-heading text-xl sm:text-2xl font-extrabold tracking-tightest text-ink tabular-nums leading-none">
                            <span data-count>{{ number_format($totalRt, 0, ',', '.') }}</span>
                            <span class="ml-1 text-xs font-semibold text-ink-muted">RT</span>
                        </p>
                        <p class="text-xs text-ink-soft font-medium mt-1.5 truncate">
                            {{ number_format($totalDusun ?? 0, 0, ',', '.') }} Dusun · {{ number_format($totalRw ?? 0, 0, ',', '.') }} RW
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 px-2 py-2.5 sm:px-4 lg:px-5 sm:py-1" data-reveal="scale">
                    <div class="w-11 h-11 rounded-[14px] bg-secondary-light text-primary flex items-center justify-center shrink-0">
                        <i data-lucide="ruler" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="font-heading text-xl sm:text-2xl font-extrabold tracking-tightest text-ink tabular-nums leading-none">
                            <span data-count>{{ $luasWilayah !== null ? number_format($luasWilayah, 2, ',', '.') : '—' }}</span>
                            <span class="ml-1 text-xs font-semibold text-ink-muted">km²</span>
                        </p>
                        <p class="text-xs text-ink-soft font-medium mt-1.5">Luas Wilayah</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- SECTION 2 — KENALI WILAYAH (PETA) --}}
<section
    class="relative w-full pt-32 sm:pt-36 lg:pt-40 pb-16 sm:pb-20 lg:pb-24"
    aria-labelledby="gis-showcase-heading"
    data-gis-showcase>
    <div class="{{ $container }}">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-14 items-center">
            <div class="lg:col-span-5 min-w-0">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs uppercase tracking-[0.08em] text-[10.5px] font-bold mb-3">
                    PEMETAAN SPASIAL DESA
                </span>
                <h2 id="gis-showcase-heading"
                    class="font-heading text-3xl sm:text-4xl lg:text-[44px] font-extrabold tracking-tightest text-ink leading-[1.1] mb-6"
                    data-reveal="up">
                    Kenali Wilayah Desa<br class="hidden sm:block">
                    <span class="text-primary">Lebih Dekat</span>
                </h2>

                <p class="text-base text-[#283830] leading-relaxed max-w-md mb-4 font-medium" data-reveal="up">
                    Jelajahi informasi geografis {{ $namaDesa }} secara interaktif:
                </p>

                <ul class="space-y-3 mb-8 text-sm sm:text-base text-[#24342C]" data-reveal="up">
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex w-5 h-5 shrink-0 items-center justify-center rounded-full bg-white text-primary ring-1 ring-primary/18 shadow-xs">
                            <i data-lucide="check" class="w-3 h-3"></i>
                        </span>
                        Batas wilayah ({{ number_format($totalDusun ?? 0) }} dusun, {{ number_format($totalRw ?? 0) }} RW, {{ number_format($totalRt) }} RT)
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex w-5 h-5 shrink-0 items-center justify-center rounded-full bg-white text-primary ring-1 ring-primary/18 shadow-xs">
                            <i data-lucide="check" class="w-3 h-3"></i>
                        </span>
                        Fasilitas umum ({{ $totalFasilitas }} titik terpetakan)
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex w-5 h-5 shrink-0 items-center justify-center rounded-full bg-white text-primary ring-1 ring-primary/18 shadow-xs">
                            <i data-lucide="check" class="w-3 h-3"></i>
                        </span>
                        Lokasi kantor desa, potensi wilayah, dan laporan warga
                    </li>
                </ul>

                <div data-reveal="up">
                    <x-button :href="route('publik.peta')" variant="primary" size="md" iconEnd="arrow-right">
                        Jelajahi Peta Wilayah
                    </x-button>
                </div>
            </div>

            <div class="lg:col-span-7 min-w-0" data-reveal="fade">
                <div class="relative w-full min-w-0 p-2 rounded-[24px] sigap-batik-card isolate">
                    <div class="relative w-full overflow-hidden rounded-[18px] bg-primary-softer">
                        <div
                            id="gis-showcase-map"
                            class="relative z-0 w-full h-[320px] sm:h-[380px] lg:h-[420px] bg-primary-softer overflow-hidden"
                            role="application"
                            aria-label="Preview peta interaktif wilayah {{ $namaDesa }}"
                            data-gis-map></div>

                        <div id="gis-showcase-fallback"
                            class="absolute inset-0 z-[4] flex flex-col items-center justify-center gap-2 text-center px-6 bg-[linear-gradient(to_bottom,#F0F6F1,#E7F1E9)]"
                            aria-hidden="true">
                            <i data-lucide="map" class="w-8 h-8 text-primary/70"></i>
                            <span class="text-[13px] font-semibold text-[#283830]">Pratinjau peta wilayah</span>
                            <span class="text-[11px] text-[#4A5A52] max-w-[16rem] leading-relaxed">Peta interaktif dimuat dari data GIS yang tersedia.</span>
                        </div>

                        <div class="pointer-events-none absolute right-3 top-3 z-[5] hidden sm:block rounded-xl bg-white/95 backdrop-blur-md ring-1 ring-primary/15 px-3 py-2 shadow-soft">
                            <ul class="space-y-1 text-[11px] font-medium text-[#283830]">
                                <li class="flex items-center gap-2">
                                    <span class="inline-block w-3 h-2 rounded-sm" style="background-color:#A7C957;border:1px solid #1B5E3B;"></span> Wilayah RT
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="inline-block w-2.5 h-2.5 rounded-full" style="background-color:#1B5E3B;"></span> Kantor Desa
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="inline-block w-2.5 h-2.5 rounded-full" style="background-color:#2563EB;"></span> Fasilitas Umum
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="inline-block w-2.5 h-2.5 rounded-full" style="background-color:#E08A1E;"></span> Titik Laporan
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- SECTION 2B — BENTO DATA PENTING WILAYAH & KINERJA DESA --}}
<section class="py-16 sm:py-20" aria-labelledby="data-penting-heading">
    <div class="{{ $container }} space-y-8" data-gsap="fade-up">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="max-w-2xl">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs uppercase tracking-[0.08em] text-[10.5px] font-bold">DATA POKOK {{ strtoupper($namaDesa) }}</span>
                <h2 id="data-penting-heading" class="font-heading text-3xl sm:text-4xl font-extrabold tracking-tightest text-ink mt-2.5 leading-tight text-balance">
                    Statistik Wilayah &amp; Kinerja <span class="text-primary">Layanan Desa</span>
                </h2>
                <p class="text-sm sm:text-base text-[#283830] mt-2 leading-relaxed">
                    Rekapitulasi wilayah administratif (Dusun, RW, RT), kependudukan, aset fasilitas desa, potensi lokal, dan capaian pelayanan warga.
                </p>
            </div>
            <x-button :href="route('publik.peta')" variant="outline" size="md" iconEnd="arrow-right" class="bg-white">
                Lihat Detail Spasial
            </x-button>
        </div>

        {{-- Bento Layout Asimetris --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            {{-- Blok Utama Kiri: Struktur Kewilayahan --}}
            <div class="lg:col-span-5 rounded-[24px] bg-primary-dark bg-gradient-to-br from-primary-dark via-primary to-primary-mid text-white p-6 sm:p-8 flex flex-col justify-between sigap-dark-grid-pattern sigap-shadow-green-card relative overflow-hidden">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 ring-1 ring-white/20 text-[11px] font-semibold text-white">
                        <i data-lucide="map-pinned" class="w-3.5 h-3.5 text-secondary"></i>
                        <span>Struktur Kewilayahan</span>
                    </span>
                    <h3 class="font-heading text-2xl sm:text-[26px] font-extrabold tracking-tightest text-white pt-1">
                        Pembagian Wilayah {{ $namaDesa }}
                    </h3>
                    <p class="text-xs sm:text-sm text-white/90 leading-relaxed max-w-md">
                        Cakupan pembagian wilayah administratif dari tingkat dusun hingga rukun tetangga beserta luas wilayah terukur.
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-3 my-6">
                    <div class="rounded-2xl bg-white/15 backdrop-blur-md ring-1 ring-white/20 p-3.5">
                        <p class="font-heading text-2xl sm:text-3xl font-extrabold text-white tabular-nums">{{ number_format($totalDusun ?? 0, 0, ',', '.') }}</p>
                        <p class="text-xs font-semibold text-white/90 mt-1">Jumlah Dusun</p>
                    </div>
                    <div class="rounded-2xl bg-white/15 backdrop-blur-md ring-1 ring-white/20 p-3.5">
                        <p class="font-heading text-2xl sm:text-3xl font-extrabold text-white tabular-nums">{{ number_format($totalRw ?? 0, 0, ',', '.') }}</p>
                        <p class="text-xs font-semibold text-white/90 mt-1">Jumlah RW</p>
                    </div>
                    <div class="rounded-2xl bg-white/15 backdrop-blur-md ring-1 ring-white/20 p-3.5">
                        <p class="font-heading text-2xl sm:text-3xl font-extrabold text-white tabular-nums">{{ number_format($totalRt, 0, ',', '.') }}</p>
                        <p class="text-xs font-semibold text-white/90 mt-1">Jumlah RT</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-white/20 flex items-center justify-between gap-3 text-xs">
                    <div>
                        <span class="text-white/90">Luas Wilayah Terukur:</span>
                        <strong class="ml-1 font-bold text-white tabular-nums">{{ $luasWilayah !== null ? number_format($luasWilayah, 2, ',', '.') : '—' }} km²</strong>
                    </div>
                    <a href="{{ route('publik.peta') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/15 hover:bg-white/25 ring-1 ring-white/20 font-semibold text-white transition">
                        <span>Peta Batas</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
            </div>

            {{-- Blok Kanan: 2x2 Kartu Metrik Kependudukan, Fasilitas, Potensi & Layanan --}}
            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                <div class="rounded-[22px] sigap-batik-card p-5 sm:p-6 flex flex-col justify-between hover:-translate-y-0.5 hover:shadow-lift hover:ring-primary/30 transition-all">
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-primary-light text-primary flex items-center justify-center shrink-0">
                            <i data-lucide="users-round" class="w-5 h-5"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-[#EAF3ED] ring-1 ring-primary/12 text-[11px] font-semibold text-primary tabular-nums">
                            {{ number_format($totalKk ?? 0, 0, ',', '.') }} KK
                        </span>
                    </div>
                    <div class="mt-4">
                        <p class="font-heading text-3xl font-extrabold text-ink tabular-nums">{{ number_format($totalWarga, 0, ',', '.') }}</p>
                        <p class="text-sm font-bold text-ink mt-1">Kependudukan &amp; Kepala Keluarga</p>
                        <p class="text-xs text-[#35443C] mt-1">Total jiwa &amp; KK terdaftar dalam basis data desa.</p>
                    </div>
                </div>

                <div class="rounded-[22px] sigap-batik-card p-5 sm:p-6 flex flex-col justify-between hover:-translate-y-0.5 hover:shadow-lift hover:ring-primary/30 transition-all">
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-secondary-light text-primary flex items-center justify-center shrink-0">
                            <i data-lucide="building-2" class="w-5 h-5"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-[#EAF3ED] ring-1 ring-primary/12 text-[11px] font-semibold text-primary">
                            Spasial GIS
                        </span>
                    </div>
                    <div class="mt-4">
                        <p class="font-heading text-3xl font-extrabold text-ink tabular-nums">{{ number_format($totalFasilitas, 0, ',', '.') }}</p>
                        <p class="text-sm font-bold text-ink mt-1">Fasilitas Umum</p>
                        <p class="text-xs text-[#35443C] mt-1">Sarana pendidikan, kesehatan, ibadah, &amp; balai warga.</p>
                    </div>
                </div>

                <div class="rounded-[22px] sigap-batik-card p-5 sm:p-6 flex flex-col justify-between hover:-translate-y-0.5 hover:shadow-lift hover:ring-primary/30 transition-all">
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-primary-light text-primary flex items-center justify-center shrink-0">
                            <i data-lucide="sprout" class="w-5 h-5"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-[#EAF3ED] ring-1 ring-primary/12 text-[11px] font-semibold text-primary">
                            Ekonomi Lokal
                        </span>
                    </div>
                    <div class="mt-4">
                        <p class="font-heading text-3xl font-extrabold text-ink tabular-nums">{{ number_format($totalPotensi ?? 0, 0, ',', '.') }}</p>
                        <p class="text-sm font-bold text-ink mt-1">Potensi Desa</p>
                        <p class="text-xs text-[#35443C] mt-1">Unit usaha UMKM, wisata, pertanian, &amp; kerajinan aktif.</p>
                    </div>
                </div>

                <div class="rounded-[22px] sigap-batik-card p-5 sm:p-6 flex flex-col justify-between hover:-translate-y-0.5 hover:shadow-lift hover:ring-primary/30 transition-all">
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-11 h-11 rounded-2xl bg-success/15 text-success flex items-center justify-center shrink-0">
                            <i data-lucide="file-check-2" class="w-5 h-5"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-success/12 ring-1 ring-success/20 text-[11px] font-semibold text-success tabular-nums">
                            {{ number_format($laporanSelesai, 0, ',', '.') }} selesai
                        </span>
                    </div>
                    <div class="mt-4">
                        <p class="font-heading text-3xl font-extrabold text-ink tabular-nums">{{ number_format($totalSuratTerbit ?? 0, 0, ',', '.') }}</p>
                        <p class="text-sm font-bold text-ink mt-1">Surat Diterbitkan</p>
                        <p class="text-xs text-[#35443C] mt-1">Administrasi digital &amp; tindak lanjut laporan warga.</p>
                    </div>
                </div>
            </div>
        </div>

        @if (isset($ringkasanDusun) && $ringkasanDusun->isNotEmpty())
            @php
                $maxWargaDusun = max(1, (int) $ringkasanDusun->max('warga_count'));
            @endphp
            <div class="rounded-[22px] sigap-batik-card p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.06em] text-primary">Sebaran Wilayah per Dusun</p>
                        <p class="text-xs text-[#35443C] mt-0.5">Perbandingan jumlah RW, RT, dan penduduk antar dusun di {{ $namaDesa }}.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-[#EAF3ED] ring-1 ring-primary/12 text-xs font-semibold text-primary">{{ $ringkasanDusun->count() }} Dusun</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                    @foreach ($ringkasanDusun as $dusun)
                        @php
                            $pct = $dusun['warga_count'] > 0 ? max(8, (int) round(($dusun['warga_count'] / $maxWargaDusun) * 100)) : 4;
                        @endphp
                        <div class="rounded-2xl bg-[#EEF5F0] ring-1 ring-primary/[0.13] p-4 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <p class="font-heading text-sm font-bold text-ink truncate">{{ $dusun['nama'] }}</p>
                                <span class="px-2 py-0.5 rounded-full bg-white text-[11px] font-bold text-primary ring-1 ring-primary/14 shrink-0 tabular-nums">
                                    {{ number_format($dusun['warga_count'], 0, ',', '.') }} jiwa
                                </span>
                            </div>
                            <p class="text-[11px] font-medium text-[#35443C] tabular-nums">
                                {{ $dusun['rw_count'] }} RW · {{ $dusun['rt_count'] }} RT
                            </p>
                            <div class="h-1.5 w-full rounded-full bg-primary/15 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-primary to-secondary" style="width: {{ $pct }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>

{{-- SECTION 3 — LAPORAN PUBLIK --}}
<section class="py-16 sm:py-20 {{ $container }}" aria-labelledby="laporan-publik-heading">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-5 mb-10">
        <div data-reveal="left" class="max-w-xl">
            <span class="inline-flex items-center px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs uppercase tracking-[0.08em] text-[10.5px] font-bold mb-2.5">
                TRANSPARANSI ASPIRASI
            </span>
            <h2 id="laporan-publik-heading" class="font-heading text-4xl lg:text-[44px] font-extrabold tracking-tightest text-ink leading-[1.1] text-balance mb-3">
                Laporan <span class="text-primary">Publik</span>
            </h2>
            <p class="text-base text-[#283830] leading-relaxed max-w-lg text-pretty">
                Pantau progres penanganan aspirasi warga secara terbuka. Identitas pelapor disamarkan demi privasi.
            </p>
        </div>

        <div class="shrink-0" data-reveal="right">
            <x-button :href="route('publik.laporan')" variant="primary" size="md" iconEnd="arrow-right">
                Lihat Semua Laporan
            </x-button>
        </div>
    </div>

    @if ($laporanTerbaru->isEmpty())
    <x-card>
        <x-empty-state
            icon="clipboard-list"
            title="Belum ada laporan terverifikasi"
            description="Laporan masyarakat yang telah diverifikasi RT akan ditampilkan di sini untuk transparansi publik." />
    </x-card>
    @else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 lg:gap-6" data-reveal-stagger data-reveal-stagger-step="100">
        @foreach ($laporanTerbaru as $item)
        <a
            href="{{ route('publik.laporan.detail', $item) }}"
            class="group h-full flex flex-col sigap-batik-card rounded-2xl overflow-hidden transition-all duration-300 hover:shadow-[0_20px_42px_-12px_rgba(27,94,59,0.22)] hover:-translate-y-1 hover:ring-2 hover:ring-primary/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
            aria-label="{{ $item->nomor_laporan }} — {{ $item->judul }}"
            data-reveal="scale">

            @php
                $fotoLaporan = ($item->foto && Storage::disk('public')->exists($item->foto))
                    ? Storage::disk('public')->url($item->foto)
                    : asset('images/laporan/laporan-'.(($loop->index % 4) + 1).'.jpg');
            @endphp
            <div class="relative w-full aspect-[16/9] overflow-hidden shrink-0 bg-primary-softer">
                <img src="{{ $fotoLaporan }}" alt="{{ $item->judul }}" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
            </div>

            <div class="flex flex-col flex-1 p-5">
                <div class="flex items-center justify-between gap-3 mb-3">
                    <span class="text-xs font-mono text-[#4A5A52] font-semibold tabular-nums uppercase tracking-wider">{{ $item->nomor_laporan }}</span>
                    <x-badge :status="$item->status" />
                </div>

                <h3 class="font-heading text-base font-bold tracking-tightest text-ink mb-2 leading-snug group-hover:text-primary transition-colors line-clamp-2 break-words">
                    {{ $item->judul }}
                </h3>
                <p class="text-sm text-[#35443C] line-clamp-2 leading-relaxed mb-5">
                    {{ $item->deskripsi }}
                </p>

                <div class="mt-auto pt-4 border-t border-primary/[0.1] flex items-center justify-between gap-3 w-full">
                    <div class="flex items-center gap-2 text-xs font-medium text-[#35443C] min-w-0 flex-1">
                        <i data-lucide="map-pin" class="w-4 h-4 text-primary shrink-0"></i>
                        <span class="truncate" title="{{ $item->alamat_lokasi ?: ($item->rt?->nama ?? '-') }}{{ $item->kategori ? ' · '.$item->kategori->nama : '' }}">
                            {{ $item->alamat_lokasi ?: ($item->rt?->nama ?? '-') }}{{ $item->kategori ? ' · '.$item->kategori->nama : '' }}
                        </span>
                    </div>
                    <div class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary-light text-primary group-hover:bg-primary group-hover:text-white transition-colors shrink-0" aria-hidden="true">
                        <i data-lucide="arrow-right" class="w-4 h-4 transition-transform group-hover:translate-x-0.5"></i>
                    </div>
                </div>
            </div>
        </a>
        @endforeach
    </div>
    @endif
</section>

{{-- SECTION 4 — KABAR & AGENDA DESA (Coverflow Carousel) --}}
<section class="py-16 sm:py-20 {{ $container }}" aria-labelledby="kabar-agenda-heading">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-5 mb-10">
        <div data-reveal="left" class="max-w-xl">
            <span class="inline-flex items-center px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs uppercase tracking-[0.08em] text-[10.5px] font-bold mb-2.5">
                KABAR &amp; KEGIATAN
            </span>
            <h2 id="kabar-agenda-heading" class="font-heading text-4xl lg:text-[44px] font-extrabold tracking-tightest text-ink leading-[1.1] text-balance mb-3">
                Kabar &amp; Agenda <span class="text-primary">Desa</span>
            </h2>
            <p class="text-base text-[#283830] leading-relaxed max-w-lg text-pretty">
                Informasi terbaru seputar kegiatan desa, pengumuman resmi pemerintah desa, serta jadwal agenda masyarakat terkini.
            </p>
        </div>

        <div class="shrink-0" data-reveal="right">
            <x-button :href="route('publik.informasi')" variant="primary" size="md" iconEnd="arrow-right">
                Baca Semua Info
            </x-button>
        </div>
    </div>

    @if ($beritaTerbaru->isEmpty())
    <x-card>
        <x-empty-state
            icon="newspaper"
            title="Belum ada informasi dipublikasikan"
            description="Berita, pengumuman, dan agenda desa akan muncul di halaman ini." />
    </x-card>
    @else
    <div
        class="coverflow-container"
        id="kabar-agenda-coverflow"
        data-coverflow
        role="region"
        aria-roledescription="carousel"
        aria-label="Kabar dan agenda desa">
        <div class="coverflow-track" data-coverflow-track>
            @foreach ($beritaTerbaru as $index => $item)
            @php
            $beritaImg = ($item->foto && Storage::disk('public')->exists($item->foto))
                ? Storage::disk('public')->url($item->foto)
                : $fallbackBeritaImages[$index % count($fallbackBeritaImages)];
            @endphp
            <a
                href="{{ route('publik.informasi.detail', $item->slug) }}"
                class="coverflow-card group{{ $index === 0 ? ' active' : '' }}"
                data-coverflow-card
                aria-roledescription="slide"
                aria-label="{{ $item->judul }}">
                <img
                    src="{{ $beritaImg }}"
                    alt="{{ $item->judul }}"
                    class="absolute inset-0 w-full h-full object-cover"
                    loading="lazy"
                    draggable="false">

                <div class="absolute inset-0 card-gradient"></div>

                <div class="absolute bottom-0 p-5 sm:p-6 text-white w-full">
                    <span class="inline-flex items-center bg-primary rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wide">
                        {{ ucfirst($item->tipe) }}
                    </span>
                    <h3 class="font-heading text-lg sm:text-xl font-bold mt-3 mb-2 line-clamp-2">{{ $item->judul }}</h3>
                    <p class="text-sm text-white/80 line-clamp-2 leading-relaxed">
                        {{ $item->ringkasan ?: \Illuminate\Support\Str::limit(strip_tags($item->isi), 100) }}
                    </p>
                </div>
            </a>
            @endforeach
        </div>

        <button
            type="button"
            id="kabar-agenda-prev"
            aria-label="Berita sebelumnya"
            class="kabar-nav kabar-prev">
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </button>
        <button
            type="button"
            id="kabar-agenda-next"
            aria-label="Berita berikutnya"
            class="kabar-nav kabar-next">
            <i data-lucide="arrow-right" class="w-5 h-5"></i>
        </button>
    </div>
    @endif
</section>

{{-- SECTION PENGUMUMAN RESMI DESA (bila ada pengumuman Kades yang aktif) --}}
@if (isset($pengumumanDesa) && $pengumumanDesa->isNotEmpty())
<section class="pb-14 sm:pb-16 {{ $container }}" aria-labelledby="pengumuman-desa-heading">
    <div class="mb-6" data-reveal="up">
        <span class="inline-flex items-center px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs uppercase tracking-[0.08em] text-[10.5px] font-bold">PENGUMUMAN PEMERINTAH DESA</span>
        <h2 id="pengumuman-desa-heading" class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tightest text-ink mt-2">
            Pengumuman Terbaru
        </h2>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" data-reveal-stagger data-reveal-stagger-step="80">
        @foreach ($pengumumanDesa as $item)
            <x-card :interactive="true" class="flex flex-col justify-between h-full" data-reveal="scale">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <x-badge tone="primary">{{ $item->tipe === 'semua' ? 'Seluruh Masyarakat' : 'RT Tertentu' }}</x-badge>
                        <span class="text-xs text-[#4A5A52] font-medium tabular-nums">{{ $item->published_at?->translatedFormat('d M Y') }}</span>
                    </div>
                    <h3 class="font-heading text-base font-bold tracking-tightest text-ink leading-snug line-clamp-2">
                        {{ $item->judul }}
                    </h3>
                    <p class="text-sm text-[#35443C] mt-2 leading-relaxed line-clamp-3">
                        {{ \Illuminate\Support\Str::limit(html_entity_decode(strip_tags((string) $item->isi)), 140) }}
                    </p>
                </div>
                <div class="mt-4 pt-3 border-t border-primary/[0.1] flex items-center justify-between text-xs text-[#4A5A52]">
                    <span>{{ $item->tipe === 'semua' ? 'Untuk semua warga' : ($item->rt?->nama ?? 'Wilayah RT') }}</span>
                    <span class="font-semibold text-primary">Oleh {{ $item->publishedBy?->name ?? 'Kepala Desa' }}</span>
                </div>
            </x-card>
        @endforeach
    </div>
</section>
@endif

{{-- SECTION 4B — JAJARAN PEMERINTAHAN DESA --}}
@php
    $jajaranList = collect($aparaturDesa ?? []);
    $perangkatCount = $jajaranList->where('kelompok', 'perangkat')->count();
    $wilayahCount = $jajaranList->where('kelompok', 'wilayah')->count();
@endphp
<section class="py-16 sm:py-20" aria-labelledby="jajaran-desa-heading" x-data="{ tab: 'bagan' }">
    <div class="{{ $container }}">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-9" data-gsap="fade-up">
            <div>
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs uppercase tracking-[0.08em] text-[10.5px] font-bold">STRUKTUR PEMERINTAHAN &amp; KELEMBAGAAN</span>
                <h2 id="jajaran-desa-heading" class="font-heading text-3xl sm:text-4xl font-extrabold tracking-tightest text-ink mt-2.5">
                    Struktur &amp; Jajaran <span class="text-primary">{{ $namaDesa }}</span>
                </h2>
                <p class="text-sm sm:text-base text-[#283830] mt-1.5 max-w-2xl">
                    Bagan resmi susunan organisasi pemerintahan desa beserta jajaran pimpinan, perangkat pelayanan, kepala dusun, serta pengurus RW &amp; RT.
                </p>
            </div>

            @if ($jajaranList->isNotEmpty() || ! empty($strukturBagan['has_slots']))
                <div class="inline-flex flex-wrap p-1 rounded-full bg-white ring-1 ring-primary/[0.15] shadow-[0_8px_20px_-8px_rgba(15,61,38,0.14)] gap-1 self-start">
                    <button
                        type="button"
                        @click="tab = 'bagan'"
                        :class="tab === 'bagan' ? 'bg-primary text-white shadow-green' : 'text-[#283830] hover:text-primary'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
                    >
                        <i data-lucide="git-fork" class="w-3.5 h-3.5"></i>
                        <span>Bagan Struktur</span>
                    </button>
                    <button
                        type="button"
                        @click="tab = 'semua'"
                        :class="tab === 'semua' ? 'bg-primary text-white shadow-green' : 'text-[#283830] hover:text-primary'"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
                    >
                        Semua ({{ $jajaranList->count() }})
                    </button>
                    <button
                        type="button"
                        @click="tab = 'perangkat'"
                        :class="tab === 'perangkat' ? 'bg-primary text-white shadow-green' : 'text-[#283830] hover:text-primary'"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
                    >
                        Perangkat Desa ({{ $perangkatCount }})
                    </button>
                    <button
                        type="button"
                        @click="tab = 'wilayah'"
                        :class="tab === 'wilayah' ? 'bg-primary text-white shadow-green' : 'text-[#283830] hover:text-primary'"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
                    >
                        Kadus, RW &amp; RT ({{ $wilayahCount }})
                    </button>
                </div>
            @endif
        </div>

        {{-- Tampilan Utama: Bagan Struktur Organisasi Pemerintah Desa (otomatis terstruktur dari Admin) --}}
        <div x-show="tab === 'bagan'" x-transition>
            <x-struktur-bagan :bagan="$strukturBagan" mode="public" />
        </div>

        {{-- Tampilan Daftar Direktori Lengkap --}}
        <div x-show="tab !== 'bagan'" x-cloak x-transition>
            @if ($jajaranList->isEmpty())
                <x-card>
                    <x-empty-state
                        icon="users"
                        title="Data jajaran pemerintah desa belum tersedia"
                        description="Daftar Kepala Desa, Sekretaris Desa, Perangkat Desa, serta Ketua RW &amp; RT akan tampil di sini setelah dilengkapi oleh Admin."
                    />
                </x-card>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    @foreach ($jajaranList as $pejabat)
                        @php
                            $isPimpinan = in_array($pejabat['jabatan_kode'], ['kepala_desa', 'sekretaris_desa'], true);
                            $initials = $pejabat['initials'] ?? 'PD';
                        @endphp
                        <div
                            x-show="tab === 'semua' || tab === '{{ $pejabat['kelompok'] }}'"
                            x-transition
                            class="rounded-[20px] {{ $isPimpinan ? 'bg-white ring-1 ring-primary/35 sigap-shadow-green-card' : 'sigap-batik-card' }} p-4.5 flex items-center gap-3.5 hover:-translate-y-0.5 hover:shadow-lift hover:ring-primary/35 transition-all"
                        >
                            @if ($pejabat['foto_url'])
                                <img
                                    src="{{ $pejabat['foto_url'] }}"
                                    alt="{{ $pejabat['nama'] }}"
                                    class="w-13 h-13 rounded-2xl object-cover ring-1 ring-primary/15 shrink-0"
                                    loading="lazy"
                                >
                            @else
                                <div class="w-13 h-13 rounded-2xl {{ $isPimpinan ? 'bg-gradient-to-br from-primary to-primary-dark text-white' : 'bg-[#EAF3ED] text-primary' }} font-heading font-extrabold text-sm flex items-center justify-center shrink-0 ring-1 ring-primary/15">
                                    {{ $initials }}
                                </div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-[0.04em] {{ $isPimpinan ? 'bg-primary text-white' : 'bg-[#EAF3ED] text-primary' }}">
                                    {{ $pejabat['jabatan'] }}
                                </span>
                                <h3 class="font-heading text-sm font-bold text-ink leading-snug mt-1.5 truncate" title="{{ $pejabat['nama'] }}">
                                    {{ $pejabat['nama'] }}
                                </h3>
                                <p class="text-[11px] text-[#35443C] mt-0.5 truncate">
                                    @if ($pejabat['wilayah'])
                                        {{ $pejabat['wilayah'] }}
                                    @elseif ($pejabat['periode'])
                                        Masa bakti {{ $pejabat['periode'] }}
                                    @else
                                        Pemerintahan {{ $namaDesa }}
                                    @endif
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>

{{-- SECTION 5 — CTA (AJUKAN SURAT) --}}
<section class="pt-12 pb-16 sm:pt-16 sm:pb-20 {{ $container }}">
    <div class="relative rounded-[28px] overflow-hidden min-h-[360px] sigap-shadow-green-card isolate" data-reveal="scale">
        <div class="absolute inset-0">
            <img
                src="{{ asset('images/landing/cta-desa.jpg') }}"
                class="sigap-parallax w-full h-full object-cover"
                alt="Balai Desa SIGAP"
                loading="lazy"
                data-parallax
                data-parallax-speed="0.08"
                data-parallax-scale="1.06">
            <div class="absolute inset-0 bg-black/35"></div>
        </div>

        <div class="relative z-10 flex flex-col items-center justify-center text-center text-white px-6 py-14 sm:px-12 sm:py-16 min-h-[360px]">
            <p class="text-xs font-bold tracking-[0.12em] uppercase mb-4 flex items-center gap-2 text-white/90 drop-shadow-sm">
                <i data-lucide="sparkles" class="w-4 h-4"></i>
                <span>LAYANAN MANDIRI WARGA</span>
            </p>
            <h2 class="font-heading text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tightest mb-5 leading-tight text-balance drop-shadow-sm">
                Ajukan Surat &amp; Aspirasi<br>Lebih Mudah
            </h2>
            <p class="text-white/90 mb-8 max-w-xl text-sm sm:text-base leading-relaxed drop-shadow-sm">
                Masuk dengan akun warga atau Google OAuth untuk mengajukan permohonan surat digital dan memantau laporan wilayah secara real-time.
            </p>
            <div class="flex flex-wrap justify-center gap-3">
                @auth
                <a
                    href="{{ route('dashboard') }}"
                    class="bg-white hover:bg-primary-light text-primary font-semibold h-12 px-7 rounded-full inline-flex items-center gap-2 transition text-sm shadow-soft">
                    <span>Buka Dashboard Saya</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
                @else
                <a
                    href="{{ route('login') }}"
                    class="bg-white hover:bg-primary-light text-primary font-semibold h-12 px-7 rounded-full inline-flex items-center gap-2 transition text-sm shadow-soft">
                    <span>Masuk Portal Warga</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
                @endauth
                <a
                    href="{{ route('sigap.chat') }}"
                    class="bg-white/15 hover:bg-white/25 backdrop-blur-md border border-white/25 text-white font-semibold h-12 px-6 rounded-full inline-flex items-center gap-2 transition text-sm">
                    <i data-lucide="sparkles" class="w-4 h-4 text-white"></i>
                    <span>Tanya SIGAP</span>
                </a>
            </div>
            <div class="mt-8 flex flex-wrap justify-center gap-x-6 gap-y-2 text-xs text-white/85 drop-shadow-sm">
                <span class="inline-flex items-center gap-1.5"><i data-lucide="clock" class="w-3.5 h-3.5 text-white/90"></i> Pengajuan Online 24 Jam</span>
                <span class="inline-flex items-center gap-1.5"><i data-lucide="shield-check" class="w-3.5 h-3.5 text-white/90"></i> Verifikasi Berjenjang RT &amp; Kades</span>
                <span class="inline-flex items-center gap-1.5"><i data-lucide="qr-code" class="w-3.5 h-3.5 text-white/90"></i> Tanda Tangan QR Resmi</span>
            </div>
        </div>
    </div>
</section>
@endsection

@push('styles')
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite('resources/css/pages/beranda.css')
    @endif
@endpush

@push('scripts')
    <script type="application/json" id="beranda-page-data">{!! json_encode([
        'desaNama' => $desa?->nama,
        'koordinat' => [
            'lat' => (float) pengaturan('koordinat_lat', -7.150975),
            'lng' => (float) pengaturan('koordinat_lng', 110.140259),
            'zoom' => (int) pengaturan('zoom_default', 14),
        ],
        'desaGeojson' => $desa?->geojson,
        'rt' => $gisRt ?? [],
        'fasilitas' => $gisFasilitas ?? [],
        'laporan' => collect($laporanTerbaru ?? [])->map(static fn ($item) => [
            'id' => $item->id,
            'nomor' => $item->nomor_laporan,
            'judul' => $item->judul,
            'kategori' => $item->kategori?->nama ?? '-',
            'rt' => $item->rt?->nama ?? '-',
            'status_label' => $item->status?->label() ?? '-',
            'warna' => $item->status?->mapColor() ?? '#E08A1E',
            'poin_laporan' => (int) ($item->poin_laporan ?? 1),
            'foto_url' => $item->resolvedFotoUrl(),
            'latitude' => $item->latitude,
            'longitude' => $item->longitude,
            'url' => route('publik.laporan.detail', $item),
        ])->values()->all(),
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite('resources/js/pages/beranda.js')
    @endif
@endpush
