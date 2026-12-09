@props([
    'laporan',
    'action',
    'title' => 'Peringkat Prioritas Penanganan',
    'subtitle' => 'Otomatis ditentukan dari jenis laporan, dapat diperingkatkan oleh petugas',
])

@php
    use App\Enums\PrioritasLaporan;

    $currentPrioritas = old('prioritas', $laporan->prioritasEnum()->value);
    $currentPeringkat = old('peringkat_prioritas', $laporan->peringkat_prioritas);
@endphp

<x-card :title="$title" :subtitle="$subtitle">
    <form method="POST" action="{{ $action }}" class="space-y-3.5">
        @csrf

        <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] text-xs">
            <span class="text-ink-soft">Status Prioritas Saat Ini</span>
            <x-badge :tone="$laporan->prioritasEnum()->tone()">
                {{ $laporan->prioritasBadgeLabel() }}
            </x-badge>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-7">
                <label class="block text-xs font-semibold text-ink mb-1.5">Tingkat Prioritas <span class="text-danger">*</span></label>
                <select
                    name="prioritas"
                    required
                    class="w-full h-11 px-3.5 rounded-xl bg-white ring-1 ring-primary/[0.15] text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
                    @foreach (PrioritasLaporan::orderedCases() as $prio)
                        <option value="{{ $prio->value }}" @selected($currentPrioritas === $prio->value)>
                            {{ $prio->rankOptionLabel() }}
                        </option>
                    @endforeach
                </select>
                @error('prioritas') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-5">
                <label class="block text-xs font-semibold text-ink mb-1.5">Peringkat Urutan (1–99)</label>
                <input
                    type="number"
                    name="peringkat_prioritas"
                    min="1"
                    max="99"
                    value="{{ $currentPeringkat }}"
                    placeholder="Opsional, mis. 1"
                    class="w-full h-11 px-3.5 rounded-xl bg-white ring-1 ring-primary/[0.15] text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30 tabular-nums"
                >
                @error('peringkat_prioritas') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
        </div>

        <x-button type="submit" variant="secondary" size="sm" icon="arrow-up-down" class="w-full">
            Simpan Peringkat Prioritas
        </x-button>
    </form>
</x-card>
