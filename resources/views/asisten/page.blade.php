<!DOCTYPE html>
<html lang="id">
<head>
    @include('components.head-assets')
    <title>SIGAP — Tanya &amp; Panduan Layanan Desa</title>
    @livewireStyles
</head>
<body class="h-dvh overflow-hidden bg-canvas text-ink antialiased selection:bg-primary-light selection:text-primary flex flex-col">
    <x-mesh-bg />

    <div
        x-data="sigapAiAssistant(@js(array_merge($clientConfig, ['startOpen' => true])))"
        x-init="init()"
        class="relative z-10 flex-1 min-h-0 flex flex-col"
    >
        {{-- Top Bar Halaman Khusus SIGAP --}}
        <header class="h-[72px] shrink-0 bg-white/85 backdrop-blur-2xl border-b border-primary/[0.08] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ $returnUrl }}" class="inline-flex items-center gap-2.5 shrink-0" aria-label="Kembali">
                    <x-logo variant="primary" size="md" />
                </a>
                <span class="hidden sm:inline-block h-5 w-px bg-primary/15"></span>
                <div class="hidden sm:flex items-center gap-2 min-w-0">
                    <span class="px-2.5 py-1 rounded-full bg-primary-light text-primary text-xs font-bold" x-text="roleLabel"></span>
                    <span class="text-xs text-ink-soft truncate" x-text="aiModeLabel"></span>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    @click="resetChat()"
                    class="h-9 px-3.5 rounded-full bg-primary-softer text-primary ring-1 ring-primary/15 hover:bg-primary-light inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer transition"
                >
                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Obrolan Baru</span>
                </button>
                <a
                    href="{{ $returnUrl }}"
                    class="h-9 px-4 rounded-full bg-primary text-white hover:bg-primary-dark inline-flex items-center gap-1.5 text-xs font-semibold shadow-sm transition"
                >
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    <span>Kembali</span>
                </a>
            </div>
        </header>

        {{-- Workspace Penuh --}}
        <div class="flex-1 min-h-0 flex overflow-hidden">
            {{-- Sidebar Konteks & Pertanyaan Populer --}}
            <aside class="hidden lg:flex lg:w-80 xl:w-96 flex-col justify-between bg-white/70 backdrop-blur-xl border-r border-primary/[0.08] p-6 overflow-y-auto scrollbar-thin shrink-0">
                <div class="space-y-6">
                    <div class="rounded-2xl bg-gradient-to-br from-primary-dark via-primary to-primary-mid text-white p-5 shadow-green space-y-3">
                        <div class="flex items-center gap-3">
                            <img
                                src="{{ asset('images/logo/sigap.png') }}"
                                alt="Logo SIGAP"
                                class="w-10 h-10 rounded-xl bg-white p-0.5 ring-1 ring-white/50 object-contain shrink-0"
                            >
                            <div class="min-w-0">
                                <p class="font-heading text-base font-extrabold tracking-tightest">SIGAP</p>
                                <p class="text-[11px] text-white/80 truncate" x-text="roleLabel"></p>
                            </div>
                        </div>
                        <p class="text-xs text-white/90 leading-relaxed" x-text="isGuest
                            ? 'Tanyakan profil desa, nama Kepala Desa, jumlah dusun/RT, fasilitas desa, serta panduan penggunaan layanan warga.'
                            : 'Tanyakan informasi desa, ringkasan layanan sesuai wewenang Anda, atau minta panduan langkah demi langkah.'"></p>
                    </div>

                    <div class="rounded-2xl bg-white ring-1 ring-primary/[0.08] p-4 shadow-soft space-y-2.5">
                        <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/70">BATASAN KEAMANAN AKTIF</p>
                        <ul class="space-y-2 text-xs text-ink-soft leading-relaxed">
                            <li class="flex items-start gap-2">
                                <i data-lucide="shield-check" class="w-4 h-4 text-primary shrink-0 mt-0.5"></i>
                                <span x-text="isGuest ? 'Informasi umum desa terbuka & aman (nama Kepala Desa, dusun, fasilitas, syarat surat).' : 'Data & statistik disesuaikan ketat dengan wewenang peran Anda.'"></span>
                            </li>
                            <li class="flex items-start gap-2">
                                <i data-lucide="lock" class="w-4 h-4 text-primary shrink-0 mt-0.5"></i>
                                <span>Data personal warga (NIK, No. KK, kontak pribadi, kata sandi) otomatis ditolak.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="space-y-2.5">
                        <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/70 px-1">PERTANYAAN CEPAT</p>
                        <div class="space-y-2">
                            <template x-for="(qp, qIdx) in quickPrompts" :key="'page-qp-'+qIdx">
                                <button
                                    type="button"
                                    @click="sendMessage(qp)"
                                    class="w-full text-left px-4 py-3 rounded-2xl bg-white ring-1 ring-primary/[0.08] text-xs font-medium text-ink hover:bg-primary-light/60 hover:text-primary transition flex items-center justify-between gap-2 cursor-pointer shadow-xs"
                                >
                                    <span x-text="qp"></span>
                                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-primary/60 shrink-0"></i>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-primary/[0.08] flex flex-wrap gap-2 text-xs">
                    <a href="{{ route('publik.peta') }}" class="px-3 py-1.5 rounded-full bg-primary-softer text-primary font-semibold hover:bg-primary-light transition">Peta Desa</a>
                    <a href="{{ route('publik.laporan') }}" class="px-3 py-1.5 rounded-full bg-primary-softer text-primary font-semibold hover:bg-primary-light transition">Laporan Publik</a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-full bg-primary text-white font-semibold hover:bg-primary-dark transition">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="px-3 py-1.5 rounded-full bg-primary text-white font-semibold hover:bg-primary-dark transition">Masuk Portal</a>
                    @endauth
                </div>
            </aside>

            {{-- Kanvas Chat Terpusat --}}
            <main class="flex-1 min-w-0 flex flex-col">
                <div x-ref="messagesBox" class="flex-1 overflow-y-auto scrollbar-thin px-4 sm:px-6 lg:px-10 py-6 space-y-5">
                    <div class="max-w-3xl mx-auto w-full space-y-5">
                        <template x-for="(msg, idx) in messages" :key="'page-msg-'+idx">
                            <div :class="msg.sender === 'user' ? 'flex justify-end' : 'flex justify-start items-start gap-3'">
                                <template x-if="msg.sender === 'ai'">
                                    <img
                                        src="{{ asset('images/logo/sigap.png') }}"
                                        alt="SIGAP"
                                        class="w-8 h-8 rounded-xl bg-white p-0.5 ring-1 ring-primary/15 object-contain shrink-0 mt-0.5 shadow-soft"
                                    >
                                </template>

                                <div
                                    :class="msg.sender === 'user'
                                        ? 'max-w-[80%] rounded-2xl rounded-br-sm bg-gradient-to-br from-primary to-primary-mid text-white px-4 py-3 text-sm leading-relaxed shadow-sm'
                                        : 'max-w-[88%] rounded-2xl rounded-tl-sm bg-white ring-1 ring-primary/[0.08] px-5 py-4 text-sm text-ink leading-relaxed shadow-soft space-y-3'"
                                >
                                    <div class="space-y-1.5 break-words" x-html="formatText(msg.text)"></div>

                                    <template x-if="msg.sender === 'ai' && msg.guide && Array.isArray(msg.guide.steps) && msg.guide.steps.length > 0">
                                        <div class="rounded-xl bg-primary-softer/80 ring-1 ring-primary/[0.1] p-3.5 space-y-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[11px] font-bold uppercase tracking-[0.06em] text-primary" x-text="msg.guide.title || 'Langkah Panduan'"></span>
                                                <span class="text-[11px] font-mono font-bold text-primary/70" x-text="`${msg.guide.steps.length} langkah`"></span>
                                            </div>
                                            <ol class="space-y-1.5 text-xs text-ink">
                                                <template x-for="(st, sIdx) in msg.guide.steps" :key="'page-st-'+sIdx">
                                                    <li class="flex items-start gap-2">
                                                        <span class="w-5 h-5 rounded-full bg-primary text-white text-[10.5px] font-bold inline-flex items-center justify-center shrink-0 mt-0.5" x-text="sIdx + 1"></span>
                                                        <span class="font-medium text-ink" x-text="st.title.replace(/^\d+\.\s*/, '')"></span>
                                                    </li>
                                                </template>
                                            </ol>
                                        </div>
                                    </template>

                                    <template x-if="msg.sender === 'ai' && (msg.guide || (msg.actions && msg.actions.length > 0))">
                                        <div class="pt-1 flex flex-wrap gap-2">
                                            <template x-if="msg.guide">
                                                <button
                                                    type="button"
                                                    @click="startGuide(msg.guide)"
                                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-primary text-white text-xs font-semibold shadow-sm hover:brightness-110 cursor-pointer"
                                                >
                                                    <i data-lucide="compass" class="w-3.5 h-3.5"></i>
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
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-semibold transition cursor-pointer"
                                                >
                                                    <span x-text="act.label"></span>
                                                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                                                </button>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <div x-show="loading" x-cloak class="flex justify-start items-start gap-3">
                            <img
                                src="{{ asset('images/logo/sigap.png') }}"
                                alt="SIGAP"
                                class="w-8 h-8 rounded-xl bg-white p-0.5 ring-1 ring-primary/15 object-contain shrink-0 animate-pulse"
                            >
                            <div class="rounded-2xl rounded-tl-sm bg-white ring-1 ring-primary/[0.08] px-4 py-3 text-sm text-ink-soft inline-flex items-center gap-2 shadow-soft">
                                <span>SIGAP sedang menyiapkan jawaban…</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Composer Bawah Terpusat --}}
                <div class="border-t border-primary/[0.08] bg-white/90 backdrop-blur-xl px-4 sm:px-6 lg:px-10 py-3.5 shrink-0">
                    <div class="max-w-3xl mx-auto w-full space-y-2.5">
                        <div class="lg:hidden no-scrollbar flex items-center gap-1.5 overflow-x-auto pb-0.5">
                            <template x-for="(qp, qIdx) in quickPrompts" :key="'mob-qp-'+qIdx">
                                <button
                                    type="button"
                                    @click="sendMessage(qp)"
                                    class="whitespace-nowrap px-3 py-1.5 rounded-full bg-primary-softer text-[11px] font-semibold text-primary ring-1 ring-primary/15 hover:bg-primary-light transition cursor-pointer shrink-0"
                                    x-text="qp"
                                ></button>
                            </template>
                        </div>

                        <form @submit.prevent="sendMessage(draft)" class="flex items-center gap-2.5">
                            <input
                                type="text"
                                x-model="draft"
                                maxlength="1000"
                                autofocus
                                :placeholder="isGuest ? 'Tanya nama Kepala Desa, jumlah dusun, fasilitas, atau panduan warga…' : 'Tanyakan apa saja sesuai wewenang Anda…'"
                                class="flex-1 h-12 px-5 rounded-full bg-primary-softer/70 ring-1 ring-primary/[0.14] text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/35"
                            >
                            <button
                                type="submit"
                                :disabled="loading || !draft.trim()"
                                class="h-12 px-5 rounded-full bg-primary text-white inline-flex items-center gap-2 text-sm font-semibold shadow-sm hover:brightness-110 disabled:opacity-40 cursor-pointer shrink-0"
                                aria-label="Kirim pertanyaan"
                            >
                                <span class="hidden sm:inline">Kirim</span>
                                <i data-lucide="send" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    @include('components.ai-assistant-script')
    @livewireScripts
</body>
</html>
