<!DOCTYPE html>
<html lang="id">
<head>
    @include('components.head-assets')
    <title>@yield('title', 'SIGAP — Sistem Informasi Geografis dan Aspirasi Publik')</title>
    @livewireStyles
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-canvas text-ink antialiased selection:bg-primary-light selection:text-primary">
    <x-mesh-bg />

    {{-- Topbar Publik: full-width awal -> floating glass capsule saat scroll --}}
    <div class="nav-shell h-[76px] w-full" aria-hidden="true"></div>
    <header
        id="site-navbar"
        class="navbar group/navbar fixed top-0 left-0 right-0 z-40 h-[76px] w-full bg-[#F8FAF8] border-b border-primary/10 transition-[width,max-width,height,top,padding,border-radius,background-color,border-color,box-shadow,backdrop-filter,transform] duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)] motion-reduce:transition-none
            [&.scrolled]:top-4 [&.scrolled]:left-1/2 [&.scrolled]:right-auto [&.scrolled]:-translate-x-1/2 [&.scrolled]:h-14 [&.scrolled]:w-[calc(100%-2rem)] [&.scrolled]:max-w-[720px] [&.scrolled]:rounded-full [&.scrolled]:border [&.scrolled]:border-white/50 [&.scrolled]:bg-white/[0.38] [&.scrolled]:backdrop-blur-2xl [&.scrolled]:backdrop-saturate-150 [&.scrolled]:shadow-[0_8px_32px_rgba(15,23,42,0.10)] [&.scrolled]:px-2 sm:[&.scrolled]:px-3 [&.scrolled_.nav-label]:!hidden [&.scrolled_.nav-auth]:!hidden [&.scrolled_.nav-logo-label]:!hidden [&.scrolled_.nav-link]:!text-ink [&.scrolled_.nav-link.active]:!text-primary [&.scrolled_.nav-link]:after:!bg-primary [&.scrolled_.nav-icon]:w-[19px] [&.scrolled_.nav-icon]:h-[19px]">
        <div class="max-w-[1440px] mx-auto h-full px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4 group-[.scrolled]/navbar:max-w-none group-[.scrolled]/navbar:px-0">
            <a href="{{ route('home') }}" class="flex items-center shrink-0 rounded-full focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary" aria-label="SIGAP — Beranda">
                <x-logo variant="primary" size="md" />
            </a>

            {{-- Navigasi tengah --}}
            <nav class="hidden md:flex flex-1 items-center justify-center gap-0.5 lg:gap-1" aria-label="Navigasi utama">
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
                        @class([
                            'nav-link group/navitem relative inline-flex items-center gap-1.5 px-2.5 lg:px-3 py-2 text-sm transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2',
                            'after:absolute after:left-2.5 after:right-2.5 after:bottom-0 after:h-0.5 after:rounded-full after:bg-primary after:origin-left after:scale-x-0 after:transition-transform after:duration-200 after:content-[\'\']',
                            'text-primary font-semibold after:scale-x-100' => $active,
                            'text-ink-soft font-medium hover:text-primary hover:after:scale-x-100' => ! $active,
                            'active' => $active,
                        ])
                        aria-label="{{ $item['label'] }}"
                    >
                        <i data-lucide="{{ $item['icon'] }}" class="nav-icon w-[15px] h-[15px] shrink-0"></i>
                        <span class="nav-label text-[13px] max-lg:hidden">{{ $item['label'] }}</span>
                        <span
                            class="nav-tooltip hidden pointer-events-none absolute left-1/2 top-full z-50 mt-2 -translate-x-1/2 translate-y-1 scale-95 whitespace-nowrap rounded-lg border border-white/50 bg-white/85 px-2.5 py-1 text-[11px] font-medium text-ink opacity-0 shadow-[0_4px_16px_rgba(15,23,42,0.12)] backdrop-blur-md transition duration-200 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover/navitem:!translate-y-0 group-hover/navitem:!scale-100 group-hover/navitem:!opacity-100 group-focus-visible/navitem:!translate-y-0 group-focus-visible/navitem:!scale-100 group-focus-visible/navitem:!opacity-100 group-[.scrolled]/navbar:block group-[.scrolled]/navbar:opacity-0"
                            aria-hidden="true"
                        >{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2.5 shrink-0">
                @auth
                    <x-button :href="route('dashboard')" variant="primary" size="md" icon="layout-dashboard" class="nav-auth">
                        Dashboard
                    </x-button>
                @else
                    <x-button :href="route('login')" variant="outline" size="md" class="nav-auth max-sm:hidden">
                        Masuk
                    </x-button>
                    <x-button :href="route('register')" variant="primary" size="md" iconEnd="arrow-right" class="nav-auth max-[380px]:px-3 max-[380px]:text-xs max-[380px]:gap-1">
                        Daftar<span class="hidden sm:inline">&nbsp;Warga</span>
                    </x-button>
                @endauth

                <button
                    id="mobile-public-nav-toggle"
                    type="button"
                    class="md:hidden inline-flex items-center justify-center w-10 h-10 rounded-lg text-ink-soft hover:text-primary hover:bg-primary-softer transition-colors duration-200 group-[.scrolled]/navbar:!text-ink group-[.scrolled]/navbar:hover:bg-primary-softer"
                    aria-label="Buka menu navigasi"
                    aria-expanded="false"
                    aria-controls="mobile-public-nav"
                >
                    <i data-lucide="menu" data-menu-icon class="w-5 h-5"></i>
                    <i data-lucide="x" data-close-icon class="hidden w-5 h-5"></i>
                </button>
            </div>
        </div>

        {{-- Drawer Mobile (smooth; tetap berfungsi di state scrolled) --}}
        <div
            id="mobile-public-nav"
            class="md:hidden grid grid-rows-[0fr] opacity-0 transition-[grid-template-rows,opacity] duration-300 ease-in-out bg-[#F8FAF8] [&.open]:grid-rows-[1fr] [&.open]:opacity-100 motion-reduce:transition-none"
        >
            <div class="overflow-hidden">
                <div class="px-4 py-3 space-y-1 border-t border-primary/10">
                    @foreach ($navLinks as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            @class([
                                'flex items-center gap-2.5 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors duration-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                                'bg-primary-softer text-primary font-semibold' => request()->routeIs($item['match']),
                                'text-ink-soft hover:bg-primary-softer/70 hover:text-primary' => ! request()->routeIs($item['match']),
                            ])
                            @if (request()->routeIs($item['match'])) aria-current="page" @endif
                        >
                            <i data-lucide="{{ $item['icon'] }}" class="w-[18px] h-[18px] shrink-0"></i>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                    @guest
                        <div class="pt-2 mt-1 border-t border-primary/10 flex gap-2">
                            <x-button :href="route('login')" variant="outline" size="md" class="w-full">Masuk</x-button>
                            <x-button :href="route('register')" variant="primary" size="md" class="w-full">Daftar</x-button>
                        </div>
                    @else
                        <div class="pt-2 mt-1 border-t border-primary/10">
                            <x-button :href="route('dashboard')" variant="primary" size="md" icon="layout-dashboard" class="w-full">Dashboard</x-button>
                        </div>
                    @endguest
                </div>
            </div>
        </div>
    </header>

    <script>
        (function () {
            const navbar = document.getElementById('site-navbar');
            const SCROLL_THRESHOLD = 80;
            const UNSTICK_THRESHOLD = 24;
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
    <main class="flex-1">
        @if (session()->hasAny(['success', 'error', 'warning', 'info']) || $errors->any())
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 pt-6">
                <x-toast />
            </div>
        @endif
        @yield('content')
    </main>

    <x-site-footer />

    <x-ai-assistant />

    @livewireScripts
    @stack('scripts')
</body>
</html>
