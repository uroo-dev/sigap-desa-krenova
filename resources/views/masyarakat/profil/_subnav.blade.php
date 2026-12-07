<div class="overflow-x-auto">
    <div class="inline-flex min-w-full sm:min-w-0 items-center gap-1 rounded-full bg-white/70 p-1 ring-1 ring-primary/[0.06] backdrop-blur">
        @php
            $profilTabs = [
                [
                    'label' => 'Data Pribadi',
                    'href' => route('masyarakat.profil.index'),
                    'active' => request()->routeIs('masyarakat.profil.index'),
                    'icon' => 'user-round',
                ],
                [
                    'label' => 'Keluarga',
                    'href' => route('masyarakat.profil.keluarga'),
                    'active' => request()->routeIs('masyarakat.profil.keluarga*'),
                    'icon' => 'users',
                ],
                [
                    'label' => 'Alamat & RT',
                    'href' => route('masyarakat.profil.alamat'),
                    'active' => request()->routeIs('masyarakat.profil.alamat*'),
                    'icon' => 'map-pin',
                ],
                [
                    'label' => 'Keamanan',
                    'href' => route('masyarakat.profil.password'),
                    'active' => request()->routeIs('masyarakat.profil.password*'),
                    'icon' => 'lock',
                ],
                [
                    'label' => 'Tanda Tangan',
                    'href' => route('masyarakat.profil.ttd'),
                    'active' => request()->routeIs('masyarakat.profil.ttd*'),
                    'icon' => 'pen-tool',
                ],
                [
                    'label' => 'Aktivitas',
                    'href' => route('masyarakat.profil.aktivitas'),
                    'active' => request()->routeIs('masyarakat.profil.aktivitas*'),
                    'icon' => 'history',
                ],
            ];
        @endphp

        @foreach ($profilTabs as $tab)
            <a
                href="{{ $tab['href'] }}"
                wire:navigate
                @class([
                    'flex items-center gap-2 whitespace-nowrap rounded-full px-3 py-2 text-[12px] font-semibold transition sm:px-4 sm:text-[13px] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                    'bg-gradient-to-b from-primary-mid to-primary text-white shadow-button' => $tab['active'],
                    'text-ink-soft hover:bg-primary-light/60 hover:text-primary' => ! $tab['active'],
                ])
            >
                <i data-lucide="{{ $tab['icon'] }}" class="h-3.5 w-3.5 shrink-0"></i>
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </div>
</div>
