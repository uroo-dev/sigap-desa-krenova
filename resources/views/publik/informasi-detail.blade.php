@extends('layouts.app')

@section('title', $berita->judul.' — Blog Desa SIGAP')

@section('content')
    @php
        $sanitizedBody = app(\App\Services\HtmlSanitizerService::class)->sanitize((string) $berita->isi);
        $plainWords = str_word_count(strip_tags($sanitizedBody));
        $readMinutes = max(1, (int) ceil($plainWords / 180));
    @endphp

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3" data-gsap="fade-up">
            <x-button :href="route('publik.informasi')" variant="outline" size="sm" icon="arrow-left">
                Kembali ke Blog Desa
            </x-button>
            <span class="text-xs text-ink-muted">Estimasi baca {{ $readMinutes }} menit</span>
        </div>

        <x-card data-gsap="fade-up">
            <div class="flex flex-wrap items-center gap-3 mb-4">
                <x-badge tone="primary">{{ ucfirst($berita->tipe) }}</x-badge>
                <span class="text-xs text-ink-soft tabular-nums">
                    Dipublikasikan {{ $berita->published_at?->translatedFormat('d F Y, H:i') }}
                </span>
                @if ($berita->user)
                    <span class="text-xs text-ink-muted">· Oleh <strong class="text-ink">{{ $berita->user->name }}</strong></span>
                @endif
            </div>

            <h1 class="font-heading text-2xl sm:text-[30px] font-extrabold tracking-tightest text-ink leading-tight">
                {{ $berita->judul }}
            </h1>

            @if ($berita->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($berita->foto))
                <div class="mt-5 overflow-hidden rounded-2xl ring-1 ring-primary/[0.06]">
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($berita->foto) }}" alt="{{ $berita->judul }}" class="w-full max-h-[420px] object-cover">
                </div>
            @endif

            @if ($berita->ringkasan)
                <p class="mt-5 text-base text-ink-soft leading-relaxed border-l-4 border-secondary pl-4 italic bg-primary-softer/40 py-2.5 pr-3 rounded-r-xl">
                    {{ $berita->ringkasan }}
                </p>
            @endif

            <div class="sigap-prose mt-6 pt-6 border-t border-primary/[0.06] text-sm sm:text-base text-ink leading-relaxed">
                {!! $sanitizedBody !!}
            </div>
        </x-card>
    </div>
@endsection
