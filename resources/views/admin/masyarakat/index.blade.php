@extends('layouts.admin')

@section('title', 'Data Masyarakat — Admin SIGAP')
@section('page-title', 'Data Masyarakat & Kependudukan')
@section('page-subtitle', 'Kelola penduduk, kartu keluarga, kelahiran, kematian, mutasi warga, serta statistik administrasi')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- Tampilkan log kesalahan baris impor jika ada --}}
        @if (session()->has('import_errors') && is_array(session('import_errors')))
            <x-card title="Detail Baris Impor yang Dilewati" subtitle="Baris di bawah ini gagal validasi sehingga tidak dimasukkan ke database">
                <ul class="space-y-1.5 text-xs text-danger max-h-44 overflow-y-auto pr-2 list-disc list-inside">
                    @foreach (session('import_errors') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </x-card>
        @endif

        {{-- Ringkasan Kependudukan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white shadow-green p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-10 h-10 rounded-[12px] bg-white/15 ring-1 ring-white/20 flex items-center justify-center">
                        <i data-lucide="users" class="w-5 h-5 text-white"></i>
                    </div>
                    <x-sparkline :values="[12, 18, 22, 26, 28, 30, max($totalWargaAktif, 1)]" tone="light" />
                </div>
                <p class="mt-3 uppercase tracking-[0.08em] text-[10.5px] font-bold text-white/75">WARGA AKTIF</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[26px] font-extrabold tracking-tightest tabular-nums">{{ number_format($totalWargaAktif) }}</p>
                    <span class="text-xs text-secondary-light">Dari {{ number_format($totalWarga) }}</span>
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 ring-1 ring-black/[0.03] shadow-soft p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-10 h-10 rounded-[12px] bg-secondary-light text-primary flex items-center justify-center">
                        <i data-lucide="home" class="w-5 h-5"></i>
                    </div>
                    <x-sparkline :values="[4, 6, 8, 9, 10, 12, max($totalKeluarga, 1)]" tone="secondary" />
                </div>
                <p class="mt-3 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">KARTU KELUARGA</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[26px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($totalKeluarga) }}</p>
                    <span class="text-xs text-ink-soft">KK Terdaftar</span>
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 ring-1 ring-black/[0.03] shadow-soft p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-10 h-10 rounded-[12px] bg-primary-light/80 text-primary flex items-center justify-center">
                        <i data-lucide="baby" class="w-5 h-5"></i>
                    </div>
                    <span class="text-[11px] font-mono font-bold text-danger">Wafat: {{ number_format($mutasiCounts['wafat']) }}</span>
                </div>
                <p class="mt-3 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">KELAHIRAN &amp; KEMATIAN</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[26px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($mutasiCounts['lahir']) }}</p>
                    <span class="text-xs text-ink-soft">Kelahiran tercatat</span>
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 ring-1 ring-black/[0.03] shadow-soft p-5 flex flex-col justify-between">
                <div>
                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">AUDIT KUALITAS DATA</p>
                    <h3 class="font-heading text-sm font-bold tracking-tightest text-ink mt-1">Validasi Anomali Data</h3>
                    <p class="text-xs text-ink-soft mt-1">NIK ganda, KK tanpa kepala, &amp; warga tanpa RT.</p>
                </div>
                <div class="mt-3">
                    <x-button :href="route('admin.masyarakat.validasi')" :navigate="true" variant="outline" size="sm" icon="shield-check">
                        Validasi Data
                    </x-button>
                </div>
            </div>
        </div>

        {{-- Navigasi Tab --}}
        @php
            $tabs = [
                'warga' => 'Data Warga',
                'keluarga' => 'Kartu Keluarga (KK)',
                'kelahiran' => 'Data Kelahiran',
                'kematian' => 'Data Kematian',
                'mutasi' => 'Data Mutasi Penduduk',
                'statistik' => 'Statistik Administrasi',
            ];
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap max-w-full p-1 rounded-2xl sm:rounded-full bg-white/80 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                @foreach ($tabs as $tabKey => $tabLabel)
                    <a
                        href="{{ route('admin.masyarakat.index', ['tab' => $tabKey]) }}"
                        wire:navigate
                        @if ($activeTab === $tabKey) aria-current="page" @endif
                        class="px-3.5 py-2 rounded-full text-xs font-semibold transition-all {{ $activeTab === $tabKey ? 'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' : 'text-ink-soft hover:text-primary' }}"
                    >
                        {{ $tabLabel }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($activeTab === 'warga')
            @livewire('admin.warga-table')
        @elseif ($activeTab === 'keluarga')
            @livewire('admin.keluarga-table')
        @elseif (in_array($activeTab, ['kelahiran', 'kematian', 'mutasi'], true))
            @php
                $isLahirTab = $activeTab === 'kelahiran';
                $isWafatTab = $activeTab === 'kematian';
                $sectionTitle = match ($activeTab) {
                    'kelahiran' => 'Catatan Data Kelahiran Penduduk',
                    'kematian' => 'Catatan Data Kematian Penduduk',
                    default => 'Riwayat Mutasi Penduduk (Lahir, Wafat, Pindah)',
                };
            @endphp

            <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
                {{-- Form Catat Peristiwa Langsung --}}
                <div class="xl:col-span-5">
                    @if ($isLahirTab)
                        <x-card title="Catat Kelahiran Baru" subtitle="Tambahkan bayi baru lahir langsung ke Kartu Keluarga dan daftar mutasi kelahiran">
                            <form method="POST" action="{{ route('admin.masyarakat.mutasi.store') }}" class="space-y-3.5">
                                @csrf
                                <input type="hidden" name="mode" value="kelahiran_baru">

                                <x-input label="NIK Bayi (16 Digit SIAK)" name="nik" maxlength="16" placeholder="3301xxxxxxxxxxxx" required />
                                <x-input label="Nama Lengkap Bayi" name="nama_lengkap" placeholder="Nama lengkap anak" required />

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <x-select label="Jenis Kelamin" name="jenis_kelamin" required>
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </x-select>
                                    <x-input label="Tanggal Lahir" name="tanggal" type="date" :value="now()->format('Y-m-d')" required />
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <x-input label="Tempat Lahir" name="tempat_lahir" placeholder="Kota / Kabupaten" />
                                    <x-input label="No. Akta Kelahiran" name="no_akta_lahir" placeholder="Opsional" />
                                </div>

                                <x-select label="Masukkan ke Kartu Keluarga (KK)" name="keluarga_id">
                                    <option value="">Pilih KK Keluarga (Opsional)...</option>
                                    @foreach ($keluargaOptions as $kkOpt)
                                        <option value="{{ $kkOpt->id }}">
                                            {{ $kkOpt->masked_no_kk }} — {{ $kkOpt->resolvedKepala()?->nama_lengkap ?? 'Belum ada kepala' }} ({{ $kkOpt->rt?->nama ?? '-' }})
                                        </option>
                                    @endforeach
                                </x-select>

                                <x-select label="Wilayah RT" name="rt_id">
                                    <option value="">Ikuti RT Kartu Keluarga...</option>
                                    @foreach ($rtList as $rt)
                                        <option value="{{ $rt->id }}">{{ $rt->nama }}</option>
                                    @endforeach
                                </x-select>

                                <x-textarea label="Catatan Kelahiran" name="keterangan" rows="2" placeholder="Berat/panjang lahir, nama bidan/RS, atau keterangan..." />

                                <div class="pt-2">
                                    <x-button type="submit" variant="primary" size="md" icon="save" class="w-full">
                                        Simpan Data Kelahiran
                                    </x-button>
                                </div>
                            </form>
                        </x-card>
                    @else
                        <x-card title="{{ $isWafatTab ? 'Catat Peristiwa Kematian' : 'Catat Mutasi Penduduk' }}" subtitle="Memperbarui status kependudukan warga secara otomatis">
                            <form method="POST" action="{{ route('admin.masyarakat.mutasi.store') }}" class="space-y-3.5">
                                @csrf
                                <input type="hidden" name="mode" value="existing">
                                <input type="hidden" name="redirect_tab" value="{{ $activeTab }}">

                                <x-select label="Pilih Penduduk" name="warga_id" required>
                                    <option value="">Pilih penduduk...</option>
                                    @foreach ($wargaOptions as $wOpt)
                                        <option value="{{ $wOpt->id }}">
                                            {{ $wOpt->nama_lengkap }} ({{ $wOpt->rt?->nama ?? 'Tanpa RT' }} · {{ ucfirst($wOpt->status_kependudukan ?? 'aktif') }})
                                        </option>
                                    @endforeach
                                </x-select>

                                @if ($isWafatTab)
                                    <input type="hidden" name="tipe" value="wafat">
                                @else
                                    <x-select label="Jenis Mutasi" name="tipe" required>
                                        <option value="pindah_masuk">Pindah Masuk</option>
                                        <option value="pindah_keluar">Pindah Keluar</option>
                                        <option value="lahir">Kelahiran</option>
                                        <option value="wafat">Wafat / Kematian</option>
                                    </x-select>
                                @endif

                                <x-input label="Tanggal Peristiwa" name="tanggal" type="date" :value="now()->format('Y-m-d')" required />
                                <x-textarea label="Keterangan / Penyebab / Tujuan Pindah" name="keterangan" rows="3" placeholder="Tuliskan detail peristiwa mutasi..." />

                                <div class="pt-2">
                                    <x-button type="submit" variant="{{ $isWafatTab ? 'danger' : 'primary' }}" size="md" icon="save" class="w-full">
                                        {{ $isWafatTab ? 'Simpan Catatan Kematian' : 'Simpan Catatan Mutasi' }}
                                    </x-button>
                                </div>
                            </form>
                        </x-card>
                    @endif
                </div>

                {{-- Daftar Data Kelahiran / Kematian / Mutasi --}}
                <div class="xl:col-span-7">
                    <x-card :title="$sectionTitle" subtitle="Riwayat tercatat resmi beserta pembaruan status kependudukan" :flush="true">
                        @if ($mutasiList->isEmpty())
                            <x-empty-state
                                icon="repeat"
                                title="Belum ada catatan pada kategori ini"
                                description="Gunakan formulir di samping atau buka detail warga untuk mencatat peristiwa kependudukan."
                            />
                        @else
                            <div class="divide-y divide-primary/[0.06]">
                                @foreach ($mutasiList as $mut)
                                    @php
                                        $mutBadge = match ($mut->tipe) {
                                            'lahir' => ['label' => 'Kelahiran', 'tone' => 'success'],
                                            'wafat' => ['label' => 'Kematian', 'tone' => 'danger'],
                                            'pindah_masuk' => ['label' => 'Pindah Masuk', 'tone' => 'info'],
                                            default => ['label' => 'Pindah Keluar', 'tone' => 'warning'],
                                        };
                                    @endphp
                                    <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-primary-softer/40 transition">
                                        <div class="space-y-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-semibold text-sm text-ink">{{ $mut->warga?->nama_lengkap ?? 'Warga Terhapus' }}</span>
                                                <x-badge :tone="$mutBadge['tone']">{{ $mutBadge['label'] }}</x-badge>
                                                @if ($mut->warga?->rt)
                                                    <span class="text-xs text-ink-soft">{{ $mut->warga->rt->nama }}</span>
                                                @endif
                                            </div>
                                            @if ($mut->keterangan)
                                                <p class="text-xs text-ink-soft">{{ $mut->keterangan }}</p>
                                            @endif
                                            <p class="text-[11px] text-ink-muted">
                                                Tanggal Peristiwa: <span class="font-mono font-semibold text-ink">{{ $mut->tanggal?->format('d/m/Y') ?? '-' }}</span>
                                                @if ($mut->user) · Dicatat oleh {{ $mut->user->name }} @endif
                                            </p>
                                        </div>
                                        @if ($mut->warga)
                                            <div class="shrink-0 flex items-center gap-2">
                                                <x-button :href="route('admin.masyarakat.warga.preview', $mut->warga)" target="_blank" variant="ghost" size="sm" icon="printer">Biodata</x-button>
                                                <x-button :href="route('admin.masyarakat.warga.show', $mut->warga)" :navigate="true" variant="outline" size="sm" icon="eye">Detail</x-button>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            @if ($mutasiList->hasPages())
                                <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $mutasiList->links() }}</div>
                            @endif
                        @endif
                    </x-card>
                </div>
            </div>
        @else
            {{-- Tab Statistik Administrasi & Kependudukan --}}
            <div class="space-y-5">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-white/95 ring-1 ring-primary/[0.06] shadow-soft">
                        <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary/60">Kelahiran / Kematian</p>
                        <p class="font-heading text-xl font-extrabold text-ink mt-1 tabular-nums">{{ number_format($mutasiCounts['lahir']) }} / {{ number_format($mutasiCounts['wafat']) }}</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white/95 ring-1 ring-primary/[0.06] shadow-soft">
                        <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary/60">Pindah Masuk / Keluar</p>
                        <p class="font-heading text-xl font-extrabold text-ink mt-1 tabular-nums">{{ number_format($mutasiCounts['pindah_masuk']) }} / {{ number_format($mutasiCounts['pindah_keluar']) }}</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white/95 ring-1 ring-primary/[0.06] shadow-soft">
                        <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary/60">Surat Selesai / Total</p>
                        <p class="font-heading text-xl font-extrabold text-primary mt-1 tabular-nums">{{ number_format($adminStats['surat_selesai']) }} / {{ number_format($adminStats['surat_total']) }}</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white/95 ring-1 ring-primary/[0.06] shadow-soft">
                        <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary/60">Laporan Selesai / Total</p>
                        <p class="font-heading text-xl font-extrabold text-ink mt-1 tabular-nums">{{ number_format($adminStats['laporan_selesai']) }} / {{ number_format($adminStats['laporan_total']) }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <div class="lg:col-span-5">
                        <x-card title="Distribusi Warga per RT" subtitle="Jumlah penduduk berstatus aktif pada setiap wilayah RT">
                            @php
                                $maxRtCount = max($rtList->max('warga_count') ?? 1, 1);
                            @endphp
                            @if ($rtList->isEmpty())
                                <x-empty-state icon="map-pin" title="Belum ada wilayah RT" description="Tambahkan wilayah RT terlebih dahulu untuk melihat sebaran." />
                            @else
                                <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
                                    @foreach ($rtList as $rtItem)
                                        @php
                                            $pct = (int) round(($rtItem->warga_count / $maxRtCount) * 100);
                                        @endphp
                                        <div>
                                            <div class="flex justify-between text-xs mb-1">
                                                <span class="font-semibold text-ink">{{ $rtItem->nama }}</span>
                                                <span class="font-mono font-bold text-primary tabular-nums">{{ $rtItem->warga_count }}</span>
                                            </div>
                                            <div class="h-2.5 rounded-full bg-primary-softer overflow-hidden">
                                                <div class="h-full rounded-full bg-gradient-to-r from-primary to-primary-soft" style="width: {{ max($pct, 4) }}%"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </x-card>
                    </div>

                    <div class="lg:col-span-3">
                        <x-card title="Komposisi Gender" subtitle="Warga berstatus aktif">
                            @php
                                $totalGender = max($genderStats['L'] + $genderStats['P'], 1);
                                $pctL = round(($genderStats['L'] / $totalGender) * 100);
                                $pctP = 100 - $pctL;
                                $circumference = 2 * 3.14159 * 36;
                                $dashL = ($pctL / 100) * $circumference;
                            @endphp
                            <div class="flex flex-col items-center py-2 space-y-4">
                                <svg class="w-32 h-32 -rotate-90" viewBox="0 0 96 96">
                                    <circle cx="48" cy="48" r="36" fill="none" stroke="currentColor" stroke-width="12" class="text-secondary-light" />
                                    <circle
                                        cx="48"
                                        cy="48"
                                        r="36"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="12"
                                        stroke-dasharray="{{ $dashL }} {{ $circumference }}"
                                        stroke-linecap="round"
                                        class="text-primary"
                                    />
                                </svg>
                                <div class="w-full space-y-2 text-xs">
                                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-primary-softer/70">
                                        <span class="font-semibold text-ink">Laki-laki</span>
                                        <span class="font-mono font-bold text-primary tabular-nums">{{ $genderStats['L'] }} ({{ $pctL }}%)</span>
                                    </div>
                                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-secondary-light/60">
                                        <span class="font-semibold text-ink">Perempuan</span>
                                        <span class="font-mono font-bold text-primary tabular-nums">{{ $genderStats['P'] }} ({{ $pctP }}%)</span>
                                    </div>
                                </div>
                            </div>
                        </x-card>
                    </div>

                    <div class="lg:col-span-4">
                        <x-card title="Kelompok Usia" subtitle="Sebaran demografi usia aktif">
                            @php
                                $maxAge = max(max($ageGroups), 1);
                            @endphp
                            <div class="h-48 flex items-end justify-between gap-2.5 pt-6">
                                @foreach ($ageGroups as $label => $count)
                                    @php
                                        $barPct = (int) round(($count / $maxAge) * 100);
                                    @endphp
                                    <div class="group relative flex-1 flex flex-col items-center gap-2 h-full justify-end">
                                        <span class="opacity-0 group-hover:opacity-100 transition-opacity -top-1 absolute px-2 py-0.5 rounded-full bg-primary-dark text-white text-[10.5px] font-bold tabular-nums shadow-soft">
                                            {{ $count }}
                                        </span>
                                        <div style="height: {{ max($barPct, 8) }}%" class="w-full max-w-[30px] rounded-t-xl bg-gradient-to-t from-primary to-secondary transition-all"></div>
                                        <span class="text-[11px] font-medium text-ink-soft tabular-nums">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </x-card>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
