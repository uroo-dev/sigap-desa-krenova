@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Ubah Kata Sandi — SIGAP')
@section('page-title', 'Ubah Kata Sandi')
@section('page-subtitle', 'Ganti kata sandi akun Anda (minimal 8 karakter, kombinasi huruf dan angka)')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- Hero Profile Card --}}
        @include('masyarakat.profil._hero')

        {{-- Pill Tabs --}}
        @include('masyarakat.profil._subnav')

        <div class="fade-in space-y-4">
            {{-- Card 1: Kata Sandi --}}
            <form
                method="POST"
                action="{{ route('masyarakat.profil.password.update') }}"
                class="space-y-4"
                x-data="{
                    showCurrent: false,
                    showNew: false,
                    showConfirm: false,
                    newPassword: '',
                    get strength() {
                        const v = this.newPassword || '';
                        if (!v.length) return { pct: 0, color: '#DC2626', text: 'Lemah' };
                        let score = 0;
                        if (v.length >= 8) score++;
                        if (/[A-Z]/.test(v)) score++;
                        if (/[0-9]/.test(v)) score++;
                        if (/[^A-Za-z0-9]/.test(v)) score++;
                        const levels = [
                            { pct: 25, color: '#DC2626', text: 'Lemah' },
                            { pct: 50, color: '#E08A1E', text: 'Sedang' },
                            { pct: 75, color: '#2563EB', text: 'Kuat' },
                            { pct: 100, color: '#16A34A', text: 'Sangat Kuat' },
                        ];
                        return levels[Math.max(0, score - 1)];
                    }
                }"
            >
                @csrf
                @method('PUT')

                <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
                    <div class="flex flex-wrap items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                            <i data-lucide="lock" class="h-4 w-4"></i>
                        </div>
                        <div>
                            <h3 class="font-heading text-[15px] font-bold text-ink">Keamanan &amp; Kata Sandi</h3>
                            <p class="text-[11px] text-ink-soft">Ubah kata sandi akun Anda secara berkala</p>
                        </div>
                        <span class="ml-auto inline-flex items-center gap-1 rounded-full bg-warning/10 px-2.5 py-1 text-[10.5px] font-bold text-warning ring-1 ring-warning/15">
                            <i data-lucide="shield" class="h-3 w-3"></i>
                            Perlindungan Akun
                        </span>
                    </div>

                    <div class="p-5 space-y-4">
                        <div>
                            <label for="current_password" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-ink-soft">
                                Kata Sandi Saat Ini <span class="text-danger">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="current_password"
                                    name="current_password"
                                    :type="showCurrent ? 'text' : 'password'"
                                    required
                                    placeholder="Masukkan kata sandi lama"
                                    class="h-11 w-full rounded-xl border-2 border-primary/15 bg-white pl-3.5 pr-11 text-[14px] text-ink focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15"
                                />
                                <button
                                    type="button"
                                    @click="showCurrent = !showCurrent"
                                    class="absolute right-1 top-1/2 -translate-y-1/2 rounded-lg p-2 text-ink-muted hover:bg-canvas hover:text-primary cursor-pointer"
                                    aria-label="Tampilkan atau sembunyikan kata sandi saat ini"
                                >
                                    <i x-show="!showCurrent" data-lucide="eye" class="h-4 w-4"></i>
                                    <i x-show="showCurrent" x-cloak data-lucide="eye-off" class="h-4 w-4"></i>
                                </button>
                            </div>
                            @error('current_password')
                                <p class="mt-1.5 text-xs text-danger font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-ink-soft">
                                Kata Sandi Baru <span class="text-danger">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="password"
                                    name="password"
                                    :type="showNew ? 'text' : 'password'"
                                    x-model="newPassword"
                                    required
                                    placeholder="Minimal 8 karakter"
                                    class="h-11 w-full rounded-xl border-2 border-primary/15 bg-white pl-3.5 pr-11 text-[14px] text-ink focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15"
                                />
                                <button
                                    type="button"
                                    @click="showNew = !showNew"
                                    class="absolute right-1 top-1/2 -translate-y-1/2 rounded-lg p-2 text-ink-muted hover:bg-canvas hover:text-primary cursor-pointer"
                                    aria-label="Tampilkan atau sembunyikan kata sandi baru"
                                >
                                    <i x-show="!showNew" data-lucide="eye" class="h-4 w-4"></i>
                                    <i x-show="showNew" x-cloak data-lucide="eye-off" class="h-4 w-4"></i>
                                </button>
                            </div>

                            <div class="mt-2 flex items-center gap-2">
                                <div class="flex-1 overflow-hidden rounded-full bg-canvas" style="height: 5px;">
                                    <div
                                        class="strength-bar h-full rounded-full"
                                        :style="`width: ${strength.pct}%; background-color: ${strength.color};`"
                                    ></div>
                                </div>
                                <span
                                    class="text-[10.5px] font-semibold"
                                    :style="`color: ${strength.color};`"
                                    x-text="strength.text"
                                ></span>
                            </div>
                            <p class="mt-1.5 text-[10.5px] text-ink-muted">Gunakan kombinasi huruf besar, kecil, angka, dan simbol.</p>
                            @error('password')
                                <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-ink-soft">
                                Konfirmasi Kata Sandi <span class="text-danger">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    :type="showConfirm ? 'text' : 'password'"
                                    required
                                    placeholder="Ulangi kata sandi baru"
                                    class="h-11 w-full rounded-xl border-2 border-primary/15 bg-white pl-3.5 pr-11 text-[14px] text-ink focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15"
                                />
                                <button
                                    type="button"
                                    @click="showConfirm = !showConfirm"
                                    class="absolute right-1 top-1/2 -translate-y-1/2 rounded-lg p-2 text-ink-muted hover:bg-canvas hover:text-primary cursor-pointer"
                                    aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                >
                                    <i x-show="!showConfirm" data-lucide="eye" class="h-4 w-4"></i>
                                    <i x-show="showConfirm" x-cloak data-lucide="eye-off" class="h-4 w-4"></i>
                                </button>
                            </div>
                        </div>

                        <div class="flex justify-end pt-2 border-t border-primary/[0.06]">
                            <x-button type="submit" variant="primary" size="md" icon="key-round">Simpan Kata Sandi</x-button>
                        </div>
                    </div>
                </div>
            </form>

            {{-- Card 2: Sesi Aktif --}}
            <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
                <div class="flex items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-info/10 text-info ring-1 ring-info/15">
                        <i data-lucide="monitor" class="h-4 w-4"></i>
                    </div>
                    <div>
                        <h3 class="font-heading text-[15px] font-bold text-ink">Sesi Aktif</h3>
                        <p class="text-[11px] text-ink-soft">Perangkat yang sedang login ke akun Anda</p>
                    </div>
                </div>

                @if ($sessions->isEmpty())
                    <div class="p-5 text-xs text-ink-soft">
                        Sesi perangkat saat ini sedang aktif. Riwayat sesi perangkat lain tampil ketika menggunakan penyimpanan sesi database.
                    </div>
                @else
                    <div class="divide-y divide-primary/[0.06]">
                        @foreach ($sessions as $sesi)
                            <div class="flex items-center gap-3 p-5">
                                <div @class([
                                    'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1',
                                    'bg-primary/10 text-primary ring-primary/15' => $sesi['is_current'],
                                    'bg-canvas text-ink-muted ring-primary/[0.06]' => ! $sesi['is_current'],
                                ])>
                                    <i data-lucide="{{ $sesi['is_mobile'] ? 'smartphone' : 'laptop' }}" class="h-4 w-4"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="text-[13px] font-semibold text-ink">{{ $sesi['device'] }}</p>
                                        @if ($sesi['is_current'])
                                            <span class="rounded-full bg-success/10 px-2 py-0.5 text-[10px] font-bold text-success ring-1 ring-success/15">Aktif</span>
                                        @else
                                            <span class="rounded-full bg-canvas px-2 py-0.5 text-[10px] font-bold text-ink-muted ring-1 ring-primary/[0.06]">{{ $sesi['last_active'] }}</span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-ink-muted tabular-nums">
                                        IP {{ $sesi['ip'] }} &bull; {{ $sesi['is_current'] ? 'Sekarang' : $sesi['last_active'] }}
                                    </p>
                                </div>

                                @if (! $sesi['is_current'])
                                    <form method="POST" action="{{ route('masyarakat.profil.sessions.destroy', $sesi['id']) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg p-2 text-ink-muted transition hover:bg-danger/10 hover:text-danger cursor-pointer" title="Akhiri sesi">
                                            <i data-lucide="log-out" class="h-4 w-4"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if ($sessions->where('is_current', false)->isNotEmpty())
                        <div class="border-t border-primary/[0.06] bg-canvas/40 px-5 py-3">
                            <form method="POST" action="{{ route('masyarakat.profil.sessions.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-full bg-danger/10 px-4 text-[12px] font-semibold text-danger ring-1 ring-danger/20 transition hover:bg-danger/15 cursor-pointer">
                                    <i data-lucide="shield-off" class="h-3.5 w-3.5"></i> Akhiri Semua Sesi Lain
                                </button>
                            </form>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection
