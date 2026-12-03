@persist('rt-sidebar')
@php
    use App\Enums\LaporanStatus;
    use App\Enums\SuratStatus;
    use App\Models\Laporan;
    use App\Models\Notifikasi;
    use App\Models\Surat;
    use Illuminate\Support\Facades\Cache;
    use Illuminate\Support\Facades\Storage;

    $rtUser = auth()->user();
    $rtUserId = $rtUser?->id;
    $rtWilayahId = $rtUser?->rt_id;

    $rtCounts = Cache::remember("rt_sidebar_counts_{$rtUserId}", 60, static function () use ($rtUserId, $rtWilayahId): array {
        if (! $rtWilayahId) {
            return [
                'laporan' => 0,
                'pengajuan' => 0,
                'surat' => 0,
                'peninjauan' => 0,
                'notifikasi' => 0,
            ];
        }

        return [
            'laporan' => Laporan::query()->where('rt_id', $rtWilayahId)->where('status', LaporanStatus::BARU->value)->count(),
            'pengajuan' => Laporan::query()
                ->where('rt_id', $rtWilayahId)
                ->where('status', LaporanStatus::DIVERIFIKASI_RT->value)
                ->where('jalur_penanganan', 'kades')
                ->count(),
            'surat' => Surat::query()->where('rt_id', $rtWilayahId)->where('status', SuratStatus::DIAJUKAN->value)->count(),
            'peninjauan' => Laporan::query()->where('rt_id', $rtWilayahId)->where('status', LaporanStatus::DITINJAU_ULANG->value)->count(),
            'notifikasi' => $rtUserId
                ? Notifikasi::query()->where('user_id', $rtUserId)->whereNull('read_at')->count()
                : 0,
        ];
    });

    $sidebarLogoPath = pengaturan('logo');
    $sidebarLogoUrl = ($sidebarLogoPath && Storage::disk('public')->exists($sidebarLogoPath))
        ? Storage::disk('public')->url($sidebarLogoPath)
        : null;
    $sidebarRtName = $rtUser?->wilayah?->nama ?? pengaturan('nama_desa', 'Wilayah RT');

    $menuGroups = [
        'UTAMA' => [
            ['label' => 'Dashboard', 'href' => route('rt.dashboard'), 'match' => "currentPath === '/rt'", 'icon' => 'layout-dashboard', 'badge' => 0, 'perm' => 'rt.dashboard.view'],
            ['label' => 'Laporan Masuk', 'href' => route('rt.laporan.index'), 'match' => "currentPath.startsWith('/rt/laporan') && !currentSearch.includes('tab=ajukan')", 'icon' => 'clipboard-list', 'badge' => $rtCounts['laporan'] ?? 0, 'perm' => 'rt.laporan.view'],
            ['label' => 'Pengajuan ke Kades', 'href' => route('rt.laporan.index', ['tab' => 'ajukan']), 'match' => "currentPath.startsWith('/rt/laporan') && currentSearch.includes('tab=ajukan')", 'icon' => 'send', 'badge' => $rtCounts['pengajuan'] ?? 0, 'perm' => 'rt.laporan.view'],
            ['label' => 'Pengantar Surat', 'href' => route('rt.surat.index'), 'match' => "currentPath.startsWith('/rt/surat')", 'icon' => 'file-text', 'badge' => $rtCounts['surat'] ?? 0, 'perm' => 'rt.surat.view'],
        ],
        'DATA WARGA' => [
            ['label' => 'Data Warga RT', 'href' => route('rt.warga.index'), 'match' => "currentPath.startsWith('/rt/warga')", 'icon' => 'users', 'badge' => 0, 'perm' => 'rt.warga.view'],
            ['label' => 'Peninjauan Ulang', 'href' => route('rt.peninjauan.index'), 'match' => "currentPath.startsWith('/rt/peninjauan')", 'icon' => 'rotate-ccw', 'badge' => $rtCounts['peninjauan'] ?? 0, 'perm' => 'rt.peninjauan.view'],
            ['label' => 'Riwayat Penanganan', 'href' => route('rt.riwayat.index'), 'match' => "currentPath.startsWith('/rt/riwayat')", 'icon' => 'history', 'badge' => 0, 'perm' => 'rt.riwayat.view'],
        ],
        'AKUN' => [
            ['label' => 'Notifikasi', 'href' => route('rt.notifikasi.index'), 'match' => "currentPath.startsWith('/rt/notifikasi')", 'icon' => 'bell', 'badge' => $rtCounts['notifikasi'] ?? 0, 'perm' => 'rt.notifikasi.view'],
            ['label' => 'Profil', 'href' => route('rt.profil.edit'), 'match' => "currentPath.startsWith('/rt/profil')", 'icon' => 'user-cog', 'badge' => 0, 'perm' => 'rt.profil.edit'],
        ],
    ];

    $visibleMenuGroups = [];
    foreach ($menuGroups as $gLabel => $gItems) {
        $vis = array_values(array_filter($gItems, static fn (array $m): bool => \App\Support\PermissionCatalog::userHasPermission($rtUser, $m['perm'])));
        if (! empty($vis)) {
            $visibleMenuGroups[$gLabel] = $vis;
        }
    }
    $menuGroups = $visibleMenuGroups;
