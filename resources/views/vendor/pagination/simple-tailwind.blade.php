@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman" class="flex items-center justify-between gap-2">
        @if ($paginator->onFirstPage())
            <span class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs font-semibold text-ink-muted bg-primary-softer/70 ring-1 ring-primary/[0.08] cursor-not-allowed">
                <span>&larr; Sebelumnya</span>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs font-semibold text-primary bg-white ring-1 ring-primary/15 shadow-soft hover:bg-primary-light/70 active:scale-[0.98] transition">
                <span>&larr; Sebelumnya</span>
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs font-semibold text-primary bg-white ring-1 ring-primary/15 shadow-soft hover:bg-primary-light/70 active:scale-[0.98] transition">
                <span>Berikutnya &rarr;</span>
            </a>
        @else
            <span class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full text-xs font-semibold text-ink-muted bg-primary-softer/70 ring-1 ring-primary/[0.08] cursor-not-allowed">
                <span>Berikutnya &rarr;</span>
            </span>
        @endif
    </nav>
@endif
