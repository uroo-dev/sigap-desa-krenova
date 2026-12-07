<div class="no-scrollbar inline-flex items-center overflow-x-auto max-w-full p-1 rounded-full bg-white/80 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
    @php
        $suratTabs = [
            [
                'label' => 'Katalog Surat',
                'href' => route('masyarakat.surat.index'),
                'active' => request()->routeIs('masyarakat.surat.*'),
                'icon' => 'file-text',
            ],
            [
                'label' => 'Status Pengajuan',
                'href' => route('masyarakat.pengajuan.index'),
                'active' => request()->routeIs('masyarakat.pengajuan.*'),
                'icon' => 'clipboard-check',
            ],
            [
                'label' => 'Arsip Surat',
                'href' => route('masyarakat.arsip.index'),
                'active' => request()->routeIs('masyarakat.arsip.*'),
                'icon' => 'archive',
            ],
        ];
    @endphp

    @foreach ($suratTabs as $tab)
        <a
            href="{{ $tab['href'] }}"
            wire:navigate
            @class([
                'inline-flex items-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-1.5 sm:py-2 rounded-full text-[11.5px] sm:text-xs font-semibold whitespace-nowrap shrink-0 transition-all focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $tab['active'],
                'text-ink-soft hover:text-primary hover:bg-primary-light/60' => ! $tab['active'],
            ])
        >
            <i data-lucide="{{ $tab['icon'] }}" class="w-3.5 h-3.5 shrink-0"></i>
            <span>{{ $tab['label'] }}</span>
        </a>
    @endforeach
</div>
