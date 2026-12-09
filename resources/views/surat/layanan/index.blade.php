@extends('layouts.app')

@section('title', 'Layanan Surat Mandiri — SIGAP')

@section('content')
    @php
        $statsData = $stats ?? [
            'total_jenis' => $jenisAktif->count(),
            'total_pengajuan' => $riwayatSurat->total(),
            'proses' => 0,
            'terbit' => 0,
        ];
        $statusTabs = [
            '' => 'Semua',
            'proses' => 'Proses',
            'terbit' => 'Terbit',
            'ditolak' => 'Ditolak / Draf',
        ];
        $hasHistoryFilter = ($statusFilter ?? '') !== '' || ($search ?? '') !== '';
    @endphp

    <div
        class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10 space-y-8"
        x-data="{
            cariSurat: '',
            kategoriSurat: 'semua',
            matchesCard(nama, deskripsi, kategori) {
                const katOk = this.kategoriSurat === 'semua' || this.kategoriSurat === kategori;
                const q = this.cariSurat.trim().toLowerCase();
                if (!q) return katOk;
                return katOk && (nama.includes(q) || deskripsi.includes(q));
            },
            hasVisibleCards() {
                const cards = this.$el.querySelectorAll('[data-surat-card]');
                for (const c of cards) {
                    if (c.style.display !== 'none') return true;
                }
                return cards.length === 0;
            }
        }"
    >
        {{-- Hero Header Layanan Surat --}}
        <div
            class="rounded-[24px] sm:rounded-[26px] bg-primary-dark text-white p-5 sm:p-8 sigap-shadow-green-card ring-1 ring-white/15 relative overflow-hidden"
            style="background-color: #0f3d26; background-image: radial-gradient(rgba(255,255,255,0.12) 1px, transparent 1px), linear-gradient(135deg, #0f3d26 0%, #1b5e3b 52%, #2c7a52 100%); background-size: 20px 20px, 100% 100%;"
            data-gsap="fade-up"
        >
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-center">
                <div class="lg:col-span-8 space-y-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 ring-1 ring-white/20 text-[10px] sm:text-[10.5px] font-bold uppercase tracking-[0.08em] text-white">
                        <i data-lucide="file-check-2" class="w-3.5 h-3.5 text-secondary"></i>
                        PELAYANAN ADMINISTRASI DIGITAL
                    </span>

                    <h1 class="font-heading text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tightest text-white leading-tight">
                        Layanan Surat &amp; Pratinjau PDF Live
                    </h1>

                    <p class="text-xs sm:text-sm text-white/90 leading-relaxed max-w-2xl">
                        Pilih jenis surat di bawah ini, isi formulir sesuai kebutuhan, periksa pratinjau dokumen PDF secara langsung saat mengetik, dan pantau persetujuan hingga pengiriman otomatis ke WhatsApp Anda.
                    </p>

                    <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2 pt-1 text-[11.5px] sm:text-xs font-medium text-white/95">
                        <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl sm:rounded-full bg-white/12 ring-1 ring-white/15">
                            <span class="w-4 h-4 rounded-full bg-secondary text-primary-dark font-extrabold text-[10px] inline-flex items-center justify-center shrink-0">1</span>
                            <span>Isi &amp; Pratinjau PDF Live</span>
                        </span>
                        <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl sm:rounded-full bg-white/12 ring-1 ring-white/15">
                            <span class="w-4 h-4 rounded-full bg-secondary text-primary-dark font-extrabold text-[10px] inline-flex items-center justify-center shrink-0">2</span>
                            <span>Persetujuan RT / Kepala Desa</span>
                        </span>
                        <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl sm:rounded-full bg-white/12 ring-1 ring-white/15">
                            <span class="w-4 h-4 rounded-full bg-secondary text-primary-dark font-extrabold text-[10px] inline-flex items-center justify-center shrink-0">3</span>
                            <span>Terbit Otomatis + QR &amp; Kirim WA</span>
                        </span>
                    </div>
                </div>

                <div class="lg:col-span-4 flex flex-col gap-3">
                    <div class="grid grid-cols-3 gap-2 sm:gap-2.5">
                        <div class="rounded-2xl bg-white/15 backdrop-blur-md ring-1 ring-white/20 p-2.5 sm:p-3.5 text-center">
                            <p class="font-heading text-xl sm:text-2xl font-extrabold text-white tabular-nums">{{ number_format($statsData['total_jenis'], 0, ',', '.') }}</p>
                            <p class="text-[10.5px] sm:text-[11px] font-semibold text-white/85 mt-0.5 leading-tight">Jenis Surat</p>
                        </div>
                        <div class="rounded-2xl bg-white/15 backdrop-blur-md ring-1 ring-white/20 p-2.5 sm:p-3.5 text-center">
                            <p class="font-heading text-xl sm:text-2xl font-extrabold text-white tabular-nums">{{ number_format($statsData['proses'], 0, ',', '.') }}</p>
                            <p class="text-[10.5px] sm:text-[11px] font-semibold text-white/85 mt-0.5 leading-tight">Diproses</p>
                        </div>
                        <div class="rounded-2xl bg-white/15 backdrop-blur-md ring-1 ring-white/20 p-2.5 sm:p-3.5 text-center">
                            <p class="font-heading text-xl sm:text-2xl font-extrabold text-white tabular-nums">{{ number_format($statsData['terbit'], 0, ',', '.') }}</p>
                            <p class="text-[10.5px] sm:text-[11px] font-semibold text-white/85 mt-0.5 leading-tight">Terbit Resmi</p>
                        </div>
                    </div>

                    @if (auth()->user()?->hasRole('admin'))
                        <x-button :href="route('admin.jenis-surat.index')" variant="secondary" size="md" icon="file-pen-line" class="w-full justify-center bg-white text-primary hover:bg-primary-light border-0">
                            Kelola Template PDF (Admin)
                        </x-button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Katalog Layanan Surat Tersedia --}}
        <section class="space-y-4 sm:space-y-5" data-gsap="fade-up">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs uppercase tracking-[0.08em] text-[10.5px] font-bold">
                        KATALOG SURAT DESA
                    </span>
                    <h2 class="font-heading text-2xl sm:text-[28px] font-extrabold tracking-tightest text-ink mt-2">
                        1. Pilih Jenis Layanan Surat
                    </h2>
                    <p class="text-sm text-[#283830] mt-1">
                        Klik <strong>Isi Form</strong> untuk mengisi formulir beserta pratinjau dokumen PDF DomPDF asli secara langsung.
                    </p>
                </div>

                @if ($jenisAktif->isNotEmpty())
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto">
                        <div class="relative flex-1 sm:min-w-[230px]">
                            <i data-lucide="search" class="w-4 h-4 text-[#4A5A52] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            <input
                                type="search"
                                x-model="cariSurat"
                                placeholder="Cari nama atau keperluan surat..."
                                class="w-full h-10 pl-10 pr-4 rounded-full bg-white ring-1 ring-primary/[0.16] shadow-soft text-sm text-ink placeholder-[#5B6670] focus:outline-none focus:ring-2 focus:ring-primary/35"
                            >
                        </div>

                        <div class="flex items-center gap-1 p-1 rounded-full bg-white ring-1 ring-primary/[0.14] shadow-soft overflow-x-auto no-scrollbar max-w-full">
                            @foreach ([
                                'semua' => 'Semua',
                                'kependudukan' => 'Kependudukan',
                                'ekonomi' => 'Usaha',
                                'sosial' => 'Sosial & Sipil',
                                'kepolisian' => 'Kepolisian',
                            ] as $katKey => $katLbl)
                                <button
                                    type="button"
                                    @click="kategoriSurat = '{{ $katKey }}'"
                                    :class="kategoriSurat === '{{ $katKey }}' ? 'bg-primary text-white shadow-green' : 'text-[#283830] hover:text-primary'"
                                    class="px-3 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition cursor-pointer"
                                >
                                    {{ $katLbl }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            @if ($jenisAktif->isEmpty())
                <x-card>
                    <x-empty-state
                        icon="file-text"
                        title="Belum ada layanan surat aktif"
                        description="Admin desa belum mengaktifkan template jenis surat."
                    />
                </x-card>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                    @foreach ($jenisAktif as $item)
                        @php
                            $kode = (string) ($item->kode_klasifikasi ?? '');
                            $slugLower = strtolower((string) $item->slug.' '.$item->nama);
                            $katGroup = match (true) {
                                str_starts_with($kode, '517') || str_contains($slugLower, 'usaha') => 'ekonomi',
                                str_starts_with($kode, '3') || str_contains($slugLower, 'skck') || str_contains($slugLower, 'kehilangan') => 'kepolisian',
                                str_starts_with($kode, '401') || str_starts_with($kode, '472') || str_starts_with($kode, '474') || str_contains($slugLower, 'sktm') || str_contains($slugLower, 'tidak mampu') || str_contains($slugLower, 'lahir') || str_contains($slugLower, 'mati') || str_contains($slugLower, 'penghasilan') => 'sosial',
                                default => 'kependudukan',
                            };
                            $iconName = match ($katGroup) {
                                'ekonomi' => 'store',
                                'kepolisian' => 'shield-check',
                                'sosial' => 'heart-handshake',
                                default => 'home',
                            };
                            $katBadgeLabel = match ($katGroup) {
                                'ekonomi' => 'Ekonomi & UMKM',
                                'kepolisian' => 'Kepolisian & Umum',
                                'sosial' => 'Sosial & Sipil',
                                default => 'Kependudukan',
                            };
                            $syaratList = collect($item->persyaratan ?? [])->filter()->values();
                        @endphp

                        <div
                            data-surat-card
                            x-show="matchesCard(@js(strtolower($item->nama)), @js(strtolower((string) $item->deskripsi)), '{{ $katGroup }}')"
                            x-transition
                            class="group h-full rounded-[22px] sigap-batik-card p-4 sm:p-5 flex flex-col justify-between transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_20px_42px_-12px_rgba(27,94,59,0.2)] hover:ring-primary/35"
                        >
                            <div>
                                <div class="flex items-center justify-between gap-3 mb-3.5">
                                    <div class="w-11 h-11 rounded-2xl bg-[#EAF3ED] text-primary ring-1 ring-primary/14 flex items-center justify-center shrink-0 group-hover:bg-primary group-hover:text-white transition-colors">
                                        <i data-lucide="{{ $iconName }}" class="w-5 h-5"></i>
                                    </div>
                                    @if ($item->kode_klasifikasi)
                                        <x-badge tone="primary">Kode {{ $item->kode_klasifikasi }}</x-badge>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <p class="text-[10.5px] font-bold uppercase tracking-[0.06em] text-primary">
                                        {{ $katBadgeLabel }}
                                    </p>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $item->requiresKadesApproval() ? 'bg-warning/15 text-warning' : 'bg-primary-light text-primary' }}">
                                        {{ $item->alurPersetujuan()->shortLabel() }}
                                    </span>
                                </div>

                                <h3 class="font-heading text-base font-extrabold tracking-tightest text-ink group-hover:text-primary transition-colors leading-snug">
                                    {{ $item->nama }}
                                </h3>

                                <p class="text-xs sm:text-[13px] text-[#35443C] mt-1.5 line-clamp-2 leading-relaxed">
                                    {{ $item->deskripsi ?: 'Pengajuan surat keterangan resmi desa dengan pratinjau PDF live.' }}
                                </p>
                            </div>

                            <div class="mt-4 pt-3.5 border-t border-primary/[0.1] space-y-3">
                                @if ($syaratList->isNotEmpty())
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @foreach ($syaratList->take(2) as $syarat)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#F2F7F3] ring-1 ring-primary/12 text-[10.5px] font-medium text-[#283830]">
                                                <i data-lucide="check" class="w-2.5 h-2.5 text-primary shrink-0"></i>
                                                <span class="truncate max-w-[140px]">{{ $syarat }}</span>
                                            </span>
                                        @endforeach
                                        @if ($syaratList->count() > 2)
                                            <span class="px-2 py-0.5 rounded-full bg-[#F2F7F3] text-[10.5px] font-semibold text-primary">
                                                +{{ $syaratList->count() - 2 }} syarat
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                <div class="flex items-center justify-between gap-2.5">
                                    <span class="text-[11px] font-medium text-[#4A5A52] tabular-nums min-w-0">
                                        {{ count($item->effectiveFormFields()) }} kolom isian · {{ $syaratList->count() }} syarat
                                    </span>
                                    <x-button :href="route('surat.layanan.create', $item)" variant="primary" size="sm" iconEnd="arrow-right" class="shrink-0">
                                        Isi Form
                                    </x-button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Empty State Pencarian Katalog (Alpine) --}}
                <div
                    x-show="(cariSurat.trim() !== '' || kategoriSurat !== 'semua') && !Array.from($el.parentElement.querySelectorAll('[data-surat-card]')).some(c => c.style.display !== 'none')"
                    x-cloak
                    class="rounded-[22px] sigap-batik-card p-6 text-center space-y-2.5"
                >
                    <p class="font-heading text-sm font-bold text-ink">Jenis surat tidak ditemukan</p>
                    <p class="text-xs text-[#35443C]">Coba kata kunci lain atau reset filter kategori surat di atas.</p>
                    <button
                        type="button"
                        @click="cariSurat = ''; kategoriSurat = 'semua'"
                        class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-primary-light text-primary text-xs font-semibold hover:bg-primary hover:text-white transition cursor-pointer"
                    >
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i> Tampilkan Semua Jenis Surat
                    </button>
                </div>
            @endif
        </section>

        {{-- Daftar Pengajuan yang Sudah Dikirim untuk Dicek --}}
        <section class="space-y-4" data-gsap="fade-up">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs uppercase tracking-[0.08em] text-[10.5px] font-bold">
                        PELACAKAN PENGAJUAN
                    </span>
                    <h2 class="font-heading text-2xl sm:text-[28px] font-extrabold tracking-tightest text-ink mt-2">
                        2. Riwayat &amp; Pemeriksaan Surat Terkirim
                    </h2>
                    <p class="text-sm text-[#283830] mt-1">
                        Klik tombol <strong>Cek Data &amp; PDF</strong> untuk memeriksa data terkirim, status verifikasi RT/Kades, serta dokumen PDF aslinya.
                    </p>
                </div>

                {{-- Filter Tab & Search Riwayat (Responsif Mobile & Desktop) --}}
                <form method="GET" action="{{ route('surat.layanan.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-2.5 w-full lg:w-auto">
                    <div class="flex items-center gap-1 p-1 rounded-full bg-white ring-1 ring-primary/[0.14] shadow-soft overflow-x-auto no-scrollbar max-w-full">
                        @foreach ($statusTabs as $key => $label)
                            <a
                                href="{{ route('surat.layanan.index', array_filter(['q' => $search ?? null, 'status' => $key !== '' ? $key : null])) }}"
                                class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 transition {{ ($statusFilter ?? '') === $key ? 'bg-primary text-white shadow-green' : 'text-[#283830] hover:text-primary' }}"
                            >
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>

                    <input type="hidden" name="status" value="{{ $statusFilter ?? '' }}">
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <input
                            type="search"
                            name="q"
                            value="{{ $search ?? '' }}"
                            placeholder="Cari no. surat / jenis..."
                            class="h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.16] shadow-soft text-xs sm:text-sm text-ink placeholder-[#5B6670] focus:outline-none focus:ring-2 focus:ring-primary/35 flex-1 sm:w-52"
                        >
                        <x-button type="submit" variant="secondary" size="sm" icon="search" class="shrink-0">Cari</x-button>
                    </div>
                </form>
            </div>

            <div class="rounded-[24px] sigap-batik-card overflow-hidden">
                @if ($riwayatSurat->isEmpty())
                    <x-empty-state
                        icon="archive"
                        title="{{ $hasHistoryFilter ? 'Tidak ada pengajuan sesuai filter' : 'Belum ada pengajuan surat terkirim' }}"
                        description="{{ $hasHistoryFilter ? 'Ubah kata kunci atau klik Reset untuk melihat seluruh pengajuan surat Anda.' : 'Surat yang telah Anda kirim dari formulir di atas akan muncul di sini beserta pratinjau PDF resminya.' }}"
                    >
                        @if ($hasHistoryFilter)
                            <x-slot:action>
                                <x-button :href="route('surat.layanan.index')" variant="outline" size="sm" icon="rotate-ccw">
                                    Reset Filter
                                </x-button>
                            </x-slot:action>
                        @endif
                    </x-empty-state>
                @else
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-[#EEF5F0] border-b border-primary/[0.1] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary">
                                    <th class="px-6 py-4">Jenis &amp; Nomor Surat</th>
                                    <th class="px-6 py-4">Pemohon &amp; Wilayah</th>
                                    <th class="px-6 py-4">Ringkasan Data Terkirim</th>
                                    <th class="px-6 py-4">Status</th>
                                    <th class="px-6 py-4 text-right">Periksa Dokumen</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-primary/[0.08] text-sm">
                                @foreach ($riwayatSurat as $surat)
                                    @php
                                        $pemohonArr = is_array($surat->data_isian['_pemohon'] ?? null) ? $surat->data_isian['_pemohon'] : [];
                                        $ringkasItems = collect($surat->data_isian ?? [])
                                            ->except(['_pemohon', '_ttd_pemohon', '_berkas', 'dummy_code'])
                                            ->filter(fn ($v) => is_scalar($v) && trim((string) $v) !== '')
                                            ->take(2)
                                            ->map(fn ($v, $k) => ucwords(str_replace('_', ' ', (string) $k)).': '.(string) $v);
                                    @endphp
                                    <tr class="hover:bg-[#F5F9F6] transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-9 h-9 rounded-xl bg-[#EAF3ED] text-primary flex items-center justify-center shrink-0">
                                                    <i data-lucide="file-text" class="w-4 h-4"></i>
                                                </div>
                                                <div>
                                                    <div class="font-bold text-ink">{{ $surat->jenis?->nama ?? '-' }}</div>
                                                    <div class="text-xs font-mono text-[#4A5A52] mt-0.5">
                                                        {{ $surat->nomor_surat ?? 'Menunggu Penomoran Resmi' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-ink">{{ $pemohonArr['nama'] ?? $surat->user?->name ?? '-' }}</div>
                                            <div class="text-xs text-[#35443C] mt-0.5">{{ $surat->rt?->nama ?? '-' }} · {{ $surat->tanggal_pengajuan?->format('d M Y H:i') }}</div>
                                        </td>
                                        <td class="px-6 py-4 max-w-xs">
                                            @if ($ringkasItems->isEmpty())
                                                <span class="text-xs text-[#4A5A52]">Data standar pemohon</span>
                                            @else
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach ($ringkasItems as $badgeText)
                                                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#F2F7F3] ring-1 ring-primary/12 text-[11px] text-[#283830] truncate max-w-[230px]">
                                                            {{ $badgeText }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            <x-badge :status="$surat->status" />
                                        </td>
                                        <td class="px-6 py-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-2">
                                                <x-button :href="route('surat.layanan.show', $surat)" variant="secondary" size="sm" icon="eye">
                                                    Cek Data &amp; PDF
                                                </x-button>
                                                <x-button :href="route('surat.layanan.pdf', $surat)" target="_blank" variant="outline" size="sm" icon="file-search">
                                                    PDF
                                                </x-button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Cards Riwayat Surat --}}
                    <div class="md:hidden divide-y divide-primary/[0.08]">
                        @foreach ($riwayatSurat as $surat)
                            @php
                                $pemohonArr = is_array($surat->data_isian['_pemohon'] ?? null) ? $surat->data_isian['_pemohon'] : [];
                                $ringkasItems = collect($surat->data_isian ?? [])
                                    ->except(['_pemohon', '_ttd_pemohon', '_berkas', 'dummy_code'])
                                    ->filter(fn ($v) => is_scalar($v) && trim((string) $v) !== '')
                                    ->take(2)
                                    ->map(fn ($v, $k) => ucwords(str_replace('_', ' ', (string) $k)).': '.(string) $v);
                            @endphp
                            <div class="p-4 space-y-3">
                                <div class="flex items-start justify-between gap-2.5">
                                    <div class="min-w-0">
                                        <p class="font-bold text-sm text-ink leading-snug">{{ $surat->jenis?->nama ?? '-' }}</p>
                                        <p class="font-mono text-[11px] text-[#4A5A52] mt-0.5 truncate">{{ $surat->nomor_surat ?? 'Menunggu Penomoran Resmi' }}</p>
                                    </div>
                                    <x-badge :status="$surat->status" />
                                </div>

                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-[#35443C]">
                                    <span class="font-semibold text-ink">{{ $pemohonArr['nama'] ?? $surat->user?->name ?? '-' }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span>{{ $surat->rt?->nama ?? '-' }}</span>
                                    <span aria-hidden="true">&middot;</span>
                                    <span class="tabular-nums">{{ $surat->tanggal_pengajuan?->format('d M Y H:i') }}</span>
                                </div>

                                @if ($ringkasItems->isNotEmpty())
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($ringkasItems as $badgeText)
                                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#F2F7F3] ring-1 ring-primary/12 text-[11px] text-[#283830] max-w-full truncate">
                                                {{ $badgeText }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="grid grid-cols-2 gap-2 pt-1">
                                    <x-button :href="route('surat.layanan.show', $surat)" variant="secondary" size="sm" icon="eye" class="justify-center">
                                        Cek Data
                                    </x-button>
                                    <x-button :href="route('surat.layanan.pdf', $surat)" target="_blank" variant="outline" size="sm" icon="file-search" class="justify-center">
                                        Lihat PDF
                                    </x-button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($riwayatSurat->hasPages())
                        <div class="px-4 sm:px-6 py-4 border-t border-primary/[0.08] bg-[#FAFDFB]">{{ $riwayatSurat->links() }}</div>
                    @endif
                @endif
            </div>
        </section>
    </div>
@endsection
