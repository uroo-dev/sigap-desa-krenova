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
        <nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            {{-- Tampilan Ringkas Mobile --}}
            <div class="flex items-center justify-between gap-2 sm:hidden">
                <span>
                    @if ($paginator->onFirstPage())
                        <span class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full text-xs font-semibold text-ink-muted bg-primary-softer/70 ring-1 ring-primary/[0.08] cursor-not-allowed">
                            <span>&larr; Sebelumnya</span>
                        </span>
                    @else
                        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.before" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full text-xs font-semibold text-primary bg-white ring-1 ring-primary/15 shadow-soft hover:bg-primary-light/70 active:scale-[0.98] transition cursor-pointer">
                            <span>&larr; Sebelumnya</span>
                        </button>
                    @endif
                </span>

                <span class="text-xs font-semibold text-ink-soft tabular-nums">
                    Hal {{ $paginator->currentPage() }}{{ method_exists($paginator, 'lastPage') ? ' / '.$paginator->lastPage() : '' }}
                </span>

                <span>
                    @if ($paginator->hasMorePages())
                        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.before" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full text-xs font-semibold text-primary bg-white ring-1 ring-primary/15 shadow-soft hover:bg-primary-light/70 active:scale-[0.98] transition cursor-pointer">
                            <span>Berikutnya &rarr;</span>
                        </button>
                    @else
                        <span class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full text-xs font-semibold text-ink-muted bg-primary-softer/70 ring-1 ring-primary/[0.08] cursor-not-allowed">
                            <span>Berikutnya &rarr;</span>
                        </span>
                    @endif
                </span>
            </div>

            {{-- Info Jumlah Data Desktop --}}
            <div class="hidden sm:block">
                <p class="text-xs text-ink-soft leading-5 tabular-nums">
                    Menampilkan
                    <span class="font-bold text-ink">{{ $paginator->firstItem() }}</span>
                    –
                    <span class="font-bold text-ink">{{ $paginator->lastItem() }}</span>
                    dari
                    <span class="font-bold text-primary">{{ $paginator->total() }}</span>
                    data
                </p>
            </div>

            {{-- Tombol Nomor Halaman Desktop --}}
            <div class="hidden sm:flex items-center gap-1.5" role="group" aria-label="Nomor Halaman">
                <span>
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="Halaman sebelumnya" class="inline-flex items-center justify-center w-9 h-9 rounded-xl text-ink-muted bg-primary-softer/70 ring-1 ring-primary/[0.08] cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                        </span>
                    @else
                        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after" aria-label="Halaman sebelumnya" class="inline-flex items-center justify-center w-9 h-9 rounded-xl text-ink-soft bg-white ring-1 ring-primary/[0.12] shadow-soft hover:bg-primary-light/70 hover:text-primary hover:ring-primary/25 focus:outline-none focus:ring-2 focus:ring-primary/35 active:scale-95 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                        </button>
                    @endif
                </span>

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-disabled="true" class="inline-flex items-center justify-center w-9 h-9 text-xs font-semibold text-ink-muted select-none">
                            {{ $element }}
                        </span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            <span wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page" class="inline-flex items-center justify-center min-w-9 h-9 px-3 rounded-xl text-xs font-bold text-white bg-gradient-to-br from-primary to-primary-mid shadow-green tabular-nums cursor-default">
                                        {{ $page }}
                                    </span>
                                @else
                                    <button type="button" wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" aria-label="Halaman {{ $page }}" class="inline-flex items-center justify-center min-w-9 h-9 px-3 rounded-xl text-xs font-semibold text-ink-soft bg-white ring-1 ring-primary/[0.1] hover:bg-primary-light/70 hover:text-primary hover:ring-primary/25 focus:outline-none focus:ring-2 focus:ring-primary/35 active:scale-95 transition tabular-nums cursor-pointer">
                                        {{ $page }}
                                    </button>
                                @endif
                            </span>
                        @endforeach
                    @endif
                @endforeach

                <span>
                    @if ($paginator->hasMorePages())
                        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after" aria-label="Halaman berikutnya" class="inline-flex items-center justify-center w-9 h-9 rounded-xl text-ink-soft bg-white ring-1 ring-primary/[0.12] shadow-soft hover:bg-primary-light/70 hover:text-primary hover:ring-primary/25 focus:outline-none focus:ring-2 focus:ring-primary/35 active:scale-95 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    @else
                        <span aria-disabled="true" aria-label="Halaman berikutnya" class="inline-flex items-center justify-center w-9 h-9 rounded-xl text-ink-muted bg-primary-softer/70 ring-1 ring-primary/[0.08] cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                            </svg>
                        </span>
                    @endif
                </span>
            </div>
        </nav>
    @endif
</div>
