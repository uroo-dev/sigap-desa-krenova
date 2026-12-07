@auth
@php
    $aiUser = auth()->user();
    $aiRoleKey = match (true) {
        $aiUser->hasRole('admin') => 'admin',
        $aiUser->hasRole('kepala_desa') => 'kepala_desa',
        $aiUser->hasRole('ketua_rt') => 'ketua_rt',
        default => 'masyarakat',
    };
    $aiRoleLabel = match ($aiRoleKey) {
        'admin' => 'Administrator',
        'kepala_desa' => 'Kepala Desa',
        'ketua_rt' => 'Ketua ' . ($aiUser->wilayah?->nama ?? 'RT'),
        default => 'Masyarakat',
    };
    $aiQuickPrompts = match ($aiRoleKey) {
        'admin' => [
            'Statistik sistem & data desa',
            'Pandu gambar batas wilayah GIS',
            'Pandu kelola template surat',
        ],
        'kepala_desa' => [
            'Ringkasan data & antrean desa',
            'Pandu terbitkan surat PDF',
            'Info fasilitas & data desa',
        ],
        'ketua_rt' => [
            'Ringkasan antrean RT saya',
            'Pandu verifikasi laporan warga',
            'Pandu periksa pengantar surat',
        ],
        default => [
            'Pandu buat laporan step-by-step',
            'Info fasilitas & data desa',
            'Syarat layanan surat warga',
            'Cek status laporan saya',
        ],
    };
@endphp

@persist('sigap-ai-assistant')
<div
    x-data="sigapAiAssistant({
        endpoint: @js(route('asisten.ask')),
        roleLabel: @js($aiRoleLabel),
        quickPrompts: @js($aiQuickPrompts),
        userName: @js($aiUser->name),
    })"
    x-init="init()"
    x-on:livewire:navigated.window="restoreGuide()"
    class="print:hidden"
