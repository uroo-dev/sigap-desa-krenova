@props([
    'label' => null,
    'name',
    'required' => false,
    'helper' => null,
    'searchable' => true,
])

@php
    $dotName = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
@endphp

<div
    x-data="{
        open: false,
        query: '',
        options: [],
        selectedValue: '',
        selectedLabel: 'Pilih...',
        syncFromSelect() {
            const sel = this.$refs.nativeSelect;
            if (!sel) return;
            this.options = Array.from(sel.options).map((o) => ({
                value: o.value,
                label: o.text.trim(),
                disabled: o.disabled,
            }));
            this.selectedValue = sel.value;
            const match = this.options.find((o) => o.value === sel.value);
            this.selectedLabel = match ? match.label : (this.options[0]?.label ?? 'Pilih...');
        },
        choose(opt) {
            if (opt.disabled) return;
            const sel = this.$refs.nativeSelect;
            sel.value = opt.value;
            this.selectedValue = opt.value;
            this.selectedLabel = opt.label;
            this.open = false;
            this.query = '';
            sel.dispatchEvent(new Event('change', { bubbles: true }));
            sel.dispatchEvent(new Event('input', { bubbles: true }));
        },
        get filteredOptions() {
            const q = this.query.trim().toLowerCase();
            if (!q) return this.options;
            return this.options.filter((o) => o.label.toLowerCase().includes(q));
        }
    }"
    x-init="$nextTick(() => syncFromSelect())"
    @click.outside="open = false"
    class="relative"
>
    @if ($label)
        <label for="{{ $name }}" class="block text-xs font-semibold text-ink mb-1.5">
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    {{-- Native select tetap aktif untuk submit form, validasi required & sinkronisasi otomatis --}}
    <select
        x-ref="nativeSelect"
        id="{{ $name }}"
        name="{{ $name }}"
        @if ($required) required @endif
        @change="syncFromSelect()"
        {{ $attributes->merge([
            'class' => $searchable
                ? 'sr-only'
                : 'w-full h-10 px-4 rounded-full bg-white/90 text-sm text-ink ring-1 focus:outline-none focus:ring-2 focus:ring-primary/30 transition-all '
                    .($errors->has($dotName) ? 'ring-danger/50' : 'ring-primary/[0.12]'),
        ]) }}
    >
        {{ $slot }}
    </select>

    @if ($searchable)
        <button
            type="button"
            @click="open = !open; if (open) { syncFromSelect(); $nextTick(() => $refs.searchInput?.focus()); }"
            class="w-full h-10 px-4 rounded-full bg-white/90 text-sm text-ink ring-1 focus:outline-none focus:ring-2 focus:ring-primary/30 transition-all flex items-center justify-between gap-2 text-left cursor-pointer {{ $errors->has($dotName) ? 'ring-danger/50' : 'ring-primary/[0.12]' }}"
        >
            <span x-text="selectedLabel" class="truncate"></span>
            <svg class="w-4 h-4 text-ink-muted shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
            </svg>
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition.opacity.duration.120ms
            class="absolute left-0 right-0 mt-1.5 z-50 rounded-2xl bg-white shadow-lift ring-1 ring-primary/15 overflow-hidden"
        >
            <div class="p-2 border-b border-primary/[0.08] bg-primary-softer/40">
                <input
                    x-ref="searchInput"
                    type="search"
                    x-model="query"
                    @keydown.escape.stop="open = false"
                    placeholder="Ketik untuk mencari..."
                    class="w-full h-8 px-3 rounded-full bg-white ring-1 ring-primary/15 text-xs text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
            </div>
            <div class="max-h-56 overflow-y-auto py-1">
                <template x-for="opt in filteredOptions" :key="opt.value + '-' + opt.label">
                    <button
                        type="button"
                        @click="choose(opt)"
                        :disabled="opt.disabled"
                        :class="selectedValue === opt.value ? 'bg-primary-light/80 text-primary font-semibold' : 'text-ink hover:bg-primary-softer'"
                        class="w-full px-3.5 py-2 text-left text-xs transition-colors flex items-center justify-between gap-2 cursor-pointer"
                    >
                        <span x-text="opt.label" class="truncate"></span>
                        <span x-show="selectedValue === opt.value" class="text-primary font-bold">✓</span>
                    </button>
                </template>
                <div x-show="filteredOptions.length === 0" class="px-3.5 py-3 text-xs text-ink-soft text-center">
                    Pilihan tidak ditemukan.
                </div>
            </div>
        </div>
    @endif

    @if ($helper)
        <p class="mt-1.5 text-xs text-ink-soft">{{ $helper }}</p>
    @endif

    @error($dotName)
        <p class="mt-1.5 text-xs text-danger font-medium">{{ $message }}</p>
    @enderror
</div>
