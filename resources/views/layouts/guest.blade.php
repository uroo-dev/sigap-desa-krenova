<!DOCTYPE html>
<html lang="id">
<head>
    @include('components.head-assets')
    <title>@yield('title', 'Autentikasi — SIGAP')</title>
    @livewireStyles
</head>
<body class="min-h-svh bg-canvas text-ink antialiased selection:bg-primary-light selection:text-primary">
    <x-mesh-bg />

    <div class="relative z-10 flex min-h-svh flex-col px-4 pt-[calc(0.875rem+env(safe-area-inset-top))] pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:justify-center sm:px-6 sm:py-10">
        {{-- Bar mobile: logo + jalan pintas kembali tanpa perlu scroll --}}
        <div class="mx-auto flex w-full max-w-md items-center justify-between gap-3 sm:hidden" data-gsap="fade-up">
            <a href="{{ route('home') }}" class="-ml-1 inline-flex items-center rounded-full py-1 pr-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30">
                <x-logo variant="primary" size="sm" />
            </a>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white/70 px-3.5 py-2 text-xs font-semibold text-ink-soft ring-1 ring-primary/[0.08] backdrop-blur-md transition-colors hover:text-primary">
                <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                <span>Beranda</span>
            </a>
        </div>

        {{-- Header brand untuk tablet & desktop --}}
        <div class="mx-auto mb-6 hidden w-full max-w-md flex-col items-center text-center sm:flex" data-gsap="fade-up">
            <a href="{{ route('home') }}" class="inline-flex">
                <x-logo variant="primary" size="lg" />
            </a>
            <p class="mt-2 text-sm text-ink-soft">Desa Terhubung, Masyarakat Terlayani.</p>
        </div>

        <div class="mx-auto mt-4 w-full max-w-md sm:mt-0" data-gsap="fade-up">
            <div class="rounded-[24px] bg-white/85 p-5 ring-1 ring-primary/[0.06] shadow-glass backdrop-blur-xl backdrop-saturate-150 sm:rounded-[22px] sm:bg-white/80 sm:p-8 sm:backdrop-blur-2xl">
                <x-toast />
                @yield('content')
            </div>
        </div>

        <p class="mt-6 hidden text-center text-xs text-ink-soft sm:block">
            <a href="{{ route('home') }}" class="group inline-flex items-center gap-1.5 font-medium transition-colors hover:text-primary">
                <i data-lucide="arrow-left" class="h-3.5 w-3.5 transition-transform group-hover:-translate-x-0.5"></i>
                Kembali ke Beranda Publik
            </a>
        </p>
    </div>

    <x-ai-assistant />
    @livewireScripts
</body>
</html>