>
    {{-- Floating Guide Overlay Stepper (panduan interaktif step-by-step di halaman target) --}}
    <div
        x-show="activeGuide"
        x-cloak
        x-transition
        class="fixed bottom-24 left-4 right-4 sm:left-auto sm:right-6 sm:w-[390px] lg:bottom-6 z-40 rounded-2xl bg-white/95 backdrop-blur-xl ring-2 ring-primary/30 shadow-lift p-4 space-y-3"
        role="region"
        aria-label="Panduan langkah demi langkah Asisten SIGAP"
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

        <p class="text-xs text-ink-soft leading-relaxed" x-text="currentStep()?.description"></p>

        <div class="flex items-center justify-between gap-2 pt-1 border-t border-primary/[0.08]">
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
                    Arahkan ke Kolom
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

    {{-- Floating Launcher Button --}}
    <button
        type="button"
        x-show="!open && !activeGuide"
        x-cloak
        @click="toggleOpen()"
        class="fixed bottom-24 right-4 lg:bottom-6 lg:right-6 z-40 inline-flex items-center gap-2 h-12 px-4 sm:px-5 rounded-full bg-gradient-to-r from-primary to-primary-mid text-white shadow-lift ring-2 ring-white/80 hover:brightness-110 active:scale-95 transition cursor-pointer"
        aria-label="Buka Asisten SIGAP"
    >
        <i data-lucide="sparkles" class="w-4 h-4 shrink-0"></i>
        <span class="text-xs sm:text-sm font-bold tracking-tight">Asisten SIGAP</span>
    </button>

    {{-- Chat Panel --}}
    <div
        x-show="open"
        x-cloak
        x-transition
        class="fixed bottom-24 right-4 left-4 sm:left-auto sm:w-[400px] lg:bottom-6 lg:right-6 z-50 flex flex-col max-h-[72dvh] rounded-[22px] bg-white/95 backdrop-blur-2xl ring-1 ring-primary/15 shadow-lift overflow-hidden"
        role="dialog"
        aria-label="Asisten SIGAP"
    >
        {{-- Header --}}
        <div class="bg-gradient-to-r from-primary via-primary-mid to-primary-dark px-4 py-3.5 text-white flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-white/15 ring-1 ring-white/25 flex items-center justify-center shrink-0">
                    <i data-lucide="bot" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5">
                        <h3 class="font-heading text-sm font-bold truncate">Asisten SIGAP</h3>
                        <span class="rounded-full bg-white/20 px-2 py-0.5 text-[10px] font-bold truncate" x-text="roleLabel"></span>
                    </div>
                    <p class="text-[10.5px] text-white/80 truncate">Hak akses terbatas · Tanpa NIK/kata sandi</p>
                </div>
            </div>

            <button
                type="button"
                @click="open = false"
                class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 inline-flex items-center justify-center shrink-0 cursor-pointer"
                aria-label="Tutup Asisten"
            >
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        {{-- Messages Container --}}
        <div x-ref="messagesBox" class="flex-1 overflow-y-auto p-3.5 space-y-3 bg-primary-softer/40">
            <template x-for="(msg, idx) in messages" :key="idx">
                <div :class="msg.sender === 'user' ? 'flex justify-end' : 'flex justify-start'">
                    <div
                        :class="msg.sender === 'user'
                            ? 'max-w-[85%] rounded-2xl rounded-br-sm bg-primary text-white px-3.5 py-2.5 text-xs leading-relaxed shadow-sm'
                            : 'max-w-[92%] rounded-2xl rounded-bl-sm bg-white ring-1 ring-primary/[0.08] px-3.5 py-3 text-xs text-ink leading-relaxed shadow-soft space-y-2.5'"
                    >
                        <div class="space-y-1 break-words" x-html="formatText(msg.text)"></div>

                        {{-- Action buttons & Step-by-Step Interactive Guide Trigger --}}
                        <template x-if="msg.sender === 'ai' && (msg.guide || (msg.actions && msg.actions.length > 0))">
                            <div class="pt-1.5 flex flex-wrap gap-1.5">
                                <template x-if="msg.guide">
                                    <button
                                        type="button"
                                        @click="startGuide(msg.guide)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-primary text-white text-[11px] font-semibold shadow-sm hover:brightness-110 cursor-pointer"
                                    >
                                        <i data-lucide="compass" class="w-3 h-3"></i>
                                        <span>Pandu Saya Langsung</span>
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

            <div x-show="loading" x-cloak class="flex justify-start">
                <div class="rounded-2xl rounded-bl-sm bg-white ring-1 ring-primary/[0.08] px-3.5 py-2.5 text-xs text-ink-soft inline-flex items-center gap-2 shadow-soft">
                    <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                    <span>Memeriksa data resmi…</span>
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
                    maxlength="500"
                    placeholder="Tanya data desa atau minta panduan…"
                    class="flex-1 h-10 px-3.5 rounded-full bg-primary-softer/60 ring-1 ring-primary/[0.12] text-xs sm:text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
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

