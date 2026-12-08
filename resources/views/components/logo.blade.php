@props([
    'variant' => 'primary', // primary | icon | monochrome
    'size' => 'md',         // sm | md | lg
    'inverted' => false,
    'showTagline' => false,
])

@php
    $iconSizes = [
        'sm' => 'w-8 h-8 rounded-[10px]',
        'md' => 'w-9 h-9 rounded-[11px]',
        'lg' => 'w-12 h-12 rounded-[14px]',
    ];
    $textSizes = [
        'sm' => 'text-base',
        'md' => 'text-lg',
        'lg' => 'text-2xl',
    ];
    $iconClass = $iconSizes[$size] ?? $iconSizes['md'];
    $textClass = $textSizes[$size] ?? $textSizes['md'];

    $wordmarkColor = $inverted ? 'text-white' : 'text-ink';
    $taglineColor = $inverted ? 'text-white/80' : 'text-ink-soft';
    $frameRing = $inverted ? 'bg-white/95 ring-1 ring-white/40 shadow-sm' : 'bg-white ring-1 ring-primary/15 shadow-xs';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 select-none']) }}>
    <img
        src="{{ asset('images/logo/sigap.png') }}"
        alt="Logo SIGAP"
        class="{{ $iconClass }} {{ $frameRing }} shrink-0 object-contain p-0.5"
    >

    @if ($variant !== 'icon')
        <span class="nav-logo-label flex flex-col leading-none">
            <span class="font-heading font-extrabold tracking-tightest {{ $textClass }} {{ $wordmarkColor }}">
                SIGAP
            </span>
            @if ($showTagline)
                <span class="text-[11px] font-medium mt-0.5 {{ $taglineColor }}">
                    Desa Terhubung, Masyarakat Terlayani.
                </span>
            @endif
        </span>
    @endif
</span>
