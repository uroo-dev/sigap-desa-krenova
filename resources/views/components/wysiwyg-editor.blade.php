@props([
    'name' => 'content',
    'id' => null,
    'value' => '',
    'label' => null,
    'placeholder' => 'Mulai mengetik konten di sini...',
    'helper' => null,
    'required' => false,
    'minHeight' => '220px',
    'variant' => 'default',
    'wireModel' => null,
])

@php
    $inputId = $id ?? 'wysiwyg-' . \Illuminate\Support\Str::slug($name, '-') . '-' . \Illuminate\Support\Str::random(4);
    $initialHtml = (string) old($name, $value ?? '');
    $isKop = $variant === 'kop';
@endphp

<div
    x-data="{
        html: @js($initialHtml),
        init() {
            const editor = this.$refs.editor;
            if (editor) {
                editor.innerHTML = this.html || '';
            }
            @if ($wireModel)
                this.$watch('$wire.{{ $wireModel }}', (val) => {
                    if (editor && document.activeElement !== editor && (editor.innerHTML || '') !== (val || '')) {
                        editor.innerHTML = val || '';
                        this.html = val || '';
                    }
                });
            @endif
        },
        sync() {
            if (!this.$refs.editor) return;
            this.html = this.$refs.editor.innerHTML;
            if (this.$refs.textarea) {
                this.$refs.textarea.value = this.html;
            }
            @if ($wireModel)
                if (typeof $wire !== 'undefined') {
                    $wire.set('{{ $wireModel }}', this.html, false);
                }
            @endif
        },
        cmd(command, val = null) {
            this.$refs.editor?.focus();
            document.execCommand(command, false, val);
            this.sync();
        },
        setContent(newHtml) {
            this.html = newHtml || '';
            if (this.$refs.editor) {
                this.$refs.editor.innerHTML = this.html;
            }
            this.sync();
        }
    }"
    x-on:sigap-set-wysiwyg.window="if ($event.detail?.id === '{{ $inputId }}' || $event.detail?.name === '{{ $name }}') setContent($event.detail.html)"
    class="space-y-1.5"
>
    @if ($label)
        <label for="{{ $inputId }}" class="block text-xs font-semibold text-ink">
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif

    <div class="rounded-2xl bg-white ring-1 ring-primary/15 overflow-hidden shadow-soft focus-within:ring-2 focus-within:ring-primary/35 transition">
        {{-- Toolbar Editor --}}
        <div class="flex flex-wrap items-center gap-1 px-3 py-2 bg-primary-softer/85 border-b border-primary/[0.08] text-xs select-none">
            <button type="button" @click="cmd('bold')" title="Tebal (Bold)" class="px-2.5 py-1 rounded-lg font-bold text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">B</button>
            <button type="button" @click="cmd('italic')" title="Miring (Italic)" class="px-2.5 py-1 rounded-lg italic font-serif text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">I</button>
            <button type="button" @click="cmd('underline')" title="Garis Bawah" class="px-2.5 py-1 rounded-lg underline text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">U</button>

            <span class="w-px h-4 bg-primary/15 mx-1"></span>

            <button type="button" @click="cmd('formatBlock', '<h2>')" title="Judul Besar (H2)" class="px-2 py-1 rounded-lg font-bold text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">H2</button>
            <button type="button" @click="cmd('formatBlock', '<h3>')" title="Subjudul (H3)" class="px-2 py-1 rounded-lg font-bold text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">H3</button>
            <button type="button" @click="cmd('formatBlock', '<p>')" title="Paragraf Biasa" class="px-2 py-1 rounded-lg font-medium text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">P</button>

            <span class="w-px h-4 bg-primary/15 mx-1"></span>

            <button type="button" @click="cmd('justifyLeft')" title="Rata Kiri" class="px-2 py-1 rounded-lg text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">Kiri</button>
            <button type="button" @click="cmd('justifyCenter')" title="Rata Tengah" class="px-2 py-1 rounded-lg text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">Tengah</button>
            <button type="button" @click="cmd('justifyRight')" title="Rata Kanan" class="px-2 py-1 rounded-lg text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">Kanan</button>

            @if (! $isKop)
                <span class="w-px h-4 bg-primary/15 mx-1"></span>
                <button type="button" @click="cmd('insertUnorderedList')" title="Daftar Poin" class="px-2 py-1 rounded-lg text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">&bull; List</button>
                <button type="button" @click="cmd('insertOrderedList')" title="Daftar Bernomor" class="px-2 py-1 rounded-lg text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">1. List</button>
                <button type="button" @click="cmd('formatBlock', '<blockquote>')" title="Kutipan" class="px-2 py-1 rounded-lg text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">&ldquo; Kutip</button>
                <button type="button" @click="cmd('insertHorizontalRule')" title="Garis Pemisah" class="px-2 py-1 rounded-lg text-ink hover:bg-primary-light hover:text-primary transition cursor-pointer">&mdash; Garis</button>
            @endif

            <span class="w-px h-4 bg-primary/15 mx-1"></span>
            <button type="button" @click="cmd('removeFormat')" title="Bersihkan Format" class="px-2 py-1 rounded-lg text-ink-soft hover:bg-danger/10 hover:text-danger transition cursor-pointer">Reset Format</button>
        </div>

        {{-- Area Editor Visual --}}
        <div
            x-ref="editor"
            contenteditable="true"
            @input="sync()"
            @blur="sync()"
            style="min-height: {{ $minHeight }}"
            data-placeholder="{{ $placeholder }}"
            class="sigap-prose px-4 py-3.5 text-sm text-ink focus:outline-none {{ $isKop ? 'font-serif bg-amber-50/20 text-center' : '' }}"
        ></div>

        {{-- Input Hidden untuk Submit Form --}}
        <textarea
            id="{{ $inputId }}"
            name="{{ $name }}"
            x-ref="textarea"
            x-model="html"
            @if ($wireModel) wire:model="{{ $wireModel }}" @endif
            @if ($required) required @endif
            class="sr-only"
            tabindex="-1"
            aria-hidden="true"
        >{{ $initialHtml }}</textarea>
    </div>

    @if ($helper)
        <p class="text-[11px] text-ink-soft">{{ $helper }}</p>
    @endif

    @error($name)
        <p class="text-xs text-danger font-medium">{{ $message }}</p>
    @enderror
</div>
