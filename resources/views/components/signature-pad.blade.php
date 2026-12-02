@props([
    'name' => 'ttd_data',
    'id' => null,
    'label' => 'Buat Tanda Tangan Langsung di Layar',
    'hint' => 'Goreskan tanda tangan menggunakan mouse, stylus, atau jari Anda langsung pada kanvas.',
    'existingUrl' => null,
    'hapusName' => null,
    'wireModel' => null,
    'heightClass' => 'h-48 sm:h-52',
])

@php
    $padId = $id ?: 'sigap-pad-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6));
    $initialValue = old($name, '');
@endphp

<div
    data-sigap-signature-pad
    data-pad-id="{{ $padId }}"
    data-wire-model="{{ $wireModel ?? '' }}"
    class="space-y-3"
>
    @if ($existingUrl)
        <div class="p-3.5 rounded-2xl bg-primary-softer/80 ring-1 ring-primary/[0.08] flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3.5">
                <img src="{{ $existingUrl }}" alt="Tanda Tangan Tersimpan" class="h-16 max-w-[180px] bg-white rounded-xl p-1.5 ring-1 ring-primary/15 object-contain">
                <div>
                    <p class="text-xs font-semibold text-ink">Tanda tangan tersimpan aktif</p>
                    <p class="text-[11px] text-ink-soft">Goreskan tanda tangan baru di kanvas bawah untuk menggantinya.</p>
                </div>
            </div>

            @if ($hapusName)
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-danger cursor-pointer min-h-[36px]">
                    <input type="checkbox" name="{{ $hapusName }}" value="1" class="rounded border-danger/30 text-danger">
                    <span>Hapus tanda tangan</span>
                </label>
            @endif
        </div>
    @endif

    <div class="rounded-2xl bg-white ring-1 ring-primary/[0.12] shadow-soft overflow-hidden">
        {{-- Toolbar Kanvas TTD --}}
        <div class="px-3.5 py-2.5 bg-primary-softer/60 border-b border-primary/[0.06] flex flex-wrap items-center justify-between gap-2">
            <div>
                <p class="text-xs font-semibold text-ink">{{ $label }}</p>
                <p class="text-[11px] text-ink-muted">{{ $hint }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <div class="inline-flex items-center gap-1.5 rounded-full bg-white ring-1 ring-primary/15 px-2.5 py-1">
                    <button
                        type="button"
                        data-pad-color="#0F172A"
                        class="w-4 h-4 rounded-full bg-slate-900 ring-2 ring-primary ring-offset-1 cursor-pointer"
                        title="Tinta Hitam"
                        aria-label="Pilih tinta hitam"
                    ></button>
                    <button
                        type="button"
                        data-pad-color="#1D4ED8"
                        class="w-4 h-4 rounded-full bg-blue-700 cursor-pointer"
                        title="Tinta Biru"
                        aria-label="Pilih tinta biru"
                    ></button>
                </div>

                <select
                    data-pad-width
                    aria-label="Ketebalan goresan"
                    class="h-8 px-2.5 rounded-full bg-white ring-1 ring-primary/15 text-[11px] font-semibold text-ink"
                >
                    <option value="1.8">Tipis</option>
                    <option value="2.6" selected>Sedang</option>
                    <option value="3.8">Tebal</option>
                </select>

                <button
                    type="button"
                    data-pad-undo
                    disabled
                    class="h-8 px-3 rounded-full bg-white ring-1 ring-primary/15 text-[11px] font-semibold text-ink hover:bg-primary-light/60 disabled:opacity-40 cursor-pointer inline-flex items-center gap-1"
                >
                    <i data-lucide="undo-2" class="w-3.5 h-3.5"></i>
                    Undo
                </button>

                <button
                    type="button"
                    data-pad-clear
                    class="h-8 px-3 rounded-full bg-danger/10 text-danger text-[11px] font-semibold hover:bg-danger/20 cursor-pointer inline-flex items-center gap-1"
                >
                    <i data-lucide="eraser" class="w-3.5 h-3.5"></i>
                    Bersihkan
                </button>
            </div>
        </div>

        {{-- Area Kanvas Menggambar --}}
        <div class="relative bg-[radial-gradient(#cbd5e1_1px,transparent_1px)] [background-size:16px_16px] bg-white">
            <canvas
                id="{{ $padId }}"
                data-pad-canvas
                style="touch-action: none;"
                class="block w-full {{ $heightClass }} cursor-crosshair"
            ></canvas>

            <div
                data-pad-placeholder
                class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-ink-muted/70 px-4 text-center"
            >
                <i data-lucide="pen-tool" class="w-5 h-5 mb-1 text-primary/40"></i>
                <span class="text-xs font-medium">Goreskan tanda tangan langsung di area ini</span>
            </div>

            <div class="pointer-events-none absolute inset-x-8 bottom-6 border-b border-dashed border-primary/20"></div>
        </div>

        <div class="px-3.5 py-2 bg-primary-softer/40 border-t border-primary/[0.06] flex items-center justify-between text-[11px]">
            <span data-pad-status class="text-ink-muted">Belum ada goresan baru pada kanvas</span>
            <span class="font-mono text-ink-muted">Canvas PNG</span>
        </div>
    </div>

    <input type="hidden" data-pad-input name="{{ $name }}" value="{{ is_string($initialValue) ? $initialValue : '' }}">
</div>

@once
    @push('scripts')
        <script>
            (function () {
                function initAllSignaturePads() {
                    document.querySelectorAll('[data-sigap-signature-pad]').forEach((root) => {
                        if (root.dataset.padInitialized === '1') {
                            root._padInstance?.resize();
                            return;
                        }
                        root.dataset.padInitialized = '1';

                        const canvas = root.querySelector('[data-pad-canvas]');
                        const hiddenInput = root.querySelector('[data-pad-input]');
                        const placeholder = root.querySelector('[data-pad-placeholder]');
                        const statusEl = root.querySelector('[data-pad-status]');
                        const undoBtn = root.querySelector('[data-pad-undo]');
                        const clearBtn = root.querySelector('[data-pad-clear]');
                        const widthSelect = root.querySelector('[data-pad-width]');
                        const colorBtns = root.querySelectorAll('[data-pad-color]');
                        const wireModel = root.dataset.wireModel || '';

                        if (!canvas || !hiddenInput) return;

                        const state = {
                            color: '#0F172A',
                            lineWidth: 2.6,
                            strokes: [],
                            currentStroke: null,
                            drawing: false,
                        };

                        const getPoint = (e) => {
                            const rect = canvas.getBoundingClientRect();
                            return { x: e.clientX - rect.left, y: e.clientY - rect.top };
                        };

                        const drawSegment = (stroke, from, to) => {
                            const ctx = canvas.getContext('2d');
                            ctx.strokeStyle = stroke.color;
                            ctx.lineWidth = stroke.width;
                            ctx.lineCap = 'round';
                            ctx.lineJoin = 'round';
                            ctx.beginPath();
                            ctx.moveTo(from.x, from.y);
                            ctx.lineTo(to.x, to.y);
                            ctx.stroke();
                        };

                        const redraw = () => {
                            const ctx = canvas.getContext('2d');
                            ctx.clearRect(0, 0, canvas.width, canvas.height);
                            state.strokes.forEach((stroke) => {
                                if (!stroke.points || stroke.points.length === 0) return;
                                ctx.strokeStyle = stroke.color;
                                ctx.lineWidth = stroke.width;
                                ctx.lineCap = 'round';
                                ctx.lineJoin = 'round';
                                ctx.beginPath();
                                ctx.moveTo(stroke.points[0].x, stroke.points[0].y);
                                for (let i = 1; i < stroke.points.length; i++) {
                                    ctx.lineTo(stroke.points[i].x, stroke.points[i].y);
                                }
                                ctx.stroke();
                            });
                        };

                        const updateUi = (dataUrl) => {
                            const has = Boolean(dataUrl);
                            placeholder?.classList.toggle('hidden', has);
                            if (undoBtn) undoBtn.disabled = state.strokes.length === 0;
                            if (statusEl) {
                                statusEl.textContent = has
                                    ? 'Tanda tangan baru siap disimpan (PNG transparan)'
                                    : 'Belum ada goresan baru pada kanvas';
                                statusEl.className = has ? 'text-primary font-semibold' : 'text-ink-muted';
                            }
                        };

                        const emitValue = (dataUrl) => {
                            hiddenInput.value = dataUrl;
                            hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
                            hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));

                            if (wireModel && window.Livewire) {
                                const wireRoot = root.closest('[wire\\:id]');
                                if (wireRoot) {
                                    const comp = window.Livewire.find(wireRoot.getAttribute('wire:id'));
                                    comp?.set(wireModel, dataUrl);
                                }
                            }
                            updateUi(dataUrl);
                        };

                        const resize = () => {
                            const rect = canvas.getBoundingClientRect();
                            const width = Math.max(rect.width || 480, 300);
                            const height = Math.max(rect.height || 190, 160);
                            const dpr = Math.min(window.devicePixelRatio || 1, 2);

                            canvas.width = Math.round(width * dpr);
                            canvas.height = Math.round(height * dpr);
                            const ctx = canvas.getContext('2d');
                            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                            redraw();
                        };

                        canvas.addEventListener('pointerdown', (e) => {
                            e.preventDefault();
                            canvas.setPointerCapture?.(e.pointerId);
                            state.drawing = true;
                            const pt = getPoint(e);
                            state.currentStroke = { color: state.color, width: state.lineWidth, points: [pt, pt] };
                            drawSegment(state.currentStroke, pt, pt);
                        });

                        canvas.addEventListener('pointermove', (e) => {
                            if (!state.drawing || !state.currentStroke) return;
                            e.preventDefault();
                            const pt = getPoint(e);
                            const prev = state.currentStroke.points[state.currentStroke.points.length - 1];
                            state.currentStroke.points.push(pt);
                            drawSegment(state.currentStroke, prev, pt);
                        });

                        const finishStroke = () => {
                            if (!state.drawing || !state.currentStroke) return;
                            state.drawing = false;
                            state.strokes.push(state.currentStroke);
                            state.currentStroke = null;
                            emitValue(canvas.toDataURL('image/png'));
                        };

                        canvas.addEventListener('pointerup', finishStroke);
                        canvas.addEventListener('pointercancel', finishStroke);

                        undoBtn?.addEventListener('click', () => {
                            if (state.strokes.length === 0) return;
                            state.strokes.pop();
                            redraw();
                            emitValue(state.strokes.length ? canvas.toDataURL('image/png') : '');
                        });

                        clearBtn?.addEventListener('click', () => {
                            state.strokes = [];
                            state.currentStroke = null;
                            state.drawing = false;
                            redraw();
                            emitValue('');
                        });

                        widthSelect?.addEventListener('change', (e) => {
                            state.lineWidth = parseFloat(e.target.value) || 2.6;
                        });

                        colorBtns.forEach((btn) => {
                            btn.addEventListener('click', () => {
                                state.color = btn.dataset.padColor || '#0F172A';
                                colorBtns.forEach((other) => other.classList.remove('ring-2', 'ring-primary', 'ring-offset-1'));
                                btn.classList.add('ring-2', 'ring-primary', 'ring-offset-1');
                            });
                        });

                        root._padInstance = { resize };
                        resize();
                        window.addEventListener('resize', resize);

                        if (hiddenInput.value) {
                            const img = new Image();
                            img.onload = () => {
                                const rect = canvas.getBoundingClientRect();
                                canvas.getContext('2d').drawImage(img, 0, 0, rect.width || canvas.width, rect.height || canvas.height);
                                updateUi(hiddenInput.value);
                            };
                            img.src = hiddenInput.value;
                        } else {
                            updateUi('');
                        }
                    });
                }

                document.addEventListener('DOMContentLoaded', initAllSignaturePads);
                document.addEventListener('livewire:navigated', initAllSignaturePads);
                document.addEventListener('livewire:init', () => {
                    if (window.Livewire) {
                        window.Livewire.hook('morphed', () => setTimeout(initAllSignaturePads, 40));
                    }
                });
            })();
        </script>
    @endpush
@endonce
