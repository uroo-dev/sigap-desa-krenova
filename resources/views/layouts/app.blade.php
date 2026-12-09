<!DOCTYPE html>
<html lang="id">
<head>
    @include('components.head-assets')
    <title>@yield('title', 'SIGAP — Sistem Informasi Geografis dan Aspirasi Publik')</title>
    @livewireStyles
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-[#E4EDE8] text-ink antialiased selection:bg-primary-light selection:text-primary">
    <x-mesh-bg />

    {{-- Topbar Publik: bar penuh di atas -> iPhone Liquid Glass Dynamic Island ("poni glass") saat scroll --}}
    <div class="nav-shell h-16 md:h-[72px] w-full" aria-hidden="true"></div>
    <header
        id="site-navbar"
        class="navbar group/navbar fixed top-0 left-0 right-0 z-40 pointer-events-none"
    >
        <div
            class="pointer-events-auto mx-auto w-full max-w-none h-16 md:h-[72px]
                bg-[#F8FAF8]/95 backdrop-blur-md border-b border-primary/10
                transition-[margin,padding,height,border-radius,background-color,border-color,box-shadow] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] motion-reduce:transition-none
                group-[.scrolled]/navbar:mt-2.5 md:group-[.scrolled]/navbar:mt-3
                group-[.scrolled]/navbar:w-fit group-[.scrolled]/navbar:max-w-[calc(100%-1.5rem)] md:group-[.scrolled]/navbar:max-w-[calc(100%-3rem)]
                group-[.scrolled]/navbar:h-12 md:group-[.scrolled]/navbar:h-[54px]
                group-[.scrolled]/navbar:px-2 md:group-[.scrolled]/navbar:px-2.5
                group-[.scrolled]/navbar:rounded-full
                group-[.scrolled]/navbar:border group-[.scrolled]/navbar:border-white/80
                group-[.scrolled]/navbar:ring-1 group-[.scrolled]/navbar:ring-primary/[0.14]
                group-[.scrolled]/navbar:bg-white/[0.76] group-[.scrolled]/navbar:backdrop-blur-2xl group-[.scrolled]/navbar:backdrop-saturate-[1.85]
                group-[.scrolled]/navbar:shadow-[0_14px_36px_-10px_rgba(15,26,20,0.24),inset_0_1.5px_0_rgba(255,255,255,0.92)]"
        >
            <div class="mx-auto flex h-full w-full max-w-[1440px] items-center justify-between gap-2.5 px-3.5 sm:gap-4 sm:px-6 lg:px-8 group-[.scrolled]/navbar:w-auto group-[.scrolled]/navbar:max-w-none group-[.scrolled]/navbar:gap-2 md:group-[.scrolled]/navbar:gap-2.5 group-[.scrolled]/navbar:px-0">
            <a
                href="{{ route('home') }}"
                class="flex items-center shrink-0 rounded-full focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary group-[.scrolled]/navbar:[&_img]:w-8 group-[.scrolled]/navbar:[&_img]:h-8 group-[.scrolled]/navbar:[&_img]:rounded-full group-[.scrolled]/navbar:[&_.nav-logo-label]:hidden md:group-[.scrolled]/navbar:[&_.nav-logo-label]:hidden"
                aria-label="SIGAP — Beranda"
            >
                <x-logo variant="primary" size="md" />
            </a>

            <span class="hidden group-[.scrolled]/navbar:inline-block w-px h-5 bg-primary/15 shrink-0" aria-hidden="true"></span>

            {{-- Navigasi tengah --}}
            <nav class="hidden md:flex flex-1 items-center justify-center gap-1 group-[.scrolled]/navbar:flex-none group-[.scrolled]/navbar:gap-1" aria-label="Navigasi utama">
                @php
                    $navLinks = [
                        ['route' => 'home', 'match' => 'home', 'label' => 'Beranda', 'icon' => 'layout-dashboard'],
                        ['route' => 'publik.peta', 'match' => 'publik.peta', 'label' => 'Peta Desa', 'icon' => 'map'],
                        ['route' => 'publik.informasi', 'match' => 'publik.informasi*', 'label' => 'Informasi', 'icon' => 'file-text'],
                        ['route' => 'publik.laporan', 'match' => 'publik.laporan*', 'label' => 'Laporan Publik', 'icon' => 'clipboard-list'],
                        ['route' => 'surat.layanan.index', 'match' => 'surat.layanan.*', 'label' => 'Layanan Surat', 'icon' => 'file-check'],
                    ];
                @endphp

                @foreach ($navLinks as $item)
                    @php $active = request()->routeIs($item['match']); @endphp
                    <a
                        href="{{ route($item['route']) }}"
                        @if ($active) aria-current="page" @endif
                        title="{{ $item['label'] }}"
                        @class([
                            'nav-link group/navitem relative inline-flex items-center gap-1.5 px-2.5 lg:px-3.5 py-1.5 rounded-full text-[13px] whitespace-nowrap transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2',
                            'group-[.scrolled]/navbar:px-2.5 group-[.scrolled]/navbar:py-2',
                            'bg-primary-light/90 text-primary font-semibold shadow-[inset_0_0_0_1px_rgba(27,94,59,0.12)] group-[.scrolled]/navbar:bg-primary group-[.scrolled]/navbar:text-white group-[.scrolled]/navbar:shadow-xs' => $active,
                            'text-ink-soft font-medium hover:text-primary hover:bg-primary-softer/90 group-[.scrolled]/navbar:text-ink group-[.scrolled]/navbar:hover:bg-primary/10' => ! $active,
                            'active' => $active,
                        ])
                        aria-label="{{ $item['label'] }}"
                    >
                        <i data-lucide="{{ $item['icon'] }}" class="nav-icon w-4 h-4 shrink-0"></i>
                        <span class="nav-label max-lg:hidden group-[.scrolled]/navbar:hidden">{{ $item['label'] }}</span>
                        <span
                            class="nav-tooltip hidden pointer-events-none absolute left-1/2 top-full z-50 mt-2.5 -translate-x-1/2 translate-y-1 scale-95 whitespace-nowrap rounded-full border border-white/80 bg-white/95 px-2.5 py-1 text-[11px] font-semibold text-ink opacity-0 shadow-[0_8px_20px_rgba(15,26,20,0.16)] backdrop-blur-md transition duration-150 group-hover/navitem:!translate-y-0 group-hover/navitem:!scale-100 group-hover/navitem:!opacity-100 group-focus-visible/navitem:!translate-y-0 group-focus-visible/navitem:!scale-100 group-focus-visible/navitem:!opacity-100 group-[.scrolled]/navbar:block"
                            aria-hidden="true"
                        >{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            {{-- Pemisah kanan sebelum tombol CTA saat mode poni glass --}}
            <span class="hidden md:group-[.scrolled]/navbar:inline-block w-px h-5 bg-primary/15 shrink-0" aria-hidden="true"></span>

            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                @auth
                    <x-button :href="route('dashboard')" variant="primary" size="sm" icon="layout-dashboard" class="nav-auth h-9 px-3 sm:h-10 sm:px-4 group-[.scrolled]/navbar:h-8 group-[.scrolled]/navbar:px-3 group-[.scrolled]/navbar:text-xs">
                        <span>Dashboard</span>
                    </x-button>
                @else
                    <x-button :href="route('login')" variant="outline" size="sm" class="nav-auth hidden sm:inline-flex h-9 px-3.5 group-[.scrolled]/navbar:hidden">
                        Masuk
                    </x-button>
                    <x-button :href="route('register')" variant="primary" size="sm" iconEnd="arrow-right" class="nav-auth h-8 sm:h-9 px-3 sm:px-4 text-xs sm:text-[13px] group-[.scrolled]/navbar:h-8 group-[.scrolled]/navbar:px-3 group-[.scrolled]/navbar:text-xs">
                        Daftar<span class="hidden sm:inline group-[.scrolled]/navbar:hidden!">&nbsp;Warga</span>
                    </x-button>
                @endauth

                <button
                    id="mobile-public-nav-toggle"
                    type="button"
                    class="md:hidden inline-flex items-center justify-center gap-1.5 h-9 w-9 group-[.scrolled]/navbar:w-auto group-[.scrolled]/navbar:h-8 group-[.scrolled]/navbar:px-2.5 rounded-xl group-[.scrolled]/navbar:rounded-full bg-primary-softer/90 group-[.scrolled]/navbar:bg-primary/10 ring-1 ring-primary/12 text-ink hover:text-primary hover:bg-primary-light transition-all duration-200 cursor-pointer"
                    aria-label="Buka menu navigasi"
                    aria-expanded="false"
                    aria-controls="mobile-public-nav"
                >
                    <i data-lucide="menu" data-menu-icon class="w-[17px] h-[17px] shrink-0"></i>
                    <i data-lucide="x" data-close-icon class="hidden w-[17px] h-[17px] shrink-0"></i>
                    <span class="hidden group-[.scrolled]/navbar:inline text-xs font-semibold text-primary">Menu</span>
                </button>
            </div>
            </div>
        </div>

        {{-- Drawer Mobile terpisah di bawah bar/poni agar bentuk kapsul poni tidak pernah terdistorsi --}}
        <div
            id="mobile-public-nav"
            class="md:hidden pointer-events-none [&.open]:pointer-events-auto grid grid-rows-[0fr] opacity-0 transition-[grid-template-rows,opacity,margin,border-radius] duration-250 ease-out
                bg-white/95 backdrop-blur-2xl backdrop-saturate-150
                group-[.scrolled]/navbar:mx-3 group-[.scrolled]/navbar:mt-2 group-[.scrolled]/navbar:rounded-2xl
                group-[.scrolled]/navbar:[&.open]:border group-[.scrolled]/navbar:[&.open]:border-white/80 group-[.scrolled]/navbar:[&.open]:ring-1 group-[.scrolled]/navbar:[&.open]:ring-primary/[0.14]
                [&.open]:grid-rows-[1fr] [&.open]:opacity-100 [&.open]:shadow-[0_20px_44px_-12px_rgba(15,26,20,0.24)] motion-reduce:transition-none"
        >
            <div class="overflow-hidden">
                <div class="max-h-[calc(100dvh-5rem)] overflow-y-auto px-3.5 py-3 space-y-1 border-t border-primary/10 group-[.scrolled]/navbar:border-t-0">
                    @foreach ($navLinks as $item)
                        @php $mobileActive = request()->routeIs($item['match']); @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            @class([
                                'flex items-center gap-3 px-3 py-2.5 rounded-xl text-[13.5px] transition-colors duration-150 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                                'bg-primary-light text-primary font-semibold ring-1 ring-primary/12' => $mobileActive,
                                'text-ink-soft font-medium hover:bg-primary-softer/80 hover:text-primary' => ! $mobileActive,
                            ])
                            @if ($mobileActive) aria-current="page" @endif
                        >
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg {{ $mobileActive ? 'bg-white text-primary shadow-2xs' : 'bg-primary-softer text-primary/80' }}">
                                <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 shrink-0"></i>
                            </span>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                    @guest
                        <div class="pt-2.5 mt-1.5 border-t border-primary/10 grid grid-cols-2 gap-2">
                            <x-button :href="route('login')" variant="outline" size="md" class="w-full justify-center">Masuk</x-button>
                            <x-button :href="route('register')" variant="primary" size="md" class="w-full justify-center">Daftar</x-button>
                        </div>
                    @else
                        <div class="pt-2.5 mt-1.5 border-t border-primary/10">
                            <x-button :href="route('dashboard')" variant="primary" size="md" icon="layout-dashboard" class="w-full justify-center">Dashboard</x-button>
                        </div>
                    @endguest
                </div>
            </div>
        </div>
    </header>

    <script>
        (function () {
            const navbar = document.getElementById('site-navbar');
            const SCROLL_THRESHOLD = 48;
            const UNSTICK_THRESHOLD = 16;
            let ticking = false;
            let scrolled = false;

            function updateNavbar() {
                ticking = false;
                if (! navbar) return;
                const y = window.scrollY || window.pageYOffset || 0;
                const shouldScroll = scrolled ? (y > UNSTICK_THRESHOLD) : (y > SCROLL_THRESHOLD);
                if (shouldScroll !== scrolled) {
                    scrolled = shouldScroll;
                    navbar.classList.toggle('scrolled', scrolled);
                }
            }

            window.addEventListener('scroll', function () {
                if (! ticking) {
                    window.requestAnimationFrame(updateNavbar);
                    ticking = true;
                }
            }, { passive: true });

            updateNavbar();
        })();

        (() => {
            const toggle = document.getElementById('mobile-public-nav-toggle');
            const panel = document.getElementById('mobile-public-nav');
            if (!toggle || !panel) return;

            let lastFocused = null;

            const setOpen = (open, restoreFocus = false) => {
                panel.classList.toggle('open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                toggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
                toggle.querySelector('[data-menu-icon]')?.classList.toggle('hidden', open);
                toggle.querySelector('[data-close-icon]')?.classList.toggle('hidden', !open);
                document.body.classList.toggle('overflow-hidden', open);

                if (open) {
                    lastFocused = document.activeElement;
                    panel.querySelector('a')?.focus({ preventScroll: true });
                } else if (restoreFocus && lastFocused instanceof HTMLElement) {
                    lastFocused.focus({ preventScroll: true });
                }
            };

            toggle.addEventListener('click', () => setOpen(!panel.classList.contains('open')));

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && panel.classList.contains('open')) {
                    setOpen(false, true);
                }
            });

            document.addEventListener('click', (event) => {
                if (!panel.classList.contains('open')) return;
                if (!panel.contains(event.target) && !toggle.contains(event.target)) {
                    setOpen(false);
                }
            });

            window.addEventListener('resize', () => {
                if (window.innerWidth >= 768) {
                    setOpen(false);
                }
            });

            panel.querySelectorAll('a').forEach((link) => {
                link.addEventListener('click', () => setOpen(false));
            });
        })();
    </script>

    {{-- Konten Utama --}}
    <main class="flex-1 sigap-batik-surface" style="background-image: url('{{ asset('images/landing/batik-bg.jpg') }}');">
        <x-toast />
        @yield('content')
    </main>

    <x-site-footer />

    <x-ai-assistant />

    @livewireScripts
    @stack('scripts')
</body>
</html>
