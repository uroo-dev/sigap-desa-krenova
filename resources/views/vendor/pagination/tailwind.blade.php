@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        {{-- Tampilan Ringkas Mobile --}}
        <div class="flex items-center justify-between gap-2 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full text-xs font-semibold text-ink-muted bg-primary-softer/70 ring-1 ring-primary/[0.08] cursor-not-allowed">
                    <span>&larr; Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full text-xs font-semibold text-primary bg-white ring-1 ring-primary/15 shadow-soft hover:bg-primary-light/70 active:scale-[0.98] transition">
                    <span>&larr; Sebelumnya</span>
                </a>
            @endif

            <span class="text-xs font-semibold text-ink-soft tabular-nums">
                Hal {{ $paginator->currentPage() }}{{ method_exists($paginator, 'lastPage') ? ' / '.$paginator->lastPage() : '' }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full text-xs font-semibold text-primary bg-white ring-1 ring-primary/15 shadow-soft hover:bg-primary-light/70 active:scale-[0.98] transition">
                    <span>Berikutnya &rarr;</span>
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full text-xs font-semibold text-ink-muted bg-primary-softer/70 ring-1 ring-primary/[0.08] cursor-not-allowed">
                    <span>Berikutnya &rarr;</span>
                </span>
            @endif
        </div>

        {{-- Info Jumlah Data Desktop --}}
        <div class="hidden sm:block">
            <p class="text-xs text-ink-soft leading-5 tabular-nums">
                Menampilkan
                @if ($paginator->firstItem())
                    <span class="font-bold text-ink">{{ $paginator->firstItem() }}</span>
                    –
                    <span class="font-bold text-ink">{{ $paginator->lastItem() }}</span>
                @else
                    <span class="font-bold text-ink">{{ $paginator->count() }}</span>
                @endif
                dari
                <span class="font-bold text-primary">{{ $paginator->total() }}</span>
                data
            </p>
        </div>

        {{-- Tombol Nomor Halaman Desktop --}}
        <div class="hidden sm:flex items-center gap-1.5" role="group" aria-label="Nomor Halaman">
            {{-- Sebelumnya --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Halaman sebelumnya" class="inline-flex items-center justify-center w-9 h-9 rounded-xl text-ink-muted bg-primary-softer/70 ring-1 ring-primary/[0.08] cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="inline-flex items-center justify-center w-9 h-9 rounded-xl text-ink-soft bg-white ring-1 ring-primary/[0.12] shadow-soft hover:bg-primary-light/70 hover:text-primary hover:ring-primary/25 focus:outline-none focus:ring-2 focus:ring-primary/35 active:scale-95 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                </a>
            @endif

            {{-- Elemen Halaman --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span aria-disabled="true" class="inline-flex items-center justify-center w-9 h-9 text-xs font-semibold text-ink-muted select-none">
                        {{ $element }}
                    </span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex items-center justify-center min-w-9 h-9 px-3 rounded-xl text-xs font-bold text-white bg-gradient-to-br from-primary to-primary-mid shadow-green tabular-nums cursor-default">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" aria-label="Halaman {{ $page }}" class="inline-flex items-center justify-center min-w-9 h-9 px-3 rounded-xl text-xs font-semibold text-ink-soft bg-white ring-1 ring-primary/[0.1] hover:bg-primary-light/70 hover:text-primary hover:ring-primary/25 focus:outline-none focus:ring-2 focus:ring-primary/35 active:scale-95 transition tabular-nums">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Berikutnya --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="inline-flex items-center justify-center w-9 h-9 rounded-xl text-ink-soft bg-white ring-1 ring-primary/[0.12] shadow-soft hover:bg-primary-light/70 hover:text-primary hover:ring-primary/25 focus:outline-none focus:ring-2 focus:ring-primary/35 active:scale-95 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            @else
                <span aria-disabled="true" aria-label="Halaman berikutnya" class="inline-flex items-center justify-center w-9 h-9 rounded-xl text-ink-muted bg-primary-softer/70 ring-1 ring-primary/[0.08] cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
