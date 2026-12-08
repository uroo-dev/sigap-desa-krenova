@php
    $footerImage = asset('images/landing/footer.jpg');

    $namaDesa = pengaturan('nama_desa', 'Desa Digital Terpadu');
    $alamatKantor = pengaturan('alamat_kantor', 'Jl. Balai Desa No. 1');
    $kecamatan = pengaturan('kecamatan', 'Kecamatan Contoh');
    $kabupaten = pengaturan('kabupaten', 'Kabupaten Contoh');
    $provinsi = pengaturan('provinsi', 'Jawa Tengah');
    $emailDesa = pengaturan('email_desa', 'pemdes@desacontoh.desa.id');
    $teleponDesa = pengaturan('telepon_desa', '(0291) 000000');

    $footerColumns = [
        [
            'title' => 'Tautan Cepat',
            'links' => [
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Peta Desa', 'url' => route('publik.peta')],
                ['label' => 'Laporan Publik', 'url' => route('publik.laporan')],
                ['label' => 'Informasi', 'url' => route('publik.informasi')],
            ],
        ],
        [
            'title' => 'Layanan',
            'links' => [
                ['label' => 'Layanan Surat', 'url' => route('surat.layanan.index')],
                ['label' => 'Ajukan Aspirasi', 'url' => route('publik.laporan')],
                ['label' => 'Berita & Agenda', 'url' => route('publik.informasi')],
                ['label' => 'Portal Masuk', 'url' => route('login')],
            ],
        ],
        [
            'title' => 'Legalitas',
            'links' => [
                ['label' => 'Kebijakan Privasi', 'url' => '#'],
                ['label' => 'Syarat & Ketentuan', 'url' => '#'],
                ['label' => 'Lisensi Pengguna', 'url' => '#'],
            ],
        ],
    ];

    $socialLinks = [
        [
            'label' => 'Facebook',
            'url' => '#',
            'path' => 'M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z',
        ],
        [
            'label' => 'Instagram',
            'url' => '#',
            'path' => 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z',
        ],
        [
            'label' => 'YouTube',
            'url' => '#',
            'path' => 'M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z',
        ],
    ];
@endphp

<footer class="mt-16">
    <div class="relative w-full overflow-hidden rounded-t-[2rem] text-white">
        <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('{{ $footerImage }}');"></div>
        <div class="absolute inset-0" style="background: linear-gradient(to bottom, rgba(8, 23, 14, 0.1) 0%, rgba(8, 23, 14, 0.8) 40%, rgba(8, 23, 14, 0.98) 75%, #050D08 100%);"></div>
        <div class="pointer-events-none absolute inset-0 opacity-[0.15] mix-blend-soft-light" style="background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3CfeColorMatrix type='saturate' values='0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.55'/%3E%3C/svg%3E&quot;); background-size: 140px 140px;"></div>

        <div class="relative mx-auto max-w-[1200px] px-5 pb-8 pt-[150px] sm:px-8 sm:pt-[200px] lg:px-10 lg:pt-[250px]">
            <div class="mb-12 grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_1.5fr] lg:gap-8">
                @foreach ($footerColumns as $column)
                    <div>
                        <h4 class="font-heading text-[13px] font-bold uppercase tracking-widest text-[#4ADE80]">{{ $column['title'] }}</h4>
                        <ul class="mt-5 space-y-3.5 text-[14px]">
                            @foreach ($column['links'] as $link)
                                <li>
                                    <a href="{{ $link['url'] }}" class="inline-block text-[#D1DED4] transition-all duration-300 hover:translate-x-1 hover:text-white">
                                        {{ $link['label'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach

                <div>
                    <h3 class="font-heading text-xl font-extrabold tracking-wide text-white">{{ $namaDesa }}</h3>
                    <div class="mb-6 mt-3 h-0.5 w-10 rounded-full bg-[#4ADE80]"></div>

                    <p class="mb-4 flex items-start gap-3 text-[14px] leading-relaxed text-[#D1DED4]">
                        <i data-lucide="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-[#4ADE80]"></i>
                        <span>
                            {{ $alamatKantor }}<br>
                            {{ $kecamatan }}, {{ $kabupaten }}<br>
                            {{ $provinsi }}
                        </span>
                    </p>

                    <p class="mb-3 flex items-center gap-3 text-[14px] text-[#D1DED4]">
                        <i data-lucide="mail" class="h-4 w-4 shrink-0 text-[#4ADE80]"></i>
                        <a href="mailto:{{ $emailDesa }}" class="transition-colors duration-300 hover:text-white">{{ $emailDesa }}</a>
                    </p>

                    @if ($teleponDesa)
                        <p class="mb-4 flex items-center gap-3 text-[14px] text-[#D1DED4]">
                            <i data-lucide="phone" class="h-4 w-4 shrink-0 text-[#4ADE80]"></i>
                            <span>{{ $teleponDesa }}</span>
                        </p>
                    @endif

                    <div class="mt-6 flex gap-3">
                        @foreach ($socialLinks as $social)
                            <a href="{{ $social['url'] }}" aria-label="{{ $social['label'] }}" class="flex h-10 w-10 items-center justify-center rounded-xl border border-white/10 bg-white/5 text-white backdrop-blur-sm transition-all duration-300 hover:-translate-y-1 hover:border-[#4ADE80] hover:bg-[#4ADE80] hover:text-[#050D08] hover:shadow-lg hover:shadow-[#4ADE80]/20">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="{{ $social['path'] }}" />
                                </svg>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="mb-6 h-px w-full bg-gradient-to-r from-transparent via-white/20 to-transparent"></div>

            <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-col items-start gap-5 sm:flex-row sm:items-center sm:gap-8">
                    <a href="{{ route('home') }}" class="shrink-0 transition-opacity hover:opacity-80" aria-label="{{ $namaDesa }}">
                        <x-logo variant="monochrome" size="sm" :inverted="true" />
                    </a>

                    <div class="flex items-center gap-3 text-[13px]">
                        <a href="#" class="text-white/60 transition-colors duration-300 hover:text-white">Kebijakan Privasi</a>
                        <span class="text-white/20">&bull;</span>
                        <a href="#" class="text-white/60 transition-colors duration-300 hover:text-white">Syarat &amp; Ketentuan</a>
                    </div>
                </div>

                <p class="text-[13px] text-white/50">
                    &copy; {{ date('Y') }} {{ $namaDesa }}. Desa Terhubung, Masyarakat Terlayani.
                </p>
            </div>
        </div>
    </div>
</footer>
