@extends('layouts.admin')

@section('title', 'Dashboard Admin — SIGAP')
@section('page-title', 'Dashboard Administrasi Desa')
@section('page-subtitle', 'Pusat kendali kependudukan, wilayah, pemerintahan desa, persuratan, dan statistik administrasi')

@section('content')
    <div class="space-y-6">
        {{-- Hero Banner Komando Admin --}}
        <div class="relative overflow-hidden rounded-[22px] bg-gradient-to-br from-primary-dark via-primary to-primary-mid text-white shadow-green p-6 sm:p-8" data-gsap="fade-up">
            <div class="pointer-events-none absolute -right-12 -top-12 w-60 h-60 rounded-full bg-secondary/20 blur-3xl"></div>
            <div class="pointer-events-none absolute right-24 -bottom-16 w-48 h-48 rounded-full bg-white/10 blur-2xl"></div>

            <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-6">
                <div class="space-y-2.5 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 ring-1 ring-white/20 text-[11px] font-bold tracking-[0.08em] uppercase text-secondary-light">
                        <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                        PUSAT KENDALI ADMINISTRASI DESA
                    </div>
                    <h2 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tightest leading-tight">
                        Selamat datang, {{ auth()->user()->name }}
                    </h2>
                    <p class="text-sm text-white/85 leading-relaxed">
                        Kelola {{ number_format($stats['warga_aktif']) }} penduduk aktif, {{ number_format($stats['total_kk']) }} Kartu Keluarga,
                        {{ number_format($stats['total_dusun']) }} Dusun / {{ number_format($stats['total_rw']) }} RW / {{ number_format($stats['total_rt']) }} RT,
                        {{ number_format($stats['aparatur_aktif']) }} aparatur desa, serta pelayanan persuratan digital.
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 shrink-0">
                    <a href="{{ route('admin.masyarakat.index', ['tab' => 'keluarga']) }}" wire:navigate class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-full bg-white text-primary font-semibold text-xs shadow-soft hover:bg-secondary-light transition">
                        <i data-lucide="home" class="w-4 h-4"></i>
                        <span>Kelola KK</span>
                    </a>
                    <a href="{{ route('admin.masyarakat.index', ['tab' => 'warga']) }}" wire:navigate class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-full bg-white/15 ring-1 ring-white/25 text-white font-semibold text-xs hover:bg-white/25 transition">
                        <i data-lucide="users" class="w-4 h-4"></i>
                        <span>Data Penduduk</span>
                    </a>
                    <a href="{{ route('admin.aparatur.index') }}" wire:navigate class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-full bg-white/15 ring-1 ring-white/25 text-white font-semibold text-xs hover:bg-white/25 transition col-span-2 sm:col-span-1">
                        <i data-lucide="git-fork" class="w-4 h-4"></i>
                        <span>Aparatur Desa</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- 4 KPI Utama --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5" data-gsap="fade-up">
            <a href="{{ route('admin.masyarakat.index', ['tab' => 'warga']) }}" wire:navigate class="group rounded-2xl bg-white/95 ring-1 ring-primary/[0.06] shadow-soft p-5 transition-all hover:-translate-y-0.5 hover:shadow-lift block">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-primary-light text-primary flex items-center justify-center">
                        <i data-lucide="users" class="w-5 h-5"></i>
                    </div>
                    <x-sparkline :values="[4, 7, 6, 11, 10, 15, max($totalWarga, 1)]" tone="primary" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">PENDUDUK TERDATA</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($totalWarga) }}</p>
                    <span class="text-xs font-medium text-ink-soft">L: {{ $stats['warga_l'] }} · P: {{ $stats['warga_p'] }}</span>
                </div>
            </a>

            <a href="{{ route('admin.masyarakat.index', ['tab' => 'keluarga']) }}" wire:navigate class="group rounded-2xl bg-white/95 ring-1 ring-primary/[0.06] shadow-soft p-5 transition-all hover:-translate-y-0.5 hover:shadow-lift block">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-secondary-light text-primary flex items-center justify-center">
                        <i data-lucide="home" class="w-5 h-5"></i>
                    </div>
                    <x-badge tone="secondary">KK &amp; Mutasi</x-badge>
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">KARTU KELUARGA</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($stats['total_kk']) }}</p>
                    <span class="text-xs font-medium text-ink-soft">{{ number_format($stats['mutasi']) }} mutasi tercatat</span>
                </div>
            </a>

            <a href="{{ route('admin.surat.index') }}" wire:navigate class="group rounded-2xl bg-white/95 ring-1 ring-primary/[0.06] shadow-soft p-5 transition-all hover:-translate-y-0.5 hover:shadow-lift block">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-info/10 text-info flex items-center justify-center">
                        <i data-lucide="file-text" class="w-5 h-5"></i>
                    </div>
                    <x-badge tone="info">Persuratan</x-badge>
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">SURAT &amp; ARSIP</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($totalSurat) }}</p>
                    <span class="text-xs font-medium text-ink-soft">{{ number_format($stats['surat_terbit']) }} arsip terbit</span>
                </div>
            </a>

            <a href="{{ route('admin.laporan.index') }}" wire:navigate class="group rounded-2xl bg-white/95 ring-1 ring-primary/[0.06] shadow-soft p-5 transition-all hover:-translate-y-0.5 hover:shadow-lift block">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-amber-100 text-amber-700 flex items-center justify-center">
                        <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                    </div>
                    <x-badge tone="warning">Aspirasi GIS</x-badge>
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">LAPORAN WARGA</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($totalLaporan) }}</p>
                    <span class="text-xs font-medium text-ink-soft">{{ number_format($stats['laporan_selesai']) }} selesai</span>
                </div>
            </a>
        </div>

        {{-- Grafik Chart.js Analitik (Tren 7 Hari + Demografi + Peristiwa Kependudukan) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5" data-gsap="fade-up">
            <div class="lg:col-span-7">
                <x-card title="Analitik Tren Layanan 7 Hari Terakhir" subtitle="Perbandingan pengajuan laporan warga dan layanan surat digital harian">
                    <x-slot:actions>
                        <x-button :href="route('admin.masyarakat.index', ['tab' => 'statistik'])" :navigate="true" variant="ghost" size="sm" icon="bar-chart-3">
                            Statistik Lengkap
                        </x-button>
                    </x-slot:actions>
                    <div class="h-64 relative">
                        <canvas id="admin-trend-chart" aria-label="Grafik tren laporan dan surat 7 hari terakhir"></canvas>
                    </div>
                </x-card>
            </div>

            <div class="lg:col-span-5 grid grid-cols-1 gap-5">
                <x-card title="Statistik Demografi &amp; Peristiwa" subtitle="Ringkasan komposisi gender dan peristiwa kependudukan">
                    <div class="grid grid-cols-2 gap-4 items-center">
                        <div class="h-44 relative">
                            <canvas id="admin-gender-chart" aria-label="Grafik komposisi penduduk Laki-laki dan Perempuan"></canvas>
                        </div>
                        <div class="space-y-2.5 text-xs">
                            <a href="{{ route('admin.masyarakat.index', ['tab' => 'kelahiran']) }}" wire:navigate class="flex items-center justify-between p-2.5 rounded-xl bg-primary-softer/80 hover:bg-primary-light/70 transition">
                                <span class="font-semibold text-ink">Kelahiran</span>
                                <span class="font-mono font-bold text-primary tabular-nums">{{ number_format($stats['kelahiran']) }}</span>
                            </a>
                            <a href="{{ route('admin.masyarakat.index', ['tab' => 'kematian']) }}" wire:navigate class="flex items-center justify-between p-2.5 rounded-xl bg-danger/5 hover:bg-danger/10 transition">
                                <span class="font-semibold text-ink">Kematian</span>
                                <span class="font-mono font-bold text-danger tabular-nums">{{ number_format($stats['kematian']) }}</span>
                            </a>
                            <a href="{{ route('admin.masyarakat.index', ['tab' => 'mutasi']) }}" wire:navigate class="flex items-center justify-between p-2.5 rounded-xl bg-amber-50 hover:bg-amber-100/80 transition">
                                <span class="font-semibold text-ink">Total Mutasi</span>
                                <span class="font-mono font-bold text-amber-700 tabular-nums">{{ number_format($stats['mutasi']) }}</span>
                            </a>
                            <a href="{{ route('admin.users.index') }}" wire:navigate class="flex items-center justify-between p-2.5 rounded-xl bg-primary-softer/80 hover:bg-primary-light/70 transition">
                                <span class="font-semibold text-ink">Akun Pengguna</span>
                                <span class="font-mono font-bold text-ink tabular-nums">{{ number_format($totalUser) }}</span>
                            </a>
                        </div>
                    </div>
                </x-card>
            </div>
        </div>

        {{-- Direktori 20 Fitur Administrasi Desa (Terorganisir Bersih) --}}
        <div data-gsap="fade-up">
            <x-card title="Pusat Akses Modul Administrasi Desa" subtitle="Akses langsung seluruh layanan kependudukan, kewilayahan, persuratan, publikasi, dan sistem">
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                    {{-- Kolom 1: Kependudukan & Keluarga --}}
                    <div class="p-4 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08] space-y-2.5">
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary">KEPENDUDUKAN</p>
                        <div class="space-y-1.5 text-xs">
                            <a href="{{ route('admin.masyarakat.index', ['tab' => 'warga']) }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Data Penduduk</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.masyarakat.index', ['tab' => 'keluarga']) }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Data Keluarga / KK</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.masyarakat.index', ['tab' => 'kelahiran']) }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Data Kelahiran</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.masyarakat.index', ['tab' => 'kematian']) }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Data Kematian</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.masyarakat.index', ['tab' => 'mutasi']) }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Data Mutasi Penduduk</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>

                    {{-- Kolom 2: Wilayah & Struktur Pemerintahan --}}
                    <div class="p-4 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08] space-y-2.5">
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary">WILAYAH &amp; PEMERINTAHAN</p>
                        <div class="space-y-1.5 text-xs">
                            <a href="{{ route('admin.wilayah.index', ['tipe' => 'dusun']) }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Manajemen Dusun ({{ $stats['total_dusun'] }})</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.wilayah.index', ['tipe' => 'rw']) }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Manajemen RW ({{ $stats['total_rw'] }})</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.wilayah.index', ['tipe' => 'rt']) }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Manajemen RT ({{ $stats['total_rt'] }})</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.aparatur.index') }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Aparatur Desa ({{ $stats['aparatur_aktif'] }})</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.fasilitas.index') }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Fasilitas Desa ({{ $stats['fasilitas'] }})</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>

                    {{-- Kolom 3: Surat, Arsip & Kategori Laporan --}}
                    <div class="p-4 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08] space-y-2.5">
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary">SURAT, ARSIP &amp; LAPORAN</p>
                        <div class="space-y-1.5 text-xs">
                            <a href="{{ route('admin.jenis-surat.index') }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Jenis &amp; Template Surat</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.surat.index') }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Pengajuan &amp; Arsip Dokumen</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.pengaturan.edit') }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Editor Kop Surat WYSIWYG</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.kategori-laporan.index') }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Kategori Laporan</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.laporan.index') }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Monitoring Laporan GIS</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>

                    {{-- Kolom 4: Blog, Statistik & Audit --}}
                    <div class="p-4 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08] space-y-2.5">
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary">PUBLIKASI &amp; AUDIT</p>
                        <div class="space-y-1.5 text-xs">
                            <a href="{{ route('admin.berita.index') }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Blog Berita &amp; Pengumuman ({{ $stats['berita'] }})</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.masyarakat.index', ['tab' => 'statistik']) }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Statistik Administrasi</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.log.index') }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Riwayat Aktivitas</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.log.akses-pribadi') }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Audit Akses NIK / KK</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                            <a href="{{ route('admin.wilayah.index') }}" wire:navigate class="flex items-center justify-between px-3 py-2 rounded-xl bg-white/90 hover:bg-primary hover:text-white transition font-semibold text-ink">
                                <span>Pengelolaan Data Wilayah</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- Breakdown Status + Aktivitas Terbaru + Status Infrastruktur --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5" data-gsap="fade-up">
            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-5">
                <x-card title="Status Laporan GIS" subtitle="Distribusi laporan warga">
                    <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                        @foreach ($laporanStatusCounts as $row)
                            <div class="flex items-center justify-between gap-2 py-1.5 border-b border-primary/[0.06] last:border-b-0 text-xs">
                                <x-badge :status="$row['enum']" />
                                <span class="font-mono font-bold text-ink tabular-nums">{{ number_format($row['count']) }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-card>

                <x-card title="Status Surat Digital" subtitle="Distribusi layanan persuratan">
                    <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                        @foreach ($suratStatusCounts as $row)
                            <div class="flex items-center justify-between gap-2 py-1.5 border-b border-primary/[0.06] last:border-b-0 text-xs">
                                <x-badge :status="$row['enum']" />
                                <span class="font-mono font-bold text-ink tabular-nums">{{ number_format($row['count']) }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            </div>

            <div class="lg:col-span-5">
                <x-card title="Aktivitas &amp; Notifikasi Terbaru" subtitle="5 pemberitahuan sistem terakhir">
                    @if ($aktivitasTerbaru->isEmpty())
                        <x-empty-state icon="bell" title="Belum ada aktivitas terbaru" description="Notifikasi sistem terbaru akan tampil di daftar ini." />
                    @else
                        <div class="space-y-2.5">
                            @foreach ($aktivitasTerbaru as $notif)
                                <div class="p-3 rounded-xl bg-primary-softer/70 ring-1 ring-primary/[0.06] text-xs space-y-0.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-ink">{{ $notif->judul }}</span>
                                        <span class="text-[11px] text-ink-muted tabular-nums">{{ $notif->created_at?->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-ink-soft">{{ $notif->pesan }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>

        <div data-gsap="fade-up">
            <x-card title="Status Infrastruktur Sistem" subtitle="Pemantauan koneksi database, Redis, antrean, dan penyimpanan publik">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] flex items-center justify-between gap-2">
                        <span class="font-semibold text-ink">Database</span>
                        <x-badge :tone="$health['db'] ? 'success' : 'danger'">{{ $health['db'] ? 'Terhubung' : 'Putus' }}</x-badge>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] flex items-center justify-between gap-2">
                        <span class="font-semibold text-ink">Redis</span>
                        <x-badge :tone="$health['redis'] ? 'success' : 'warning'">{{ $health['redis'] ? 'Aktif' : 'Standby' }}</x-badge>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] flex items-center justify-between gap-2">
                        <span class="font-semibold text-ink">Queue</span>
                        <x-badge tone="primary">{{ number_format($health['queue']) }} job</x-badge>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.06] flex items-center justify-between gap-2">
                        <span class="font-semibold text-ink">Storage Link</span>
                        <x-badge :tone="$health['storage'] ? 'success' : 'warning'">{{ $health['storage'] ? 'Terhubung' : 'Belum Link' }}</x-badge>
                    </div>
                </div>
            </x-card>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const renderAdminCharts = () => {
                if (typeof window.Chart === 'undefined') return;

                const trendCanvas = document.getElementById('admin-trend-chart');
                if (trendCanvas) {
                    window.Chart.getChart(trendCanvas)?.destroy();
                    const trenData = @json($tren);
                    new window.Chart(trendCanvas, {
                        type: 'bar',
                        data: {
                            labels: trenData.map((r) => r.day),
                            datasets: [
                                {
                                    label: 'Laporan Warga',
                                    data: trenData.map((r) => r.laporan),
                                    backgroundColor: 'rgba(27, 94, 59, 0.85)',
                                    borderRadius: 8,
                                    maxBarThickness: 28,
                                },
                                {
                                    label: 'Pengajuan Surat',
                                    data: trenData.map((r) => r.surat),
                                    backgroundColor: 'rgba(167, 201, 87, 0.9)',
                                    borderRadius: 8,
                                    maxBarThickness: 28,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'bottom' },
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: { precision: 0 },
                                    grid: { color: 'rgba(27, 94, 59, 0.06)' },
                                },
                                x: { grid: { display: false } },
                            },
                        },
                    });
                }

                const genderCanvas = document.getElementById('admin-gender-chart');
                if (genderCanvas) {
                    window.Chart.getChart(genderCanvas)?.destroy();
                    const lCount = {{ (int) $stats['warga_l'] }};
                    const pCount = {{ (int) $stats['warga_p'] }};
                    new window.Chart(genderCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: ['Laki-laki', 'Perempuan'],
                            datasets: [{
                                data: (lCount + pCount) > 0 ? [lCount, pCount] : [1, 1],
                                backgroundColor: ['#1B5E3B', '#A7C957'],
                                borderWidth: 0,
                            }],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '66%',
                            plugins: {
                                legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } },
                            },
                        },
                    });
                }
            };

            document.addEventListener('DOMContentLoaded', renderAdminCharts);
            document.addEventListener('livewire:navigated', renderAdminCharts);
        })();
    </script>
@endpush
