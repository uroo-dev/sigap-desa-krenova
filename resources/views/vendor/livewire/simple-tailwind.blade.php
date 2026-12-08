@php
if (! isset($scrollTo)) {
    $scrollTo = 'body';
}

$scrollIntoViewJsSnippet = ($scrollTo !== false)
    ? <<<JS
       (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView({ behavior: 'smooth', block: 'start' })
    JS
    : '';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Navigasi Halaman" class="flex items-center justify-between gap-2">
            <span>
                @if ($paginator->onFirstPage())
                    <span class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs font-semibold text-ink-muted bg-primary-softer/70 ring-1 ring-primary/[0.08] cursor-not-allowed">
                        <span>&larr; Sebelumnya</span>
                    </span>
                @else
                    @if(method_exists($paginator,'getCursorName'))
                        @php($previousCursor = $paginator->previousCursor() ?? $paginator->cursor())
                        <button type="button" dusk="previousPage" wire:key="cursor-{{ $paginator->getCursorName() }}-{{ $previousCursor?->encode() }}" wire:click="setPage('{{ $previousCursor?->encode() }}','{{ $paginator->getCursorName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs font-semibold text-primary bg-white ring-1 ring-primary/15 shadow-soft hover:bg-primary-light/70 active:scale-[0.98] transition cursor-pointer">
                            <span>&larr; Sebelumnya</span>
                        </button>
                    @else
                        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs font-semibold text-primary bg-white ring-1 ring-primary/15 shadow-soft hover:bg-primary-light/70 active:scale-[0.98] transition cursor-pointer">
                            <span>&larr; Sebelumnya</span>
                        </button>
                    @endif
                @endif
            </span>

            <span>
                @if ($paginator->hasMorePages())
                    @if(method_exists($paginator,'getCursorName'))
                        @php($nextCursor = $paginator->nextCursor() ?? $paginator->cursor())
                        <button type="button" dusk="nextPage" wire:key="cursor-{{ $paginator->getCursorName() }}-{{ $nextCursor?->encode() }}" wire:click="setPage('{{ $nextCursor?->encode() }}','{{ $paginator->getCursorName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs font-semibold text-primary bg-white ring-1 ring-primary/15 shadow-soft hover:bg-primary-light/70 active:scale-[0.98] transition cursor-pointer">
                            <span>Berikutnya &rarr;</span>
                        </button>
                    @else
                        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs font-semibold text-primary bg-white ring-1 ring-primary/15 shadow-soft hover:bg-primary-light/70 active:scale-[0.98] transition cursor-pointer">
                            <span>Berikutnya &rarr;</span>
                        </button>
                    @endif
                @else
                    <span class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs font-semibold text-ink-muted bg-primary-softer/70 ring-1 ring-primary/[0.08] cursor-not-allowed">
                        <span>Berikutnya &rarr;</span>
                    </span>
                @endif
            </span>
        </nav>
    @endif
</div>
