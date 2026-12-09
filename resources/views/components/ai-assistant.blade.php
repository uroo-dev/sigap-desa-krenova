@props(['hasMobileBottomNav' => false])

@unless (request()->routeIs('sigap.chat'))
@php
    $clientConfig = app(\App\Services\SigapAssistantService::class)->getClientConfig(auth()->user());
    $mobileBottomClass = $hasMobileBottomNav ? 'bottom-20 lg:bottom-8' : 'bottom-5 sm:bottom-8';
@endphp

<div
    x-data="sigapAiAssistant(@js(array_merge($clientConfig, ['startOpen' => false])))"
    x-init="init()"
    x-on:livewire:navigated.window="restoreGuide()"
    x-on:keydown.escape.window="if (open) open = false"
    class="print:hidden"
>
    {{-- Floating Guide Overlay Stepper (panduan interaktif step-by-step di halaman target) --}}
    <div
        x-show="activeGuide"
        x-cloak
        x-transition
        class="fixed {{ $mobileBottomClass }} right-4 sm:right-8 left-4 sm:left-auto sm:w-[400px] z-40 rounded-2xl bg-white/95 backdrop-blur-xl ring-2 ring-primary/25 shadow-lift p-4 space-y-3"
        role="region"
        aria-label="Panduan langkah demi langkah SIGAP"
    >
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary" x-text="activeGuide ? `Panduan Interaktif · Langkah ${guideStep + 1} dari ${activeGuide.steps.length}` : ''"></p>
                <h4 class="font-heading text-sm font-extrabold text-ink leading-snug" x-text="currentStep()?.title || activeGuide?.title"></h4>
            </div>
            <button
                type="button"
                @click="stopGuide()"
                class="w-7 h-7 rounded-full bg-primary-softer text-ink-soft hover:text-danger inline-flex items-center justify-center shrink-0 cursor-pointer"
                aria-label="Tutup panduan"
                title="Tutup panduan"
            >
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>

        <div class="h-1.5 w-full rounded-full bg-primary/10 overflow-hidden">
            <div
                class="h-full rounded-full bg-gradient-to-r from-primary to-secondary transition-all duration-300"
                :style="`width: ${activeGuide ? Math.round(((guideStep + 1) / activeGuide.steps.length) * 100) : 0}%`"
            ></div>
        </div>

        <p class="text-xs text-ink-soft leading-relaxed" x-text="currentStep()?.description"></p>

        <div class="flex items-center justify-between gap-2 pt-2 border-t border-primary/[0.08]">
            <button
                type="button"
                @click="prevStep()"
                :disabled="guideStep === 0"
                class="h-8 px-3 rounded-full ring-1 ring-primary/15 text-xs font-semibold text-ink-soft hover:text-primary disabled:opacity-40 disabled:pointer-events-none cursor-pointer"
            >
                Sebelumnya
            </button>

            <div class="flex items-center gap-1.5">
                <button
                    type="button"
                    @click="focusCurrentStep()"
                    class="h-8 px-3 rounded-full bg-primary-light text-primary text-xs font-semibold hover:bg-primary-light/80 cursor-pointer"
                >
                    Arahkan Kolom
                </button>
                <button
                    type="button"
                    @click="nextStep()"
                    class="h-8 px-3.5 rounded-full bg-primary text-white text-xs font-semibold shadow-sm hover:brightness-110 cursor-pointer"
                    x-text="activeGuide && guideStep + 1 >= activeGuide.steps.length ? 'Selesai' : 'Lanjut'"
                ></button>
            </div>
        </div>
    </div>

    {{-- Floating Launcher Button (Hanya lingkaran logo SIGAP untuk mobile & desktop) --}}
    <button
        type="button"
        x-show="!open && !activeGuide"
        x-cloak
        @click="toggleOpen()"
        title="Tanya SIGAP"
        aria-label="Buka SIGAP"
        class="group fixed {{ $mobileBottomClass }} right-4 sm:right-8 z-40 inline-flex items-center justify-center w-[54px] h-[54px] sm:w-[60px] sm:h-[60px] p-1 rounded-full bg-gradient-to-br from-primary-dark via-primary to-primary-mid shadow-lift ring-2 ring-white/90 hover:shadow-green hover:-translate-y-0.5 active:scale-95 transition-all duration-200 cursor-pointer"
    >
        <img
            src="{{ asset('images/logo/sigap.png') }}"
            alt="Logo SIGAP"
            class="w-full h-full rounded-full bg-white p-1 object-contain transition-transform duration-200 group-hover:scale-105"
        >
        <span class="sr-only">Tanya SIGAP</span>
    </button>

    {{-- Compact Floating Chat Panel (dengan tombol Perbesar ke Halaman Penuh /tanya-sigap) --}}
    <div
        x-show="open"
        x-cloak
        x-transition
        class="fixed {{ $mobileBottomClass }} right-4 left-4 sm:left-auto sm:right-8 sm:w-[430px] h-[560px] max-h-[78dvh] z-50 rounded-[24px] flex flex-col bg-white/95 backdrop-blur-2xl ring-1 ring-primary/15 shadow-lift overflow-hidden"
        role="dialog"
        aria-label="SIGAP"
    >
        {{-- Header --}}
        <div class="bg-gradient-to-r from-primary-dark via-primary to-primary-mid px-4 py-3.5 text-white flex items-center justify-between gap-2.5 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <img
                    src="{{ asset('images/logo/sigap.png') }}"
                    alt="Logo SIGAP"
                    class="w-9 h-9 rounded-xl bg-white p-0.5 ring-1 ring-white/50 object-contain shrink-0 shadow-xs"
                >
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <h3 class="font-heading text-sm font-bold truncate">SIGAP</h3>
                        <span class="rounded-full bg-white/20 px-2 py-0.5 text-[10px] font-bold truncate" x-text="roleLabel"></span>
                    </div>
                    <p class="text-[10.5px] text-white/80 truncate" x-text="aiModeLabel"></p>
                </div>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <button
                    type="button"
                    @click="openFullPage()"
                    class="h-8 px-2.5 rounded-full bg-white/15 hover:bg-white/25 inline-flex items-center gap-1.5 text-[11px] font-semibold cursor-pointer transition"
                    aria-label="Buka di halaman SIGAP"
                    title="Buka halaman khusus SIGAP"
                >
                    <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Perbesar</span>
                </button>
                <button
                    type="button"
                    @click="resetChat()"
                    class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 inline-flex items-center justify-center cursor-pointer transition"
                    aria-label="Bersihkan obrolan"
                    title="Obrolan baru"
                >
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                </button>
                <button
                    type="button"
                    @click="closePanel()"
                    class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 inline-flex items-center justify-center cursor-pointer transition"
                    aria-label="Tutup SIGAP"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        {{-- Messages Container --}}
        <div x-ref="messagesBox" class="flex-1 overflow-y-auto scrollbar-thin p-4 space-y-3.5 bg-canvas/35">
            <template x-for="(msg, idx) in messages" :key="idx">
                <div :class="msg.sender === 'user' ? 'flex justify-end' : 'flex justify-start items-start gap-2'">
                    <template x-if="msg.sender === 'ai'">
                        <img
                            src="{{ asset('images/logo/sigap.png') }}"
                            alt="SIGAP"
                            class="w-7 h-7 rounded-xl bg-white p-0.5 ring-1 ring-primary/15 object-contain shrink-0 mt-0.5 shadow-xs"
                        >
                    </template>

                    <div
                        :class="msg.sender === 'user'
                            ? 'max-w-[82%] rounded-2xl rounded-br-sm bg-gradient-to-br from-primary to-primary-mid text-white px-3.5 py-2.5 text-xs leading-relaxed shadow-sm'
                            : 'max-w-[88%] rounded-2xl rounded-tl-sm bg-white ring-1 ring-primary/[0.08] px-3.5 py-3 text-xs text-ink leading-relaxed shadow-soft space-y-2.5'"
                    >
                        <div class="space-y-1.5 break-words" x-html="formatText(msg.text)"></div>

                        <template x-if="msg.sender === 'ai' && msg.guide && Array.isArray(msg.guide.steps) && msg.guide.steps.length > 0">
                            <div class="rounded-xl bg-primary-softer/80 ring-1 ring-primary/[0.1] p-2.5 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-bold uppercase tracking-[0.06em] text-primary" x-text="msg.guide.title || 'Langkah Panduan'"></span>
                                    <span class="text-[10px] font-mono font-bold text-primary/70" x-text="`${msg.guide.steps.length} langkah`"></span>
                                </div>
                                <ol class="space-y-1 text-[11px] text-ink">
                                    <template x-for="(st, sIdx) in msg.guide.steps" :key="'w-st-'+sIdx">
                                        <li class="flex items-start gap-1.5">
                                            <span class="w-4 h-4 rounded-full bg-primary text-white text-[9.5px] font-bold inline-flex items-center justify-center shrink-0 mt-0.5" x-text="sIdx + 1"></span>
                                            <span class="font-medium text-ink" x-text="st.title.replace(/^\d+\.\s*/, '')"></span>
                                        </li>
                                    </template>
                                </ol>
                            </div>
                        </template>

                        <template x-if="msg.sender === 'ai' && (msg.guide || (msg.actions && msg.actions.length > 0))">
                            <div class="pt-1 flex flex-wrap gap-1.5">
                                <template x-if="msg.guide">
                                    <button
                                        type="button"
                                        @click="startGuide(msg.guide)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-primary text-white text-[11px] font-semibold shadow-sm hover:brightness-110 cursor-pointer"
                                    >
                                        <i data-lucide="compass" class="w-3 h-3"></i>
                                        <span>Mulai Panduan Interaktif</span>
                                    </button>
                                </template>

                                <template x-for="(act, aIdx) in (msg.actions || [])" :key="aIdx">
                                    <button
                                        type="button"
                                        @click="navigateTo(act.url)"
                                        :class="(act.variant === 'primary' && !msg.guide)
                                            ? 'bg-primary text-white shadow-sm'
                                            : 'bg-primary-softer text-primary ring-1 ring-primary/15 hover:bg-primary-light'"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-[11px] font-semibold transition cursor-pointer"
                                    >
                                        <span x-text="act.label"></span>
                                        <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                                    </button>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <div x-show="loading" x-cloak class="flex justify-start items-start gap-2">
                <img
                    src="{{ asset('images/logo/sigap.png') }}"
                    alt="SIGAP"
                    class="w-7 h-7 rounded-xl bg-white p-0.5 ring-1 ring-primary/15 object-contain shrink-0 animate-pulse"
                >
                <div class="rounded-2xl rounded-tl-sm bg-white ring-1 ring-primary/[0.08] px-3.5 py-2.5 text-xs text-ink-soft inline-flex items-center gap-2 shadow-soft">
                    <span>SIGAP sedang menyiapkan jawaban…</span>
                </div>
            </div>
        </div>

        {{-- Quick Prompts + Form Input --}}
        <div class="border-t border-primary/[0.08] bg-white p-3 space-y-2.5 shrink-0">
            <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5">
                <template x-for="(qp, qIdx) in quickPrompts" :key="qIdx">
                    <button
                        type="button"
                        @click="sendMessage(qp)"
                        class="whitespace-nowrap px-2.5 py-1 rounded-full bg-primary-softer text-[11px] font-semibold text-primary ring-1 ring-primary/15 hover:bg-primary-light transition cursor-pointer shrink-0"
                        x-text="qp"
                    ></button>
                </template>
            </div>

            <form @submit.prevent="sendMessage(draft)" class="flex items-center gap-2">
                <input
                    type="text"
                    x-model="draft"
                    maxlength="1000"
                    :placeholder="isGuest ? 'Tanya nama kades, jumlah dusun, fasilitas, atau cara daftar…' : 'Tanyakan apa saja sesuai wewenang Anda…'"
                    class="flex-1 h-10 px-4.5 rounded-full bg-primary-softer/70 ring-1 ring-primary/[0.14] text-xs sm:text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/35"
                >
                <button
                    type="submit"
                    :disabled="loading || !draft.trim()"
                    class="w-10 h-10 rounded-full bg-primary text-white inline-flex items-center justify-center shadow-sm hover:brightness-110 disabled:opacity-40 cursor-pointer shrink-0"
                    aria-label="Kirim pertanyaan"
                >
                    <i data-lucide="send" class="w-4 h-4"></i>
                </button>
            </form>
        </div>
    </div>
</div>

@include('components.ai-assistant-script')
@endunless
