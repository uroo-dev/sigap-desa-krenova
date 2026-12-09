<!DOCTYPE html>
<html lang="id">
<head>
    @include('components.head-assets')
    <title>@yield('title', 'Autentikasi — SIGAP')</title>
    @livewireStyles
</head>
<body class="relative min-h-svh overflow-x-hidden bg-[#DCEBE5] text-ink antialiased selection:bg-primary-light selection:text-primary">
    {{-- Latar belakang lembut bergaya editorial menggunakan aset batik & mesh lokal SIGAP --}}
    <div
        class="pointer-events-none fixed inset-0 -z-20 bg-cover bg-center opacity-45"
        style="background-image: url('{{ asset('images/landing/batik-bg.jpg') }}');"
        aria-hidden="true"
    ></div>
    <x-mesh-bg />

    @php
        $namaDesa = pengaturan('nama_desa', 'Desa Digital Terpadu');
        $authImage = trim($__env->yieldContent('auth_image')) ?: asset('images/landing/hero-desa.jpg');
        $authImageAlt = trim($__env->yieldContent('auth_image_alt')) ?: 'Pemandangan wilayah '.$namaDesa;
        $authEyebrow = trim($__env->yieldContent('auth_eyebrow')) ?: 'PORTAL RESMI DESA';
        $authHeading = trim($__env->yieldContent('auth_heading')) ?: 'Desa Terhubung, Masyarakat Terlayani.';
        $authSubheading = trim($__env->yieldContent('auth_subheading')) ?: 'Akses layanan administrasi surat, pantau laporan wilayah, dan ikuti kabar resmi desa dalam satu platform.';
    @endphp

    <main class="relative z-10 flex min-h-svh flex-col items-center justify-center px-3.5 pt-[calc(1rem+env(safe-area-inset-top))] pb-[calc(1.5rem+env(safe-area-inset-bottom))] sm:px-6 sm:py-8 lg:px-8">
        {{-- Kartu Split-Screen Utama (referensi desain modern dengan aset visual SIGAP) --}}
        <div
            class="w-full max-w-[980px] overflow-hidden rounded-[26px] bg-white shadow-[0_28px_72px_-18px_rgba(15,61,38,0.24),0_8px_24px_-8px_rgba(15,26,20,0.08)] ring-1 ring-primary/[0.1] sm:rounded-[30px]"
            data-gsap="fade-up"
        >
            <div class="grid grid-cols-1 md:grid-cols-12 md:min-h-[630px]">
                {{-- PANEL VISUAL KIRI (Desktop) & VIGNETTE ATAS (Mobile) --}}
                <aside class="relative flex min-h-[196px] flex-col justify-between overflow-hidden bg-primary-dark text-white sm:min-h-[224px] md:col-span-5 md:h-full lg:col-span-6">
                    {{-- Foto lanskap desa SIGAP --}}
                    <img
                        src="{{ $authImage }}"
                        alt="{{ $authImageAlt }}"
                        class="absolute inset-0 h-full w-full object-cover object-center scale-[1.03]"
                    >

                    {{-- Gradien atmosfer hijau zamrud agar teks terbaca tajam --}}
                    <div
                        class="absolute inset-0"
                        style="background: linear-gradient(160deg, rgba(10, 42, 26, 0.72) 0%, rgba(18, 72, 45, 0.44) 48%, rgba(7, 29, 18, 0.88) 100%);"
                        aria-hidden="true"
                    ></div>

                    {{-- Pola halus grid SIGAP --}}
                    <div
                        class="pointer-events-none absolute inset-0 opacity-20"
                        style="background-image: radial-gradient(rgba(255,255,255,0.28) 1px, transparent 1px); background-size: 20px 20px;"
                        aria-hidden="true"
                    ></div>

                    {{-- Baris Atas Visual: Logo + Tombol Kembali --}}
                    <div class="relative z-10 flex items-center justify-between gap-3 p-5 pb-3 sm:p-7 md:p-8">
                        <a
                            href="{{ route('home') }}"
                            class="inline-flex items-center gap-2.5 rounded-full bg-white/15 py-1.5 pl-2 pr-3.5 ring-1 ring-white/25 backdrop-blur-md transition hover:bg-white/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                            aria-label="SIGAP — Beranda"
                        >
                            <img
                                src="{{ asset('images/logo/sigap.png') }}"
                                alt="Logo SIGAP"
                                class="h-7 w-7 rounded-full bg-white p-0.5 object-contain"
                            >
                            <span class="font-heading text-sm font-extrabold tracking-tight text-white">SIGAP</span>
                        </a>

                        <a
                            href="{{ route('home') }}"
                            class="inline-flex items-center gap-1.5 rounded-full bg-black/25 px-3 py-1.5 text-[11.5px] font-semibold text-white/95 ring-1 ring-white/20 backdrop-blur-md transition hover:bg-black/40 md:hidden"
                        >
                            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                            <span>Beranda</span>
                        </a>
                    </div>

                    {{-- Narasi & Highlights Visual (Mobile ringkas, Desktop penuh) --}}
                    <div class="relative z-10 px-5 pb-10 pt-2 sm:px-7 md:px-9 md:pb-10 md:pr-14 lg:pr-16">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.1em] text-[#A7F3D0] ring-1 ring-white/20 backdrop-blur-md">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#4ADE80]"></span>
                            <span>{{ $authEyebrow }}</span>
                        </span>

                        <h2 class="font-heading mt-3 text-xl font-extrabold leading-tight tracking-tightest text-white drop-shadow-sm sm:text-2xl md:text-[30px] md:leading-[1.15]">
                            {{ $authHeading }}
                        </h2>

                        <p class="mt-2 hidden max-w-md text-xs leading-relaxed text-white/85 sm:text-sm md:block">
                            {{ $authSubheading }}
                        </p>

                        <div class="mt-6 hidden flex-wrap gap-2 md:flex">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/12 px-3 py-1.5 text-[11.5px] font-semibold text-white/95 ring-1 ring-white/20 backdrop-blur-sm">
                                <i data-lucide="file-check-2" class="h-3.5 w-3.5 text-[#4ADE80]"></i>
                                Surat Digital QR
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/12 px-3 py-1.5 text-[11.5px] font-semibold text-white/95 ring-1 ring-white/20 backdrop-blur-sm">
                                <i data-lucide="map-pinned" class="h-3.5 w-3.5 text-[#4ADE80]"></i>
                                Lapor Titik Peta
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/12 px-3 py-1.5 text-[11.5px] font-semibold text-white/95 ring-1 ring-white/20 backdrop-blur-sm">
                                <i data-lucide="sparkles" class="h-3.5 w-3.5 text-[#4ADE80]"></i>
                                Asisten AI Desa
                            </span>
                        </div>

                        <p class="mt-6 hidden items-center gap-2 text-xs text-white/75 md:flex">
                            <i data-lucide="building-2" class="h-3.5 w-3.5 text-[#4ADE80]"></i>
                            <span>{{ $namaDesa }} &middot; Portal Layanan Warga</span>
                        </p>
                    </div>

                    {{-- Kurva Organik Pemisah di Mobile (Bawah Banner) --}}
                    <svg
                        class="pointer-events-none absolute -bottom-px left-0 z-20 h-7 w-full text-white md:hidden"
                        viewBox="0 0 600 44"
                        preserveAspectRatio="none"
                        aria-hidden="true"
                    >
                        <path
                            d="M0,26 C140,48 250,4 395,22 C490,34 555,14 600,8 L600,44 L0,44 Z"
                            fill="currentColor"
                        />
                    </svg>

                    {{-- Kurva Organik Pemisah di Desktop (Sisi Kanan Panel Visual) --}}
                    <svg
                        class="pointer-events-none absolute -right-px top-0 z-20 hidden h-full w-14 text-white md:block"
                        viewBox="0 0 64 600"
                        preserveAspectRatio="none"
                        aria-hidden="true"
                    >
                        <path
                            d="M36,0 C4,140 58,255 24,405 C6,485 28,555 44,600 L64,600 L64,0 Z"
                            fill="currentColor"
                        />
                    </svg>
                </aside>

                {{-- PANEL FORMULIR KANAN --}}
                <section class="sigap-auth-panel relative flex flex-col justify-center bg-white px-5 pb-7 pt-3 sm:px-9 sm:py-8 md:col-span-7 md:h-full md:px-10 md:py-9 lg:col-span-6 lg:px-12">
                    <div class="mx-auto w-full max-w-[400px]">
                        <x-toast />
                        @yield('content')
                    </div>
                </section>
            </div>
        </div>

        {{-- Tautan kembali ke beranda (Desktop & Tablet) --}}
        <p class="mt-5 hidden text-center text-xs text-[#35443C] sm:block">
            <a href="{{ route('home') }}" class="group inline-flex items-center gap-1.5 rounded-full bg-white/65 px-4 py-2 font-semibold ring-1 ring-primary/[0.1] backdrop-blur-md transition-all hover:bg-white hover:text-primary">
                <i data-lucide="arrow-left" class="h-3.5 w-3.5 transition-transform group-hover:-translate-x-0.5"></i>
                <span>Kembali ke Beranda Publik</span>
            </a>
        </p>
    </main>

    <x-ai-assistant />
    @livewireScripts
    @stack('scripts')
</body>
</html>
