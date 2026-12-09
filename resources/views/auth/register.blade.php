@extends('layouts.guest')

@section('title', 'Daftar Akun Warga — SIGAP')
@section('auth_image', asset('images/landing/footer.jpg'))
@section('auth_eyebrow', 'Registrasi Warga Desa')
@section('auth_heading', 'Bergabung dengan SIGAP')
@section('auth_subheading', 'Daftarkan NIK Anda untuk mengurus surat digital dari rumah dan memantau laporan lingkungan secara transparan.')

@section('content')
    @php
        $googleConfigured = filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));

        $initialStep = (int) old('step', 1);
        if ($errors->hasAny(['nik', 'name'])) {
            $initialStep = 1;
        } elseif ($errors->hasAny(['email', 'no_hp'])) {
            $initialStep = 2;
        } elseif ($errors->hasAny(['password', 'password_confirmation'])) {
            $initialStep = 3;
        }
        $initialStep = max(1, min(3, $initialStep));
    @endphp

    {{-- Header --}}
    <div class="mb-5 text-center">
        <div class="mx-auto mb-2.5 inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-primary-softer text-primary ring-1 ring-primary/15 shadow-xs">
            <i data-lucide="user-plus" class="h-5 w-5"></i>
        </div>
        <h1 class="font-heading text-2xl font-extrabold tracking-tightest text-ink sm:text-[26px]">
            Buat Akun SIGAP
        </h1>
        <p class="mt-1 text-[13px] text-ink-soft sm:text-sm">
            Lengkapi pendaftaran 3 langkah singkat atau lewat Google.
        </p>
    </div>

    {{-- Google OAuth & Divider (tampil di Langkah 1 agar tinggi kartu tetap seimbang dengan Login) --}}
    <div id="registerSocialWrap" class="{{ $initialStep === 1 ? '' : 'hidden' }}">
        <a
            href="{{ route('auth.google') }}"
            class="flex h-11 w-full items-center justify-center gap-2.5 rounded-full bg-white text-sm font-semibold text-ink ring-1 ring-primary/[0.14] shadow-soft transition-all hover:-translate-y-0.5 hover:bg-primary-softer/40 hover:shadow-lift active:scale-[0.99]"
        >
            <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z" />
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z" />
                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z" />
                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z" />
            </svg>
            <span>Daftar Cepat dengan Google</span>
        </a>

        @if (! $googleConfigured)
            <p class="mt-2 text-center text-[11px] font-medium text-warning">Google OAuth belum dikonfigurasi pada server.</p>
        @endif

        <div class="relative my-4">
            <div class="absolute inset-0 flex items-center" aria-hidden="true">
                <div class="w-full border-t border-primary/[0.1]"></div>
            </div>
            <div class="relative flex justify-center">
                <span class="bg-white px-3 text-[10px] font-bold uppercase tracking-[0.08em] text-ink-muted">atau isi formulir</span>
            </div>
        </div>
    </div>

    {{-- Alert Validasi Klien --}}
    <div id="registerInlineAlert" class="mb-3.5 hidden items-center gap-2 rounded-2xl bg-danger/10 px-3.5 py-2.5 text-xs font-medium text-danger ring-1 ring-danger/20" role="alert">
        <i data-lucide="alert-circle" class="h-4 w-4 shrink-0"></i>
        <span id="registerInlineAlertText"></span>
    </div>

    {{-- FORM 3-STEP RINGKAS (2 kolom/input per langkah agar tinggi sama dengan Login) --}}
    <form method="POST" action="{{ route('register') }}" id="registerForm" class="space-y-4" novalidate>
        @csrf
        <input type="hidden" name="step" id="stepField" value="{{ $initialStep }}">

        {{-- Indikator 3 Langkah --}}
        <div class="flex items-center gap-2">
            <div class="flex items-center gap-1.5" data-step-badge="1">
                <span class="step-dot flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold transition-all duration-300">1</span>
                <span class="step-label text-[11px] font-semibold transition-colors duration-300">Identitas</span>
            </div>
            <div class="step-line h-[2px] flex-1 rounded-full transition-all duration-300" data-step-line="1"></div>
            <div class="flex items-center gap-1.5" data-step-badge="2">
                <span class="step-dot flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold transition-all duration-300">2</span>
                <span class="step-label text-[11px] font-semibold transition-colors duration-300">Kontak</span>
            </div>
            <div class="step-line h-[2px] flex-1 rounded-full transition-all duration-300" data-step-line="2"></div>
            <div class="flex items-center gap-1.5" data-step-badge="3">
                <span class="step-dot flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold transition-all duration-300">3</span>
                <span class="step-label text-[11px] font-semibold transition-colors duration-300">Keamanan</span>
            </div>
        </div>

        {{-- LANGKAH 1: Identitas KTP & Nama --}}
        <div id="step1" class="{{ $initialStep === 1 ? '' : 'hidden' }} space-y-3.5">
            <x-input
                label="Nomor KTP (NIK)"
                name="nik"
                inputmode="numeric"
                maxlength="16"
                autocomplete="off"
                placeholder="16 digit angka sesuai KTP"
                value="{{ old('nik') }}"
            />
            <x-input
                label="Nama Lengkap"
                name="name"
                placeholder="Contoh: Budi Santoso"
                autocomplete="name"
                value="{{ old('name') }}"
            />

            <x-button
                type="button"
                variant="primary"
                size="lg"
                class="w-full"
                onclick="registerNextFromStep1()"
            >
                <span>Lanjut: Kontak</span>
                <i data-lucide="arrow-right" class="h-4 w-4"></i>
            </x-button>
        </div>

        {{-- LANGKAH 2: Kontak Warga --}}
        <div id="step2" class="{{ $initialStep === 2 ? '' : 'hidden' }} space-y-3.5">
            <div class="flex items-center gap-3 rounded-2xl bg-primary-softer/80 px-4 py-2.5 ring-1 ring-primary/[0.08]">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-light text-primary">
                    <i data-lucide="id-card" class="h-4 w-4"></i>
                </span>
                <p id="step1Summary" class="min-w-0 flex-1 truncate text-xs font-semibold text-ink"></p>
                <button type="button" onclick="registerSetStep(1)" class="shrink-0 text-[11px] font-semibold text-primary hover:underline">
                    Ubah
                </button>
            </div>

            <x-input
                label="Alamat Email"
                name="email"
                type="email"
                inputmode="email"
                autocapitalize="none"
                spellcheck="false"
                autocomplete="email"
                placeholder="nama@email.com"
                value="{{ old('email') }}"
            />
            <x-input
                label="Nomor HP / WhatsApp"
                name="no_hp"
                type="tel"
                inputmode="tel"
                autocomplete="tel"
                placeholder="08xxxxxxxxxx (opsional)"
                value="{{ old('no_hp') }}"
            />

            <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:items-center sm:gap-3">
                <x-button
                    type="button"
                    variant="outline"
                    size="lg"
                    class="w-full sm:w-auto shrink-0 whitespace-nowrap"
                    onclick="registerSetStep(1)"
                >
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    <span>Kembali</span>
                </x-button>
                <x-button
                    type="button"
                    variant="primary"
                    size="lg"
                    class="w-full sm:flex-1 whitespace-nowrap"
                    onclick="registerNextFromStep2()"
                >
                    <span>Lanjut: Keamanan</span>
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </x-button>
            </div>
        </div>

        {{-- LANGKAH 3: Keamanan Akun --}}
        <div id="step3" class="{{ $initialStep === 3 ? '' : 'hidden' }} space-y-3.5">
            <div class="flex items-center gap-3 rounded-2xl bg-primary-softer/80 px-4 py-2.5 ring-1 ring-primary/[0.08]">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-light text-primary">
                    <i data-lucide="badge-check" class="h-4 w-4"></i>
                </span>
                <p id="step2Summary" class="min-w-0 flex-1 truncate text-xs font-semibold text-ink"></p>
                <button type="button" onclick="registerSetStep(2)" class="shrink-0 text-[11px] font-semibold text-primary hover:underline">
                    Ubah
                </button>
            </div>

            <x-input
                label="Kata Sandi"
                name="password"
                toggleable
                placeholder="Minimal 8 karakter (huruf & angka)"
                autocomplete="new-password"
                value="{{ old('password') }}"
            />
            <x-input
                label="Konfirmasi Kata Sandi"
                name="password_confirmation"
                toggleable
                placeholder="Ulangi kata sandi"
                autocomplete="new-password"
                value="{{ old('password_confirmation') }}"
            />

            <div class="flex flex-col-reverse gap-2.5 pt-1 sm:flex-row sm:items-center sm:gap-3">
                <x-button
                    type="button"
                    variant="outline"
                    size="lg"
                    class="w-full sm:w-auto shrink-0 whitespace-nowrap"
                    onclick="registerSetStep(2)"
                >
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    <span>Kembali</span>
                </x-button>
                <x-button
                    type="submit"
                    variant="primary"
                    size="lg"
                    class="w-full sm:flex-1 whitespace-nowrap"
                >
                    <i data-lucide="user-plus" class="h-4 w-4"></i>
                    <span>Buat Akun</span>
                </x-button>
            </div>
        </div>
    </form>

    <p class="mt-5 text-center text-[13px] text-ink-soft sm:text-sm">
        Sudah terdaftar?
        <a href="{{ route('login') }}" class="font-semibold text-primary transition-colors hover:text-primary-dark hover:underline">Masuk sekarang</a>
    </p>

    <script>
        (function () {
            var initialStep = {{ $initialStep }};
            var form = document.getElementById('registerForm');
            var stepEls = {
                1: document.getElementById('step1'),
                2: document.getElementById('step2'),
                3: document.getElementById('step3'),
            };
            var socialWrap = document.getElementById('registerSocialWrap');
            var inlineAlert = document.getElementById('registerInlineAlert');
            var inlineAlertText = document.getElementById('registerInlineAlertText');

            function showInlineError(message) {
                if (inlineAlert && inlineAlertText) {
                    inlineAlertText.textContent = message;
                    inlineAlert.classList.remove('hidden');
                    inlineAlert.classList.add('flex');
                }
                if (window.SigapAlert && typeof window.SigapAlert.error === 'function') {
                    window.SigapAlert.error(message);
                }
            }

            function hideInlineError() {
                if (inlineAlert) {
                    inlineAlert.classList.add('hidden');
                    inlineAlert.classList.remove('flex');
                }
            }

            function getInput(name) {
                return form.querySelector('input[name="' + name + '"]');
            }

            function markInvalid(input, invalid) {
                input.style.boxShadow = invalid ? '0 0 0 2px rgba(220, 38, 38, 0.5)' : '';
            }

            function clearMarks() {
                form.querySelectorAll('input').forEach(function (i) { markInvalid(i, false); });
            }

            function setStepBadge(step) {
                document.querySelectorAll('[data-step-badge]').forEach(function (badge) {
                    var n = parseInt(badge.getAttribute('data-step-badge'), 10);
                    var dot = badge.querySelector('.step-dot');
                    var label = badge.querySelector('.step-label');

                    if (n === step) {
                        dot.className = 'step-dot flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gradient-to-r from-primary to-primary-mid text-white shadow-button text-[11px] font-bold transition-all duration-300';
                        label.className = 'step-label text-[11px] font-bold text-ink transition-colors duration-300';
                    } else if (n < step) {
                        dot.className = 'step-dot flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary-light text-[11px] font-bold text-primary transition-all duration-300';
                        label.className = 'step-label text-[11px] font-semibold text-ink-soft transition-colors duration-300';
                    } else {
                        dot.className = 'step-dot flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white text-[11px] font-bold text-ink-muted ring-1 ring-primary/[0.12] transition-all duration-300';
                        label.className = 'step-label text-[11px] font-semibold text-ink-muted transition-colors duration-300';
                    }
                });

                document.querySelectorAll('[data-step-line]').forEach(function (line) {
                    var lineNum = parseInt(line.getAttribute('data-step-line'), 10);
                    line.className = 'step-line h-[2px] flex-1 rounded-full transition-all duration-300 ' + (step > lineNum ? 'bg-primary/40' : 'bg-primary/10');
                });
            }

            function updateSummaries() {
                var s1 = document.getElementById('step1Summary');
                var s2 = document.getElementById('step2Summary');
                var nik = getInput('nik')?.value.trim() || '';
                var name = getInput('name')?.value.trim() || '';
                var email = getInput('email')?.value.trim() || '';

                if (s1) {
                    s1.textContent = [name, nik].filter(Boolean).join(' · ') || 'Lengkapi identitas warga';
                }
                if (s2) {
                    s2.textContent = [name, email].filter(Boolean).join(' · ') || 'Lengkapi kontak akun';
                }
            }

            function validateFields(rules) {
                var errors = [];
                var firstInvalid = null;

                rules.forEach(function (rule) {
                    var input = getInput(rule[0]);
                    if (!input) return;
                    var ok = rule[1].test(input.value.trim());
                    markInvalid(input, !ok);
                    if (!ok) {
                        errors.push(rule[2]);
                        if (!firstInvalid) firstInvalid = input;
                    }
                });

                if (firstInvalid) {
                    firstInvalid.focus();
                    showInlineError(errors[0]);
                    return false;
                }

                hideInlineError();
                return true;
            }

            window.registerSetStep = function (step) {
                var target = Math.max(1, Math.min(3, step));
                hideInlineError();
                document.getElementById('stepField').value = target;

                [1, 2, 3].forEach(function (n) {
                    if (stepEls[n]) {
                        stepEls[n].classList.toggle('hidden', n !== target);
                    }
                });

                if (socialWrap) {
                    socialWrap.classList.toggle('hidden', target !== 1);
                }

                updateSummaries();
                setStepBadge(target);
            };

            window.registerNextFromStep1 = function () {
                if (!validateFields([
                    ['nik', /^\d{16}$/, 'NIK harus 16 digit angka.'],
                    ['name', /^.{3,}$/, 'Nama lengkap minimal 3 karakter.'],
                ])) {
                    return;
                }
                window.registerSetStep(2);
            };

            window.registerNextFromStep2 = function () {
                if (!validateFields([
                    ['email', /^[^\s@]+@[^\s@]+\.[^\s@]+$/, 'Alamat email tidak valid.'],
                ])) {
                    return;
                }
                window.registerSetStep(3);
            };

            form.addEventListener('submit', function (e) {
                var password = getInput('password');
                var confirmation = getInput('password_confirmation');
                var pw = password.value;
                var confirm = confirmation.value;

                if (pw.length < 8) {
                    e.preventDefault();
                    markInvalid(password, true);
                    markInvalid(confirmation, false);
                    password.focus();
                    showInlineError('Kata sandi minimal 8 karakter.');
                    return;
                }
                if (pw !== confirm) {
                    e.preventDefault();
                    markInvalid(password, true);
                    markInvalid(confirmation, true);
                    confirmation.focus();
                    showInlineError('Konfirmasi kata sandi tidak cocok.');
                    return;
                }
                hideInlineError();
                markInvalid(password, false);
                markInvalid(confirmation, false);
            });

            document.addEventListener('DOMContentLoaded', function () {
                setStepBadge(initialStep);
                updateSummaries();
                clearMarks();
            });
        })();
    </script>
@endsection
