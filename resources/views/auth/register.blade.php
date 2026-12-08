@extends('layouts.guest')

@section('title', 'Daftar Akun Warga — SIGAP')

@section('content')
    {{-- Header --}}
    <div class="mb-8 text-center">
        <h1 class="font-heading text-2xl sm:text-[28px] font-extrabold tracking-tightest text-ink">
            Buat Akun SIGAP
        </h1>
        <p class="mt-2 text-[13px] sm:text-sm text-ink-soft">
            Lengkapi data di bawah untuk mulai menggunakan layanan desa.
        </p>
    </div>

    {{-- Google OAuth --}}
    @php
        $googleConfigured = filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    @endphp

    <a
        href="{{ route('auth.google') }}"
        class="flex h-12 w-full items-center justify-center gap-2.5 rounded-full bg-white text-sm font-semibold text-ink ring-1 ring-primary/[0.12] shadow-soft transition-all hover:-translate-y-0.5 hover:shadow-lift active:scale-[0.99]"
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
        <p class="mt-2.5 text-center text-[11px] font-medium text-warning">Google OAuth belum dikonfigurasi pada server.</p>
    @endif

    {{-- Divider --}}
    <div class="relative my-7">
        <div class="absolute inset-0 flex items-center">
            <div class="w-full border-t border-primary/[0.08]"></div>
        </div>
        <div class="relative flex justify-center">
            <span class="px-3 text-[10px] font-bold uppercase tracking-[0.08em] text-ink-muted">atau isi formulir</span>
        </div>
    </div>

    {{-- FORM 2-STEP --}}
    <form method="POST" action="{{ route('register') }}" id="registerForm" class="space-y-5" novalidate>
        @csrf
        <input type="hidden" name="step" id="stepField" value="{{ old('step', 1) }}">

        {{-- Step Indicator --}}
        <div class="flex items-center gap-2.5">
            <div class="flex items-center gap-2" data-step-badge="1">
                <span class="step-dot flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[11px] font-bold transition-all duration-300">1</span>
                <span class="step-label text-[11px] font-semibold transition-colors duration-300">Identitas</span>
            </div>
            <div class="step-line h-[2px] flex-1 rounded-full transition-all duration-300"></div>
            <div class="flex items-center gap-2" data-step-badge="2">
                <span class="step-dot flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[11px] font-bold transition-all duration-300">2</span>
                <span class="step-label text-[11px] font-semibold transition-colors duration-300">Keamanan</span>
            </div>
        </div>

        {{-- STEP 1: Identitas Warga --}}
        <div id="step1" class="{{ old('step', 1) <= 1 ? '' : 'hidden' }} space-y-5">
            <x-input
                label="Nomor KTP (NIK)"
                name="nik"
                inputmode="numeric"
                maxlength="16"
                autocomplete="off"
                placeholder="16 digit sesuai KTP"
                helper="Hanya angka."
                value="{{ old('nik') }}"
            />
            <x-input
                label="Nama Lengkap"
                name="name"
                placeholder="Contoh: Budi Santoso"
                autocomplete="name"
                value="{{ old('name') }}"
            />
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
                placeholder="08xxxxxxxxxx"
                helper="Opsional."
                value="{{ old('no_hp') }}"
            />

            <x-button
                type="button"
                variant="primary"
                size="lg"
                class="mt-2 w-full"
                onclick="registerNextStep()"
            >
                Lanjut ke Keamanan
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </x-button>
        </div>

        {{-- STEP 2: Keamanan Akun --}}
        <div id="step2" class="{{ old('step', 1) >= 2 ? '' : 'hidden' }} space-y-5">
            {{-- Ringkasan data langkah 1 --}}
            <div class="flex items-center gap-3 rounded-2xl bg-primary-softer/80 px-4 py-3 ring-1 ring-primary/[0.08]">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary-light text-primary">
                    <i data-lucide="badge-check" class="h-5 w-5"></i>
                </span>
                <p id="step1Summary" class="min-w-0 flex-1 truncate text-[13px] font-semibold text-ink"></p>
                <button type="button" onclick="registerSetStep(1)" class="shrink-0 text-[11px] font-semibold text-primary hover:underline">
                    Ubah
                </button>
            </div>

            <x-input
                label="Kata Sandi"
                name="password"
                toggleable
                placeholder="Minimal 8 karakter"
                helper="Gunakan kombinasi huruf dan angka."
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

            <div class="flex flex-col-reverse gap-3 pt-1 sm:flex-row">
                <x-button
                    type="button"
                    variant="outline"
                    size="lg"
                    class="sm:w-auto"
                    onclick="registerSetStep(1)"
                >
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Kembali
                </x-button>
                <x-button
                    type="submit"
                    variant="primary"
                    size="lg"
                    class="flex-1"
                >
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    Buat Akun
                </x-button>
            </div>
        </div>
    </form>

    <p class="mt-8 text-center text-[13px] sm:text-sm text-ink-soft">
        Sudah terdaftar?
        <a href="{{ route('login') }}" class="font-semibold text-primary transition-colors hover:text-primary-dark hover:underline">Masuk sekarang</a>
    </p>

    <script>
        (function () {
            var initialStep = {{ (int) old('step', 1) }};
            var form = document.getElementById('registerForm');
            var step1 = document.getElementById('step1');
            var step2 = document.getElementById('step2');

            function getInput(name) {
                return form.querySelector('input[name="' + name + '"]');
            }

            function markInvalid(input, invalid) {
                if (invalid) {
                    input.style.boxShadow = '0 0 0 2px rgba(220, 38, 38, 0.5)';
                } else {
                    input.style.boxShadow = '';
                }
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
                        dot.className = 'step-dot flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gradient-to-r from-primary to-primary-mid text-white shadow-button text-[11px] font-bold transition-all duration-300';
                        label.className = 'step-label text-[11px] font-bold text-ink transition-colors duration-300';
                    } else if (n < step) {
                        dot.className = 'step-dot flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-light text-[11px] font-bold text-primary transition-all duration-300';
                        label.className = 'step-label text-[11px] font-semibold text-ink-soft transition-colors duration-300';
                    } else {
                        dot.className = 'step-dot flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-[11px] font-bold text-ink-muted ring-1 ring-primary/[0.12] transition-all duration-300';
                        label.className = 'step-label text-[11px] font-semibold text-ink-muted transition-colors duration-300';
                    }
                });

                document.querySelectorAll('.step-line').forEach(function (line) {
                    line.className = 'step-line h-[2px] flex-1 rounded-full transition-all duration-300 ' + (step > 1 ? 'bg-primary/40' : 'bg-primary/10');
                });
            }

            function updateSummary() {
                var summary = document.getElementById('step1Summary');
                if (!summary) return;
                var parts = [];
                var name = getInput('name');
                var email = getInput('email');
                if (name && name.value.trim()) parts.push(name.value.trim());
                if (email && email.value.trim()) parts.push(email.value.trim());
                summary.textContent = parts.join(' · ') || 'Lengkapi data identitas';
            }

            window.registerSetStep = function (step) {
                document.getElementById('stepField').value = step;
                step1.classList.toggle('hidden', step !== 1);
                step2.classList.toggle('hidden', step !== 2);
                setStepBadge(step);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            };

            window.registerNextStep = function () {
                var errors = [];
                var firstInvalid = null;

                [['nik', /^\d{16}$/, 'NIK harus 16 digit angka.'],
                 ['name', /^.{3,}$/, 'Nama lengkap wajib diisi.'],
                 ['email', /^[^\s@]+@[^\s@]+\.[^\s@]+$/, 'Alamat email tidak valid.']].forEach(function (rule) {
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
                    alert(errors[0]);
                    return;
                }

                updateSummary();
                window.registerSetStep(2);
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
                    alert('Kata sandi minimal 8 karakter.');
                    return;
                }
                if (pw !== confirm) {
                    e.preventDefault();
                    markInvalid(password, true);
                    markInvalid(confirmation, true);
                    confirmation.focus();
                    alert('Konfirmasi kata sandi tidak cocok.');
                    return;
                }
                markInvalid(password, false);
                markInvalid(confirmation, false);
            });

            document.addEventListener('DOMContentLoaded', function () {
                setStepBadge(initialStep);
                updateSummary();
                clearMarks();
            });
        })();
    </script>
@endsection