@endphp

<div
    x-data="{
        sidebarCollapsed: false,
        mobileOpen: false,
        currentPath: window.location.pathname,
        currentSearch: window.location.search
    }"
    x-on:toggle-admin-sidebar.window="mobileOpen = !mobileOpen"
    x-on:livewire:navigated.window="currentPath = window.location.pathname; currentSearch = window.location.search; mobileOpen = false"
    class="contents"
>
    <div
        x-show="mobileOpen"
        x-cloak
        @click="mobileOpen = false"
        class="fixed inset-0 z-40 bg-ink/25 backdrop-blur-sm lg:hidden"
    ></div>

    <aside
        :class="[
            sidebarCollapsed ? 'lg:w-[84px]' : 'lg:w-[272px]',
            mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
        ]"
        class="fixed inset-y-0 left-0 lg:sticky lg:top-0 z-50 h-screen w-[280px] shrink-0 bg-white/80 backdrop-blur-2xl backdrop-saturate-150 ring-1 ring-primary/[0.06] shadow-glass flex flex-col transition-all duration-200"
    >
        {{-- Brand Header Ketua RT --}}
        <div class="h-[76px] px-5 border-b border-primary/[0.06] flex items-center justify-between gap-2">
            <a href="{{ route('rt.dashboard') }}" wire:navigate class="flex items-center gap-2.5 overflow-hidden min-h-[44px]">
                @if ($sidebarLogoUrl)
                    <img src="{{ $sidebarLogoUrl }}" alt="Logo {{ $sidebarRtName }}" class="w-9 h-9 rounded-[12px] object-contain bg-white ring-1 ring-primary/15 shrink-0">
                @else
                    <span class="w-9 h-9 rounded-[12px] bg-gradient-to-br from-primary-mid to-primary-dark text-white flex items-center justify-center shadow-green shrink-0">
                        <i data-lucide="shield-check" class="w-4 h-4"></i>
                    </span>
                @endif
                <span x-show="!sidebarCollapsed" class="flex flex-col leading-none min-w-0">
                    <span class="font-heading font-extrabold tracking-tightest text-base text-ink flex items-center gap-1.5">
                        SIGAP
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-primary-light text-primary text-[10px] font-bold">
                            Ketua RT
                        </span>
                    </span>
                    <span class="text-[11px] font-medium text-ink-soft truncate max-w-[140px] mt-0.5">{{ $sidebarRtName }}</span>
                </span>
            </a>

            <button
                type="button"
                @click="sidebarCollapsed = !sidebarCollapsed"
                class="hidden lg:inline-flex items-center justify-center w-9 h-9 rounded-full text-ink-soft hover:text-primary hover:bg-primary-light/60 transition-colors"
                title="Ciutkan / Perluas Sidebar"
                aria-label="Ciutkan Sidebar"
            >
                <i data-lucide="panel-left" class="w-4 h-4"></i>
            </button>
        </div>

        {{-- Navigasi Menu Ketua RT --}}
        <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-5">
            @foreach ($menuGroups as $groupLabel => $items)
                <div>
                    <p x-show="!sidebarCollapsed" class="px-3 mb-2 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">
                        {{ $groupLabel }}
                    </p>
                    <div class="space-y-1">
                        @foreach ($items as $menu)
                            <a
                                href="{{ $menu['href'] }}"
                                wire:navigate
                                :class="{{ $menu['match'] }}
                                    ? 'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green font-semibold'
                                    : 'text-ink-soft hover:bg-primary-light/60 hover:text-primary font-medium'"
                                class="group flex items-center justify-between gap-2.5 px-3.5 min-h-[44px] py-2.5 rounded-[12px] text-sm transition-all duration-150"
                            >
                                <span class="flex items-center gap-3 min-w-0">
                                    <i data-lucide="{{ $menu['icon'] }}" class="w-[18px] h-[18px] shrink-0"></i>
                                    <span x-show="!sidebarCollapsed" class="truncate">{{ $menu['label'] }}</span>
                                </span>

                                <span x-show="!sidebarCollapsed" class="flex items-center gap-1.5 shrink-0">
                                    @if (($menu['badge'] ?? 0) > 0)
                                        <span
                                            :class="{{ $menu['match'] }}
                                                ? 'bg-white/20 text-white'
                                                : 'bg-primary-light text-primary'"
                                            class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums"
                                        >
                                            {{ $menu['badge'] }}
                                        </span>
                                    @endif
                                    <span
                                        x-show="{{ $menu['match'] }}"
                                        x-cloak
                                        class="w-2 h-2 rounded-full bg-secondary ring-2 ring-secondary/40 shrink-0"
                                    ></span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        {{-- Footer Sidebar --}}
        <div class="p-3.5 border-t border-primary/[0.06]">
            <a
                href="{{ route('home') }}"
                class="flex items-center gap-3 px-3.5 min-h-[44px] py-2.5 rounded-[12px] text-sm font-medium text-ink-soft hover:bg-primary-light/60 hover:text-primary transition-colors"
            >
                <i data-lucide="globe" class="w-[18px] h-[18px] shrink-0"></i>
                <span x-show="!sidebarCollapsed" class="truncate">Portal Publik Desa</span>
            </a>
        </div>
    </aside>
</div>
@endpersist
