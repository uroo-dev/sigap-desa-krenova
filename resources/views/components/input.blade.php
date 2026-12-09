@props([
    'label' => null,
    'name',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'helper' => null,
    'toggleable' => false,
    'autocomplete' => null,
    'placeholder' => null,
])

@php
    $dotName = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $padClass = $toggleable ? 'pl-5 pr-12' : 'px-5';
    $id = 'fi-'.md5($name.uniqid('', true));
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="mb-2 block text-xs font-semibold text-ink">
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $toggleable ? 'password' : $type }}"
            value="{{ old($dotName, $value) }}"
            @if ($required) required @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            {{ $attributes->merge([
                'class' => 'w-full h-11 sm:h-10 rounded-full bg-white/90 text-base sm:text-sm text-ink placeholder-ink-muted ring-1 focus:outline-none focus:ring-2 focus:ring-primary/30 transition-all '.$padClass.' '
                    .($errors->has($dotName) ? 'ring-danger/50' : 'ring-primary/[0.12]'),
            ]) }}
        >

        @if ($toggleable)
            <button
                type="button"
                onclick="const inp=this.parentElement.querySelector('input'); inp.type = inp.type === 'password' ? 'text' : 'password'; this.querySelector('.ic-eye-show').classList.toggle('hidden'); this.querySelector('.ic-eye-hide').classList.toggle('hidden');"
                class="absolute right-3.5 top-1/2 -translate-y-1/2 rounded-full p-1 text-ink-muted transition-colors hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                aria-label="Tampilkan / sembunyikan kata sandi"
            >
                <i data-lucide="eye" class="ic-eye-show h-[18px] w-[18px]"></i>
                <i data-lucide="eye-off" class="ic-eye-hide h-[18px] w-[18px] hidden"></i>
            </button>
        @endif
    </div>

    @if ($helper)
        <p class="mt-2 text-xs text-ink-soft">{{ $helper }}</p>
    @endif

    @error($dotName)
        <p class="mt-2 text-xs font-medium text-danger">{{ $message }}</p>
    @enderror
</div>
