@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Notifikasi — SIGAP')
@section('page-title', 'Notifikasi')
@section('page-subtitle', 'Pantau pembaruan status laporan dan pengajuan surat Anda')

@section('content')
    <div class="space-y-4" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="inline-flex items-center max-w-full p-1 rounded-full bg-white/80 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                <a
                    href="{{ route('masyarakat.notifikasi.index', ['filter' => 'all']) }}"
                    wire:navigate
                    @if ($filter === 'all') aria-current="page" @endif
                    @class([
                        'px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full text-xs font-semibold transition-all focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $filter === 'all',
                        'text-ink-soft hover:text-primary hover:bg-primary-light/60' => $filter !== 'all',
                    ])
                >
                    Semua
                </a>
                <a
                    href="{{ route('masyarakat.notifikasi.index', ['filter' => 'unread']) }}"
                    wire:navigate
                    @if ($filter === 'unread') aria-current="page" @endif
                    @class([
                        'inline-flex items-center gap-1.5 px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full text-xs font-semibold transition-all focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                        'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $filter === 'unread',
                        'text-ink-soft hover:text-primary hover:bg-primary-light/60' => $filter !== 'unread',
                    ])
                >
                    <span>Belum Dibaca</span>
                    @if ($unreadCount > 0)
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums {{ $filter === 'unread' ? 'bg-white/20 text-white' : 'bg-primary-light text-primary' }}">
                            {{ $unreadCount }}
                        </span>
                    @endif
                </a>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('masyarakat.notifikasi.baca-semua') }}" class="shrink-0">
                    @csrf
                    <x-button type="submit" variant="outline" size="sm" icon="check-check">
                        <span class="hidden sm:inline">Tandai Semua Dibaca</span>
                        <span class="sm:hidden">Baca Semua</span>
                    </x-button>
                </form>
            @endif
        </div>

        @if (config('services.firebase.enabled'))
            <div
                x-data="{
                    sending: false,
                    countdown: 0,
                    statusType: '',
                    statusText: '',
                    async triggerTest(delaySeconds = 0) {
                        if (this.sending || this.countdown > 0) return;
                        this.statusText = '';
                        this.statusType = '';

                        if (!window.SigapFCM) {
                            this.statusType = 'error';
                            this.statusText = 'Skrip Firebase Web Push belum termuat. Muat ulang halaman ini.';
                            return;
                        }

                        this.sending = true;
                        const synced = await window.SigapFCM.syncToken(true);
                        if (!synced.ok) {
                            this.sending = false;
                            this.statusType = 'error';
                            this.statusText = synced.message || 'Gagal mengaktifkan izin notifikasi browser.';
                            return;
                        }

                        if (delaySeconds > 0) {
                            this.sending = false;
                            this.countdown = delaySeconds;
                            this.statusType = 'info';
                            this.statusText = `Silakan kunci layar atau tutup browser sekarang. Mengirim dalam ${this.countdown} detik...`;

                            const timer = setInterval(async () => {
                                this.countdown--;
                                if (this.countdown > 0) {
                                    this.statusText = `Silakan kunci layar atau tutup browser sekarang. Mengirim dalam ${this.countdown} detik...`;
                                } else {
                                    clearInterval(timer);
                                    await this.dispatchRequest();
                                }
                            }, 1000);
                            return;
                        }

                        await this.dispatchRequest();
                    },
                    async dispatchRequest() {
                        this.sending = true;
                        try {
                            const res = await fetch('{{ route('fcm-token.test') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=&quot;csrf-token&quot;]')?.content || '',
                                },
                            });
                            const data = await res.json().catch(() => ({}));
                            if (res.ok && data.success) {
                                this.statusType = 'success';
                                this.statusText = data.message || 'Notifikasi uji coba terkirim.';
                            } else {
                                this.statusType = 'error';
                                this.statusText = data.message || 'Gagal mengirim notifikasi uji coba.';
                            }
                        } catch (e) {
                            this.statusType = 'error';
                            this.statusText = 'Gagal menghubungi server.';
                        } finally {
                            this.sending = false;
                        }
                    }
                }"
                class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft px-4 py-3 space-y-2"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-8 h-8 rounded-xl bg-primary-light text-primary flex items-center justify-center shrink-0">
                            <i data-lucide="bell-ring" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-ink">Uji Coba Push Notifikasi HP</p>
                            <p class="text-[11px] text-ink-soft">Pastikan izin notifikasi diizinkan lalu uji kirim ke perangkat ini</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                        <button
                            type="button"
                            @click="triggerTest(0)"
                            :disabled="sending || countdown > 0"
                            class="h-8 px-3.5 rounded-full bg-primary text-white text-[11.5px] font-semibold shadow-soft hover:bg-primary-mid disabled:opacity-50 cursor-pointer inline-flex items-center gap-1.5 transition"
                        >
                            <i data-lucide="send" class="w-3.5 h-3.5"></i>
                            <span x-text="sending ? 'Mengirim...' : 'Uji Sekarang'">Uji Sekarang</span>
                        </button>
                        <button
                            type="button"
                            @click="triggerTest(5)"
                            :disabled="sending || countdown > 0"
                            class="h-8 px-3.5 rounded-full bg-white text-primary ring-1 ring-primary/20 text-[11.5px] font-semibold hover:bg-primary-light/60 disabled:opacity-50 cursor-pointer inline-flex items-center gap-1.5 transition"
                            title="Beri jeda 5 detik agar sempat mengunci layar HP"
                        >
                            <i data-lucide="timer" class="w-3.5 h-3.5"></i>
                            <span x-text="countdown > 0 ? `Tunggu ${countdown}d` : 'Tunda 5 Detik (Kunci HP)'">Tunda 5 Detik (Kunci HP)</span>
                        </button>
                    </div>
                </div>

                <p
                    x-show="statusText"
                    x-cloak
                    :class="{
                        'text-success': statusType === 'success',
                        'text-danger': statusType === 'error',
                        'text-primary': statusType === 'info',
                    }"
                    class="text-[11.5px] font-medium pt-0.5"
                    x-text="statusText"
                ></p>
            </div>
        @endif

        @if ($notifikasi->isEmpty())
            <x-card>
                <x-empty-state
                    icon="bell"
                    title="Belum ada notifikasi"
                    description="Pemberitahuan perubahan status laporan, progres penanganan, dan penerbitan surat akan muncul di sini."
                />
            </x-card>
        @else
            <div class="space-y-2 sm:space-y-2.5">
                @foreach ($notifikasi as $item)
                    @php
                        $isUnread = $item->read_at === null;
                    @endphp
                    <div @class([
                        'rounded-2xl p-3.5 sm:px-5 sm:py-4 flex items-start sm:items-center justify-between gap-3 transition-all shadow-soft',
                        'bg-white ring-1 ring-primary/20 hover:ring-primary/35' => $isUnread,
                        'bg-white/80 ring-1 ring-primary/[0.07] hover:bg-white hover:ring-primary/15' => ! $isUnread,
                    ])>
                        <a
                            href="{{ route('masyarakat.notifikasi.show', $item) }}"
                            class="min-w-0 flex-1 group rounded-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                        >
                            <div class="flex items-center gap-2">
                                @if ($isUnread)
                                    <span class="w-2 h-2 rounded-full bg-primary shrink-0" aria-label="Belum dibaca"></span>
                                @endif
                                <p @class([
                                    'text-sm group-hover:text-primary transition-colors line-clamp-1',
                                    'font-bold text-ink' => $isUnread,
                                    'font-semibold text-ink/85' => ! $isUnread,
                                ]) title="{{ $item->judul }}">
                                    {{ $item->judul }}
                                </p>
                            </div>

                            <p class="text-xs text-ink-soft leading-relaxed mt-1 line-clamp-2">
                                {{ $item->pesan }}
                            </p>

                            <p class="text-[11px] text-ink-muted mt-1.5 tabular-nums">
                                {{ $item->created_at?->diffForHumans() }}
                            </p>
                        </a>

                        <div class="flex items-center gap-1.5 shrink-0">
                            @if ($item->url)
                                <x-button :href="route('masyarakat.notifikasi.show', $item)" variant="{{ $isUnread ? 'secondary' : 'outline' }}" size="sm" icon="arrow-up-right">
                                    <span class="hidden sm:inline">Buka</span>
                                </x-button>
                            @elseif ($isUnread)
                                <x-button :href="route('masyarakat.notifikasi.show', $item)" variant="secondary" size="sm" icon="check" title="Tandai Dibaca">
                                    <span class="hidden sm:inline">Tandai Dibaca</span>
                                </x-button>
                            @endif

                            <form method="POST" action="{{ route('masyarakat.notifikasi.destroy', $item) }}" onsubmit="return confirm('Hapus notifikasi ini?')">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    aria-label="Hapus notifikasi"
                                    title="Hapus notifikasi"
                                    class="w-8 h-8 rounded-full inline-flex items-center justify-center text-ink-muted hover:text-danger hover:bg-danger/10 transition cursor-pointer"
                                >
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($notifikasi->hasPages())
                <div class="pt-2">
                    {{ $notifikasi->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
