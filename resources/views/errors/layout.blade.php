<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/x-icon" href="{{ asset('sigap.ico') }}">
    <link rel="shortcut icon" href="{{ asset('sigap.ico') }}">
    <title>@yield('code', 'Error') — @yield('title', 'Kendala Halaman') | SIGAP</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @endif

    <style>
        body {
            font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
            background-color: #F1F5EE;
            color: #0F1A14;
        }
        .font-heading {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        }
        .sigap-error-pattern {
            background-image:
                radial-gradient(circle at 12% 18%, rgba(27, 94, 59, 0.11), transparent 36%),
                radial-gradient(circle at 88% 82%, rgba(167, 201, 87, 0.22), transparent 40%),
                radial-gradient(rgba(27, 94, 59, 0.08) 1px, transparent 1px);
            background-size: 100% 100%, 100% 100%, 24px 24px;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between sigap-error-pattern antialiased selection:bg-[#E7F1E9] selection:text-[#1B5E3B]">
    {{-- Header Minimal (aman tanpa DB) --}}
    <header class="w-full max-w-5xl mx-auto px-4 sm:px-6 pt-6 flex items-center justify-between gap-4">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 group">
            <img
                src="{{ asset('images/logo/sigap.png') }}"
                alt="Logo SIGAP"
                class="w-9 h-9 rounded-xl object-contain bg-white p-1 shadow-sm ring-1 ring-[#1B5E3B]/15"
            >
            <div class="leading-tight">
                <span class="font-heading text-base font-extrabold tracking-tight text-[#0F1A14] group-hover:text-[#1B5E3B] transition-colors">SIGAP</span>
                <span class="block text-[10.5px] font-medium text-[#5B6670]">Portal Desa Terpadu</span>
            </div>
        </a>

        <a href="{{ url('/') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white/90 text-xs font-semibold text-[#1B5E3B] ring-1 ring-[#1B5E3B]/15 hover:bg-white shadow-sm transition">
            <span>Beranda</span>
        </a>
    </header>

    {{-- Konten Error Utama --}}
    <main class="w-full max-w-4xl mx-auto px-4 sm:px-6 py-10 flex-1 flex items-center justify-center">
        <div class="w-full rounded-[28px] bg-white/95 backdrop-blur-xl ring-1 ring-[#1B5E3B]/10 shadow-[0_24px_56px_-16px_rgba(15,61,38,0.18)] overflow-hidden grid grid-cols-1 md:grid-cols-12">
            {{-- Panel Kiri: Kode Error & Visual --}}
            <div class="md:col-span-5 bg-gradient-to-br from-[#0F3D26] via-[#1B5E3B] to-[#2C7A52] text-white p-7 sm:p-9 flex flex-col justify-between relative overflow-hidden">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/15 text-[11px] font-bold uppercase tracking-wider self-start">
                    <span class="w-2 h-2 rounded-full bg-[#A7C957]"></span>
                    <span>@yield('badge', 'Status Sistem')</span>
                </div>

                <div class="my-8">
                    <p class="font-heading text-6xl sm:text-7xl font-extrabold tracking-tight leading-none text-white tabular-nums">
                        @yield('code', '500')
                    </p>
                    <p class="mt-3 text-xs sm:text-sm font-medium text-white/80 leading-relaxed">
                        @yield('side_note', 'Sistem Informasi Geografis & Aspirasi Publik Desa')
                    </p>
                </div>

                <div class="pt-4 border-t border-white/15 text-[11px] text-white/75">
                    Butuh bantuan cepat? Coba kunjungi <a href="{{ url('/tanya-sigap') }}" class="font-semibold text-[#A7C957] underline underline-offset-2">Halaman SIGAP</a>.
                </div>
            </div>

            {{-- Panel Kanan: Penjelasan & Aksi Pemulihan --}}
            <div class="md:col-span-7 p-7 sm:p-10 flex flex-col justify-between space-y-6">
                <div class="space-y-3">
                    <h1 class="font-heading text-2xl sm:text-[28px] font-extrabold tracking-tight text-[#0F1A14] leading-tight">
                        @yield('heading', 'Terjadi Kendala')
                    </h1>
                    <p class="text-sm sm:text-[15px] text-[#5B6670] leading-relaxed">
                        @yield('message', 'Halaman yang Anda minta tidak dapat ditampilkan saat ini.')
                    </p>

                    @hasSection('hint')
                        <div class="mt-4 rounded-2xl bg-[#F0F6F1] ring-1 ring-[#1B5E3B]/10 px-4 py-3 text-xs text-[#0F1A14] leading-relaxed">
                            <strong class="font-semibold text-[#1B5E3B]">Saran langkah:</strong>
                            <span class="text-[#5B6670]">@yield('hint')</span>
                        </div>
                    @endif
                </div>

                <div class="space-y-4">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <a
                            href="{{ url('/') }}"
                            class="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-full bg-[#1B5E3B] hover:bg-[#0F3D26] text-white text-xs sm:text-sm font-semibold shadow-sm transition"
                        >
                            <span>Kembali ke Beranda</span>
                        </a>

                        @hasSection('custom_action')
                            @yield('custom_action')
                        @else
                            <button
                                type="button"
                                onclick="window.history.length > 1 ? window.history.back() : window.location.assign('{{ url('/') }}')"
                                class="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-full bg-white hover:bg-[#F0F6F1] text-[#0F1A14] text-xs sm:text-sm font-semibold ring-1 ring-[#1B5E3B]/15 transition cursor-pointer"
                            >
                                <span>Halaman Sebelumnya</span>
                            </button>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-[#1B5E3B]/10 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-[#5B6670]">
                        <span class="font-semibold text-[#0F1A14]">Tautan cepat:</span>
                        <a href="{{ url('/peta-desa') }}" class="hover:text-[#1B5E3B] hover:underline">Peta Desa</a>
                        <a href="{{ url('/laporan-publik') }}" class="hover:text-[#1B5E3B] hover:underline">Laporan Publik</a>
                        <a href="{{ url('/informasi-desa') }}" class="hover:text-[#1B5E3B] hover:underline">Informasi Desa</a>
                        <a href="{{ url('/tanya-sigap') }}" class="hover:text-[#1B5E3B] hover:underline">Tanya SIGAP</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    {{-- Footer Minimal --}}
    <footer class="w-full max-w-5xl mx-auto px-4 sm:px-6 pb-6 text-center text-[11px] text-[#98A2AC]">
        SIGAP — Sistem Informasi Geografis dan Aspirasi Publik Desa &copy; {{ date('Y') }}
    </footer>
</body>
</html>
