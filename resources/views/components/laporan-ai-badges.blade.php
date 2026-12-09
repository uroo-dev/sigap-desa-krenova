@props([
    'laporan',
    'showSummary' => false,
    'anonymous' => false,
])

@php
    $poin = (int) ($laporan->poin_laporan ?? 1);
    $aiUrgensi = $laporan->ai_urgensi;
    $urgensiTone = match ($aiUrgensi) {
        'darurat', 'tinggi' => 'danger',
        'sedang' => 'warning',
        'rendah' => 'neutral',
        default => 'info',
    };
@endphp

<div class="flex flex-wrap items-center gap-1.5">
    @if ($poin > 1)
        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-warning/15 text-warning ring-1 ring-warning/25 tabular-nums">
            <i data-lucide="users" class="w-3 h-3"></i>
            <span>{{ $poin }} Poin Pelapor</span>
        </span>
    @endif

    @if ($aiUrgensi)
        <x-badge :tone="$urgensiTone">
            <i data-lucide="sparkles" class="w-3 h-3"></i>
            <span>AI: {{ ucfirst($aiUrgensi) }}{{ $laporan->ai_skor_urgensi ? ' ('.$laporan->ai_skor_urgensi.')' : '' }}</span>
        </x-badge>
    @elseif ($laporan->ai_analyzed_at === null && $laporan->status === \App\Enums\LaporanStatus::BARU && $laporan->created_at?->gt(now()->subMinutes(5)))
        <x-badge tone="info">
            <i data-lucide="loader-2" class="w-3 h-3 animate-spin"></i>
            <span>Analisa AI Diproses</span>
        </x-badge>
    @endif

    @if ($laporan->ai_verified === false)
        <x-badge tone="warning">Perlu Cek Visual AI</x-badge>
    @endif
</div>

@if ($showSummary && ($laporan->ai_ringkasan || $poin > 1))
    <div class="mt-3 rounded-2xl bg-primary-softer/75 ring-1 ring-primary/[0.1] p-3.5 text-xs space-y-1.5">
        @if ($laporan->ai_ringkasan)
            <div class="flex items-start gap-2">
                <i data-lucide="sparkles" class="w-4 h-4 text-primary shrink-0 mt-0.5"></i>
                <div>
                    <p class="font-bold text-primary uppercase tracking-[0.06em] text-[10.5px]">
                        Analisa Otomatis Foto &amp; Lokasi (AI)
                    </p>
                    <p class="text-ink mt-0.5 leading-relaxed">{{ $laporan->ai_ringkasan }}</p>
                </div>
            </div>
        @endif

        @if ($poin > 1)
            <div class="flex items-start gap-2 {{ $laporan->ai_ringkasan ? 'pt-2 border-t border-primary/10' : '' }}">
                <i data-lucide="layers" class="w-4 h-4 text-warning shrink-0 mt-0.5"></i>
                <p class="text-ink-soft leading-relaxed">
                    <strong class="text-ink">{{ $poin }} warga melaporkan lokasi serupa.</strong>
                    {{ $anonymous
                        ? 'Pengaduan digabung dalam satu tiket terpadu sehingga semua pelapor otomatis menerima pembaruan status saat ditangani.'
                        : 'Laporan digabungkan dalam satu tiket agar penanganan cukup satu kali dan seluruh pelapor otomatis menerima pembaruan.' }}
                </p>
            </div>
        @endif
    </div>
@endif