<script>
    if (!window.sigapAiAssistant) {
        window.sigapAiAssistant = function (config) {
            const GUIDE_STORAGE_KEY = 'sigap_active_guide';

            return {
                open: false,
                loading: false,
                draft: '',
                roleLabel: config.roleLabel,
                quickPrompts: config.quickPrompts || [],
                activeGuide: null,
                guideStep: 0,
                messages: [
                    {
                        sender: 'ai',
                        text: `Halo **${config.userName}**! Saya **Asisten SIGAP** (*${config.roleLabel}*). Tanyakan info desa, status sesuai hak akses Anda, atau minta panduan langkah demi langkah langsung ke formulir.`,
                        actions: [],
                        guide: null,
                    },
                ],

                init() {
                    this.restoreGuide();
                },

                toggleOpen() {
                    this.open = !this.open;
                    this.$nextTick(() => {
                        this.scrollToBottom();
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                async sendMessage(text) {
                    const clean = String(text || '').trim();
                    if (!clean || this.loading) return;

                    this.messages.push({ sender: 'user', text: clean });
                    this.draft = '';
                    this.loading = true;
                    this.$nextTick(() => this.scrollToBottom());

                    try {
                        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const res = await fetch(config.endpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                            },
                            body: JSON.stringify({ message: clean }),
                        });

                        const data = await res.json();
                        this.messages.push({
                            sender: 'ai',
                            text: data.answer || 'Maaf, saya belum dapat memproses pertanyaan tersebut.',
                            actions: Array.isArray(data.actions) ? data.actions : [],
                            guide: data.guide || null,
                        });
                    } catch (_) {
                        this.messages.push({
                            sender: 'ai',
                            text: 'Koneksi sedang terganggu. Silakan coba beberapa saat lagi.',
                            actions: [],
                            guide: null,
                        });
                    } finally {
                        this.loading = false;
                        this.$nextTick(() => {
                            this.scrollToBottom();
                            if (window.lucide) window.lucide.createIcons();
                        });
                    }
                },

                navigateTo(url) {
                    if (!url) return;
                    this.open = false;
                    if (window.Livewire?.navigate) {
                        window.Livewire.navigate(url);
                    } else {
                        window.location.href = url;
                    }
                },

                startGuide(guide) {
                    if (!guide || !Array.isArray(guide.steps) || guide.steps.length === 0) return;
                    const payload = { ...guide, step: 0 };
                    sessionStorage.setItem(GUIDE_STORAGE_KEY, JSON.stringify(payload));
                    this.open = false;

                    const targetPath = new URL(guide.target_url, window.location.origin).pathname;
                    if (window.location.pathname === targetPath) {
                        this.restoreGuide();
                    } else {
                        this.navigateTo(guide.target_url);
                    }
                },

                restoreGuide() {
                    this.clearHighlights();
                    try {
                        const raw = sessionStorage.getItem(GUIDE_STORAGE_KEY);
                        if (!raw) {
                            this.activeGuide = null;
                            return;
                        }
                        const parsed = JSON.parse(raw);
                        if (!parsed || !parsed.target_url || !Array.isArray(parsed.steps)) {
                            this.activeGuide = null;
                            return;
                        }
                        const targetPath = new URL(parsed.target_url, window.location.origin).pathname;
                        if (window.location.pathname !== targetPath) {
                            this.activeGuide = null;
                            return;
                        }
                        this.activeGuide = parsed;
                        this.guideStep = Number(parsed.step || 0);
                        this.$nextTick(() => {
                            setTimeout(() => this.focusCurrentStep(), 180);
                            if (window.lucide) window.lucide.createIcons();
                        });
                    } catch (_) {
                        this.activeGuide = null;
                    }
                },

                currentStep() {
                    if (!this.activeGuide || !Array.isArray(this.activeGuide.steps)) return null;
                    return this.activeGuide.steps[this.guideStep] || null;
                },

                focusCurrentStep() {
                    this.clearHighlights();
                    const step = this.currentStep();
                    if (!step || !step.selector) return;

                    const el = document.querySelector(step.selector);
                    if (!el) return;

                    el.classList.add('sigap-guide-highlight');
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof el.focus === 'function' && ['INPUT', 'SELECT', 'TEXTAREA', 'BUTTON'].includes(el.tagName)) {
                        try { el.focus({ preventScroll: true }); } catch (_) {}
                    }
                },

                nextStep() {
                    if (!this.activeGuide) return;
                    if (this.guideStep + 1 >= this.activeGuide.steps.length) {
                        this.stopGuide();
                        return;
                    }
                    this.guideStep++;
                    this.persistStep();
                    this.focusCurrentStep();
                },

                prevStep() {
                    if (!this.activeGuide || this.guideStep <= 0) return;
                    this.guideStep--;
                    this.persistStep();
                    this.focusCurrentStep();
                },

                persistStep() {
                    if (!this.activeGuide) return;
                    const updated = { ...this.activeGuide, step: this.guideStep };
                    sessionStorage.setItem(GUIDE_STORAGE_KEY, JSON.stringify(updated));
                },

                stopGuide() {
                    this.clearHighlights();
                    sessionStorage.removeItem(GUIDE_STORAGE_KEY);
                    this.activeGuide = null;
                    this.guideStep = 0;
                    if (window.lucide) window.lucide.createIcons();
                },

                clearHighlights() {
                    document.querySelectorAll('.sigap-guide-highlight').forEach((node) => {
                        node.classList.remove('sigap-guide-highlight');
                    });
                },

                scrollToBottom() {
                    const box = this.$refs.messagesBox;
                    if (box) box.scrollTop = box.scrollHeight;
                },

                formatText(raw) {
                    const esc = String(raw || '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');

                    return esc
                        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                        .replace(/\*(.+?)\*/g, '<em>$1</em>')
                        .replace(/\n/g, '<br>');
                },
            };
        };
    }
</script>
@endpersist
@endauth
