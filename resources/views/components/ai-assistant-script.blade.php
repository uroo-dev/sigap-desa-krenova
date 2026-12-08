<script>
    if (!window.sigapAiAssistant) {
        window.sigapAiAssistant = function (config) {
            const GUIDE_STORAGE_KEY = 'sigap_active_guide';
            const CHAT_STORAGE_KEY = 'sigap_chat_messages_' + String(config.scopeKey || 'guest');

            const defaultGreeting = () => ({
                sender: 'ai',
                text: config.isGuest
                    ? 'Halo! Saya **SIGAP**. Tanyakan profil desa, **nama Kepala Desa**, **jumlah dusun/RT**, fasilitas, atau panduan layanan warga (*tanpa data pribadi warga*).'
                    : `Halo **${config.userName}**! Saya **SIGAP** (*${config.roleLabel}*). Tanyakan info desa, status sesuai hak akses Anda, atau minta panduan langkah demi langkah.`,
                actions: [],
                guide: null,
            });

            return {
                open: Boolean(config.startOpen),
                loading: false,
                draft: '',
                roleLabel: config.roleLabel,
                isGuest: Boolean(config.isGuest),
                aiModeLabel: config.aiApiActive
                    ? `SIGAP Aktif (${config.providerLabel}) · Terproteksi`
                    : 'Mode Panduan SIGAP · Aman Tanpa Data Pribadi',
                quickPrompts: config.quickPrompts || [],
                activeGuide: null,
                guideStep: 0,
                messages: [defaultGreeting()],

                init() {
                    this.loadStoredMessages();
                    this.restoreGuide();
                    this.$nextTick(() => {
                        this.scrollToBottom();
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                loadStoredMessages() {
                    try {
                        const raw = sessionStorage.getItem(CHAT_STORAGE_KEY);
                        if (!raw) return;
                        const parsed = JSON.parse(raw);
                        if (Array.isArray(parsed) && parsed.length > 0) {
                            this.messages = parsed.slice(-30);
                        }
                    } catch (_) {}
                },

                saveStoredMessages() {
                    try {
                        sessionStorage.setItem(CHAT_STORAGE_KEY, JSON.stringify(this.messages.slice(-30)));
                    } catch (_) {}
                },

                toggleOpen() {
                    this.open = !this.open;
                    this.$nextTick(() => {
                        this.scrollToBottom();
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                openFullPage() {
                    this.saveStoredMessages();
                    if (!config.pageUrl) return;
                    const url = new URL(config.pageUrl, window.location.origin);
                    const currentPath = window.location.pathname + window.location.search;
                    if (currentPath && window.location.pathname !== url.pathname) {
                        url.searchParams.set('return', currentPath);
                    }
                    this.open = false;
                    window.location.href = url.toString();
                },

                closePanel() {
                    this.open = false;
                },

                resetChat() {
                    this.messages = [{
                        sender: 'ai',
                        text: `Obrolan baru dimulai (**${this.roleLabel}**). Silakan ajukan pertanyaan singkat Anda.`,
                        actions: [],
                        guide: null,
                    }];
                    this.saveStoredMessages();
                    this.$nextTick(() => {
                        this.scrollToBottom();
                        if (window.lucide) window.lucide.createIcons();
                    });
                },

                async sendMessage(text) {
                    const clean = String(text || '').trim();
                    if (!clean || this.loading) return;

                    const recentHistory = this.messages
                        .slice(-8)
                        .map((m) => ({
                            sender: m.sender === 'user' ? 'user' : 'ai',
                            text: String(m.text || '').slice(0, 1200),
                        }));

                    this.messages.push({ sender: 'user', text: clean });
                    this.saveStoredMessages();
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
                            body: JSON.stringify({
                                message: clean,
                                history: recentHistory,
                            }),
                        });

                        const data = await res.json();
                        if (data.ai_mode === 'llm' && data.provider) {
                            this.aiModeLabel = `SIGAP Aktif (${data.provider}) · Terproteksi`;
                        }
                        this.messages.push({
                            sender: 'ai',
                            text: data.answer || 'Maaf, saya belum dapat memproses pertanyaan tersebut.',
                            actions: Array.isArray(data.actions) ? data.actions : [],
                            guide: data.guide || null,
                        });
                        this.saveStoredMessages();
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
                        .replace(/`([^`]+)`/g, '<code class="px-1 py-0.5 rounded bg-primary-softer text-primary font-mono text-[11px]">$1</code>')
                        .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                        .replace(/\*(.+?)\*/g, '<em>$1</em>')
                        .replace(/\n/g, '<br>');
                },
            };
        };
    }
</script>
