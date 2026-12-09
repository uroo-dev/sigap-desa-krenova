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
    $devConfig = config('sigap.developer', []);
    $devTeamName = (string) ($devConfig['team_name'] ?? 'SehariJadi');
    $devRole = (string) ($devConfig['role'] ?? 'Tim Pengembang Web & Desain SIGAP');
    $devTagline = (string) ($devConfig['tagline'] ?? 'Sistem Informasi Geografis & Aspirasi Publik');
    $devMembers = collect($devConfig['members'] ?? []);
    $devPhotoRel = ltrim((string) ($devConfig['team_photo'] ?? ($devMembers->first()['foto'] ?? '')), '/');
    $devHasPhoto = $devPhotoRel !== '' && file_exists(public_path($devPhotoRel));
@endphp

<footer class="relative z-0 mt-0 w-full" x-data="{ devModalOpen: false }" x-init="$watch('devModalOpen', (open) => { document.documentElement.classList.toggle('overflow-hidden', open); document.body.classList.toggle('overflow-hidden', open); })" @keydown.escape.window="devModalOpen = false">
    <div class="relative w-full overflow-hidden text-white">
        <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('{{ $footerImage }}');"></div>
        <div class="absolute inset-0" style="background: linear-gradient(to bottom, rgba(8, 23, 14, 0) 0%, rgba(8, 23, 14, 0.22) 26%, rgba(8, 23, 14, 0.84) 54%, rgba(8, 23, 14, 0.98) 78%, #050D08 100%);"></div>
        <div class="pointer-events-none absolute inset-0 opacity-[0.15] mix-blend-soft-light" style="background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='140' height='140'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='2' stitchTiles='stitch'/%3E%3CfeColorMatrix type='saturate' values='0'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.55'/%3E%3C/svg%3E&quot;); background-size: 140px 140px;"></div>

        <div class="relative mx-auto max-w-[1200px] px-5 pb-6 pt-24 sm:px-8 sm:pb-8 sm:pt-[190px] lg:px-10 lg:pt-[240px]">
            <div class="mb-8 sm:mb-12 grid grid-cols-2 gap-6 sm:gap-8 lg:grid-cols-[1fr_1fr_1fr_1.5fr]">
                @foreach ($footerColumns as $column)
                    <div @class(['col-span-2 sm:col-span-1' => $loop->last])>
                        <h4 class="font-heading text-xs sm:text-[13px] font-bold uppercase tracking-widest text-[#4ADE80]">{{ $column['title'] }}</h4>
                        <ul class="mt-3 sm:mt-5 space-y-2.5 sm:space-y-3.5 text-[13px] sm:text-[14px]">
                            @foreach ($column['links'] as $link)
                                <li>
                                    <a href="{{ $link['url'] }}" class="inline-block text-[#D1DED4] transition-all duration-300 hover:translate-x-1 hover:text-white">
                                        {{ $link['label'] }}
                                    </a>
                                </li>
                            @endforeach
                            @if ($column['title'] === 'Legalitas')
                                <li class="relative pt-0.5">
                <button
                    type="button"
                    @click="devModalOpen = true; $nextTick(() => window.lucide?.createIcons?.())"
                    aria-haspopup="dialog"
                    :aria-expanded="devModalOpen.toString()"
                    class="group/dev relative inline-flex items-center gap-1.5 text-left text-[#D1DED4] transition-all duration-300 hover:translate-x-1 hover:text-[#4ADE80] focus-visible:outline-none focus-visible:text-[#4ADE80] cursor-pointer"
                >
                                        <i data-lucide="code-2" class="h-3.5 w-3.5 text-[#4ADE80]"></i>
                                        <span>Tim Developer</span>
                                        <span
                                            role="tooltip"
                                            class="pointer-events-none absolute bottom-full left-0 z-30 mb-2.5 whitespace-nowrap rounded-xl bg-white px-3 py-1.5 text-[11px] font-bold text-primary shadow-[0_12px_28px_-6px_rgba(5,13,8,0.5)] ring-1 ring-primary/15 opacity-0 translate-y-1 transition-all duration-200 group-hover/dev:opacity-100 group-hover/dev:translate-y-0 group-focus-visible/dev:opacity-100 group-focus-visible/dev:translate-y-0"
                                        >
                                            Klik Untuk Lihat Detail
                                            <span class="absolute left-5 top-full -mt-px h-2 w-2 rotate-45 bg-white" aria-hidden="true"></span>
                                        </span>
                                    </button>
                                </li>
                            @endif
                        </ul>
                    </div>
                @endforeach

                <div class="col-span-2 lg:col-span-1">
                    <h3 class="font-heading text-lg sm:text-xl font-extrabold tracking-wide text-white">{{ $namaDesa }}</h3>
                    <div class="mb-4 sm:mb-6 mt-2 sm:mt-3 h-0.5 w-10 rounded-full bg-[#4ADE80]"></div>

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

    {{-- Modal Popup Informasi Developer --}}
    <template x-teleport="body">
        <div
            x-show="devModalOpen"
            x-cloak
            x-transition.opacity.duration.200ms
            class="fixed inset-0 z-[120] flex items-center justify-center overflow-hidden touch-none select-none bg-[#050D08]/75 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby="sigap-developer-modal-title"
            @click.self="devModalOpen = false"
        >
            <div
                x-show="devModalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                class="relative w-full max-w-md sm:max-w-lg overflow-hidden rounded-[26px] bg-gradient-to-br from-[#0F3D26] via-[#1B5E3B] to-[#134E31] text-white shadow-[0_32px_80px_-16px_rgba(5,13,8,0.65)] ring-1 ring-white/20"
            >
                {{-- Aksen Geometri Organik Lembut Sesuai Referensi --}}
                <div class="pointer-events-none absolute -left-16 -top-16 h-56 w-56 rounded-full bg-[#4ADE80]/20 blur-2xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-20 -right-14 h-64 w-64 rounded-full bg-[#86EFAC]/20 blur-2xl" aria-hidden="true"></div>
                <div class="pointer-events-none absolute right-10 top-10 h-28 w-28 rounded-full bg-white/10" aria-hidden="true"></div>

                {{-- Tombol Tutup --}}
                <button
                    type="button"
                    @click="devModalOpen = false"
                    class="absolute right-4 top-4 z-20 inline-flex h-9 w-9 items-center justify-center rounded-full bg-white/10 text-white/85 ring-1 ring-white/20 transition hover:bg-white/20 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white cursor-pointer"
                    aria-label="Tutup popup developer"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>

                <div class="relative z-10 p-5 sm:p-7">
                    {{-- Header Modal --}}
                    <div class="text-center">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.1em] text-[#A7F3D0] ring-1 ring-white/20 backdrop-blur-md">
                            <svg class="h-3.5 w-3.5 text-[#4ADE80]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m18 16 4-4-4-4" />
                                <path d="m6 8-4 4 4 4" />
                                <path d="m14.5 4-5 16" />
                            </svg>
                            <span>{{ $devTeamName }}</span>
                        </span>
                        <h3 id="sigap-developer-modal-title" class="font-heading mt-2.5 text-xl font-extrabold tracking-tight text-white sm:text-2xl">
                            Tim Developer {{ $devTeamName }}
                        </h3>
                        <p class="mt-1 text-xs text-white/80 sm:text-[13px]">
                            {{ $devTagline }}
                        </p>
                    </div>

                    {{-- Showcase Foto Grup (1:1 Utuh, Fix Ukuran Agar Tidak Bisa Digeser) --}}
                    @if ($devMembers->count() <= 1)
                        <div class="mt-4 flex justify-center">
                            <div class="relative w-[min(100%,52svh,390px)] aspect-square overflow-hidden rounded-2xl bg-gradient-to-br from-[#0B2E1C] via-[#14472D] to-[#1E6A44] ring-2 ring-white/25 shadow-xl">
                                @if ($devHasPhoto)
                                    <img
                                        src="{{ asset($devPhotoRel) }}"
                                        alt="Foto Grup Tim Developer {{ $devTeamName }}"
                                        draggable="false"
                                        class="h-full w-full select-none object-cover object-center"
                                    >
                                    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-[#061C11]/85 via-[#061C11]/30 to-transparent"></div>
                                @else
                                    <div
                                        class="pointer-events-none absolute inset-0 opacity-20"
                                        style="background-image: radial-gradient(rgba(255,255,255,0.35) 1px, transparent 1px); background-size: 20px 20px;"
                                        aria-hidden="true"
                                    ></div>
                                    <div class="relative flex h-full w-full flex-col items-center justify-center px-6 text-center">
                                        <div class="flex h-20 w-20 items-center justify-center rounded-3xl bg-white/95 p-3 shadow-soft ring-2 ring-white/40 sm:h-24 sm:w-24">
                                            <img src="{{ asset('images/logo/sigap.png') }}" alt="{{ $devTeamName }}" draggable="false" class="h-full w-full object-contain">
                                        </div>
                                        <p class="font-heading mt-4 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                                            {{ $devTeamName }}
                                        </p>
                                        <p class="mt-1 text-xs font-medium text-[#A7F3D0] sm:text-sm">
                                            {{ $devRole }}
                                        </p>
                                    </div>
                                @endif

                                <div class="absolute bottom-3 left-3.5 right-3.5 flex flex-wrap items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold text-white ring-1 ring-white/25 backdrop-blur-md">
                                        <span class="h-2 w-2 rounded-full bg-[#4ADE80]"></span>
                                        <span>{{ $devTeamName }}</span>
                                    </span>
                                    <span class="rounded-full bg-black/35 px-3 py-1 text-[11px] font-medium text-white/90 backdrop-blur-md">
                                        {{ $devRole }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @else
                        {{-- Grid Kartu Profil Bila Anggota Diisi Terpisah --}}
                        <div @class([
                            'mt-6 grid gap-4',
                            'grid-cols-1 sm:grid-cols-2' => $devMembers->count() === 2,
                            'grid-cols-1 sm:grid-cols-2 md:grid-cols-3' => $devMembers->count() >= 3,
                        ])>
                            @foreach ($devMembers as $member)
                                @php
                                    $memberName = (string) ($member['name'] ?? $devTeamName);
                                    $memberRole = (string) ($member['role'] ?? 'Developer');
                                    $memberStack = (string) ($member['stack'] ?? '');
                                    $memberEmail = (string) ($member['email'] ?? '');
                                    $memberFotoRel = ltrim((string) ($member['foto'] ?? ''), '/');
                                    $memberHasFoto = $memberFotoRel !== '' && file_exists(public_path($memberFotoRel));
                                    $memberInitials = collect(explode(' ', trim(preg_replace('/\([^)]*\)/', '', $memberName))))
                                        ->filter()
                                        ->take(2)
                                        ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('') ?: 'SJ';
                                @endphp
                                <div class="flex flex-col items-center rounded-2xl bg-white/10 p-5 text-center ring-1 ring-white/25 backdrop-blur-md">
                                    @if ($memberHasFoto)
                                        <img
                                            src="{{ asset($memberFotoRel) }}"
                                            alt="{{ $memberName }}"
                                            class="h-36 w-full rounded-2xl object-cover ring-2 ring-white/40 shadow-soft"
                                        >
                                    @else
                                        <div class="relative flex h-28 w-28 items-center justify-center rounded-2xl bg-gradient-to-br from-white/95 to-[#E6F4EC] text-primary ring-2 ring-white/40 shadow-soft">
                                            <span class="font-heading text-2xl font-extrabold tracking-tight">{{ $memberInitials }}</span>
                                            <img
                                                src="{{ asset('images/logo/sigap.png') }}"
                                                alt="SIGAP"
                                                class="absolute -bottom-2 -right-2 h-7 w-7 rounded-full bg-white p-1 object-contain ring-1 ring-primary/15 shadow-xs"
                                            >
                                        </div>
                                    @endif

                                    <h4 class="font-heading mt-4 text-base font-extrabold text-white">
                                        {{ $memberName }}
                                    </h4>
                                    <span class="mt-1 inline-flex items-center rounded-full bg-[#4ADE80]/20 px-2.5 py-0.5 text-[11px] font-bold text-[#A7F3D0] ring-1 ring-[#4ADE80]/30">
                                        {{ $memberRole }}
                                    </span>

                                    @if ($memberStack !== '')
                                        <p class="mt-2.5 text-[11.5px] leading-relaxed text-white/80">
                                            {{ $memberStack }}
                                        </p>
                                    @endif

                                    @if ($memberEmail !== '')
                                        <a
                                            href="mailto:{{ $memberEmail }}"
                                            class="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-[#A7F3D0] transition hover:text-white hover:underline"
                                        >
                                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect width="20" height="16" x="2" y="4" rx="2" />
                                                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
                                            </svg>
                                            <span>{{ $memberEmail }}</span>
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Tombol Aksi Bawah --}}
                    <div class="mt-6 flex justify-center">
                        <button
                            type="button"
                            @click="devModalOpen = false"
                            class="inline-flex h-10 items-center justify-center gap-2 rounded-full bg-white px-7 text-xs font-bold text-primary shadow-soft transition hover:-translate-y-0.5 hover:bg-[#ECFDF5] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white cursor-pointer"
                        >
                            <span>Tutup</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</footer>
