@props([
    'activities',
    'emptyDescription' => 'Aktivitas Anda pada sistem SIGAP akan tercatat di sini.',
])

<div class="fade-in">
    <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
        <div class="flex items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                <i data-lucide="history" class="h-4 w-4"></i>
            </div>
            <div>
                <h3 class="font-heading text-[15px] font-bold text-ink">Aktivitas Terbaru</h3>
                <p class="text-[11px] text-ink-soft tabular-nums">{{ $activities->count() }} aktivitas terbaru tercatat pada akun Anda</p>
            </div>
        </div>

        <div class="p-5">
            @if ($activities->isEmpty())
                <x-empty-state
                    icon="history"
                    title="Belum Ada Aktivitas"
                    :description="$emptyDescription"
                />
            @else
                <div class="relative space-y-5 before:absolute before:left-[15px] before:top-2 before:bottom-2 before:w-px before:bg-primary/10">
                    @foreach ($activities as $act)
                        <div class="relative flex gap-3">
                            <div class="relative z-10 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-primary-mid to-primary-dark text-white ring-4 ring-white">
                                <i data-lucide="check" class="h-3.5 w-3.5"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-[13px] font-semibold text-ink">{{ $act->description }}</p>
                                <p class="mt-1 text-[10.5px] text-ink-muted flex items-center gap-1 tabular-nums">
                                    <i data-lucide="clock" class="h-3 w-3"></i>
                                    {{ $act->created_at?->diffForHumans() }} &bull; {{ $act->created_at?->format('d M Y H:i') }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
