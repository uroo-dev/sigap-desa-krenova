@extends('layouts.dashboard-rt')

@php
    use App\Enums\CatatanVerifikasiRt;
    use App\Enums\LaporanStatus;
    use Illuminate\Support\Facades\Storage;

    $canProgressOrFinish = ($laporan->status === LaporanStatus::DIVERIFIKASI_RT && $laporan->jalur_penanganan === 'mandiri')
        || $laporan->status === LaporanStatus::DALAM_PROSES
        || $laporan->status === LaporanStatus::DIINSTRUKSIKAN;

    $canForwardKades = $laporan->status === LaporanStatus::DIVERIFIKASI_RT && $laporan->jalur_penanganan === 'kades';
    $canRankRt = $laporan->isEditableByRtForPrioritas();
    $hasAction = $laporan->status === LaporanStatus::BARU || $canProgressOrFinish || $canForwardKades || $canRankRt;

    $defaultVerifyTab = $errors->has('catatan_rt') && old('_action_mode') === 'tolak' ? 'tolak' : 'verifikasi';
    $defaultProgressTab = ($errors->has('foto_sebelum') || $errors->has('foto_sesudah') || $errors->has('konfirmasi')) ? 'selesai' : 'progres';
@endphp

@section('title', "Detail Laporan {$laporan->nomor_laporan} — Ketua RT")
@section('page-title', "Detail Laporan: {$laporan->nomor_laporan}")
@section('page-subtitle', 'Ringkasan aduan warga, lokasi peta, riwayat, dan tindakan RT')

@section('content')
    <div
        x-data="{
            mobileTab: '{{ $errors->any() ? 'aksi' : 'detail' }}',
            isDesktop: window.innerWidth >= 1024
        }"
        @resize.window="isDesktop = window.innerWidth >= 1024"
        x-effect="if (isDesktop || mobileTab === 'detail') { setTimeout(() => { const el = document.getElementById('rt-detail-map'); if (el?._leafletMap) el._leafletMap.invalidateSize(); }, 80); }"
        class="space-y-4"
        data-gsap="fade-up"
    >
        {{-- Top Bar: Kembali + Status --}}
        <div class="flex items-center justify-between gap-3">
            <x-button :href="route('rt.laporan.index')" :navigate="true" variant="outline" size="sm" icon="arrow-left">
                Kembali
            </x-button>

            <div class="flex flex-wrap items-center gap-1.5">
                <x-badge :tone="$laporan->prioritasEnum()->tone()">
                    {{ $laporan->prioritasBadgeLabel() }}
                </x-badge>
                @if ($laporan->urgensi)
                    <x-badge :tone="$laporan->urgensi === 'tinggi' ? 'danger' : ($laporan->urgensi === 'sedang' ? 'warning' : 'neutral')">
                        Urgensi {{ ucfirst($laporan->urgensi) }}
                    </x-badge>
                @endif
                <x-badge :status="$laporan->status" />
            </div>
        </div>

        {{-- Segmented Tab Switcher Mobile/Tablet (< lg) --}}
        <div class="grid lg:hidden {{ $hasAction ? 'grid-cols-3' : 'grid-cols-2' }} gap-1 p-1 rounded-full bg-white/85 ring-1 ring-primary/[0.08] shadow-soft text-xs font-semibold">
            <button
                type="button"
                @click="mobileTab = 'detail'"
                :class="mobileTab === 'detail' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Detail &amp; Peta
            </button>
            @if ($hasAction)
                <button
                    type="button"
                    @click="mobileTab = 'aksi'"
                    :class="mobileTab === 'aksi' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                    class="py-2 rounded-full transition cursor-pointer"
                >
                    Tindakan RT
                </button>
            @endif
            <button
                type="button"
                @click="mobileTab = 'riwayat'"
                :class="mobileTab === 'riwayat' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Riwayat
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">
            {{-- Kolom Kiri (Desktop): Ringkasan Aduan + Foto + Riwayat --}}
            <div class="lg:col-span-7 space-y-4">
                {{-- Ringkasan Aduan --}}
                <div x-show="isDesktop || mobileTab === 'detail'">
                    <x-card>
                        <div class="space-y-3.5">
                            <div>
                                <h3 class="font-heading text-lg sm:text-xl font-extrabold text-ink leading-snug">
                                    {{ $laporan->judul }}
                                </h3>
                                <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-soft tabular-nums">
                                    <span>{{ $laporan->kategori?->nama ?? '-' }}</span>
                                    <span aria-hidden="true" class="text-primary/25">&bull;</span>
                                    <span>{{ $laporan->created_at?->format('d M Y, H:i') }}</span>
                                    @if ($laporan->jalur_penanganan)
                                        <span aria-hidden="true" class="text-primary/25">&bull;</span>
                                        <span class="font-medium text-primary">Jalur {{ ucfirst($laporan->jalur_penanganan) }}</span>
                                    @endif
                                </div>
                                <div class="mt-2">
                                    <x-laporan-ai-badges :laporan="$laporan" :showSummary="true" />
                                </div>
                            </div>

                            <p class="text-sm text-ink-soft leading-relaxed whitespace-pre-line">{{ $laporan->deskripsi }}</p>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-3 border-t border-primary/[0.06] text-xs">
                                <div>
                                    <span class="text-ink-muted">Pelapor</span>
                                    <p class="mt-0.5 font-semibold text-ink">
                                        {{ $laporan->user?->name ?? '-' }}
                                    </p>
                                </div>
                                <div>
                                    <span class="text-ink-muted">Lokasi</span>
                                    <p class="mt-0.5 font-semibold text-ink">{{ $laporan->alamat_lokasi ?? ($laporan->rt?->nama ?? '-') }}</p>
                                </div>
                            </div>

                            @if ($laporan->pendukung->isNotEmpty())
                                <div class="pt-3 border-t border-primary/[0.06] space-y-2">
                                    <p class="text-xs font-bold text-ink">Laporan Warga Serupa yang Tergabung ({{ $laporan->poin_laporan }} Poin)</p>
                                    <div class="space-y-2">
                                        @foreach ($laporan->pendukung as $pendukung)
                                            <div class="rounded-xl bg-primary-softer/60 ring-1 ring-primary/[0.08] p-3 text-xs space-y-1">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <span class="font-bold text-ink">{{ $pendukung->user?->name ?? 'Warga' }}</span>
                                                    <span class="text-[11px] text-primary font-semibold tabular-nums">
                                                        Radius {{ $pendukung->jarak_meter ?? 0 }} m · {{ $pendukung->created_at?->format('d M Y, H:i') }}
                                                    </span>
                                                </div>
                                                <p class="font-semibold text-ink-soft">{{ $pendukung->judul }}</p>
                                                <p class="text-ink-soft leading-relaxed">{{ $pendukung->deskripsi }}</p>
                                                @if ($pendukung->catatan_ai)
                                                    <p class="text-[11px] text-primary/80 italic">AI: {{ $pendukung->catatan_ai }}</p>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($laporan->catatan_rt || $laporan->rekomendasi_kades)
                                <div class="space-y-2 pt-1">
                                    @if ($laporan->catatan_rt)
                                        <div class="border-l-2 border-primary/35 pl-3 py-0.5 text-xs">
                                            <p class="font-semibold text-primary">Catatan Verifikasi RT</p>
                                            <p class="text-ink-soft mt-0.5 leading-relaxed">{{ $laporan->catatan_rt }}</p>
                                        </div>
                                    @endif

                                    @if ($laporan->rekomendasi_kades)
                                        <div class="border-l-2 border-secondary pl-3 py-0.5 text-xs">
                                            <p class="font-semibold text-primary-dark">Rekomendasi ke Kepala Desa</p>
                                            <p class="text-ink-soft mt-0.5 leading-relaxed whitespace-pre-line">{{ $laporan->rekomendasi_kades }}</p>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            {{-- Galeri Foto Terpadu --}}
                            @if ($laporan->foto || (is_array($laporan->foto_verifikasi) && count($laporan->foto_verifikasi) > 0) || $laporan->foto_sebelum || $laporan->foto_sesudah)
                                <div class="space-y-3 pt-2 border-t border-primary/[0.06]">
                                    @if ($laporan->foto)
                                        <div>
                                            <p class="text-xs font-semibold text-ink-soft mb-1.5">Foto Aduan Warga <span class="text-[11px] font-normal text-ink-muted">(klik untuk layar penuh)</span></p>
                                            <img src="{{ Storage::disk('public')->url($laporan->foto) }}" data-lightbox data-title="Foto Aduan {{ $laporan->nomor_laporan }}" alt="Foto Aduan {{ $laporan->nomor_laporan }}" class="w-full rounded-xl max-h-64 object-cover ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition">
                                        </div>
                                    @endif

                                    @if (is_array($laporan->foto_verifikasi) && count($laporan->foto_verifikasi) > 0)
                                        <div>
                                            <p class="text-xs font-semibold text-ink-soft mb-1.5">Foto Cek Lapangan RT</p>
                                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                                @foreach ($laporan->foto_verifikasi as $path)
                                                    <img src="{{ Storage::disk('public')->url($path) }}" data-lightbox data-title="Foto Cek Lapangan RT — {{ $laporan->nomor_laporan }}" alt="Foto Verifikasi RT" class="rounded-xl h-24 w-full object-cover ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition">
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if ($laporan->foto_sebelum || $laporan->foto_sesudah)
                                        <div class="grid grid-cols-2 gap-2.5">
                                            @if ($laporan->foto_sebelum)
                                                <div>
                                                    <p class="text-xs font-semibold text-ink-soft mb-1">Sebelum</p>
                                                    <img src="{{ Storage::disk('public')->url($laporan->foto_sebelum) }}" data-lightbox data-title="Foto Sebelum — {{ $laporan->nomor_laporan }}" alt="Foto Sebelum" class="rounded-xl h-32 w-full object-cover ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition">
                                                </div>
                                            @endif
                                            @if ($laporan->foto_sesudah)
                                                <div>
                                                    <p class="text-xs font-semibold text-primary mb-1">Sesudah Selesai</p>
                                                    <img src="{{ Storage::disk('public')->url($laporan->foto_sesudah) }}" data-lightbox data-title="Foto Sesudah Selesai — {{ $laporan->nomor_laporan }}" alt="Foto Sesudah" class="rounded-xl h-32 w-full object-cover ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition">
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </x-card>
                </div>

                {{-- Timeline Penanganan & Audit --}}
                <div x-show="isDesktop || mobileTab === 'riwayat'">
                    <x-card title="Riwayat Penanganan">
                        @if ($laporan->progress->isEmpty() && $logs->isEmpty())
                            <p class="text-xs text-ink-soft">Belum ada catatan progres atau aktivitas tambahan.</p>
                        @else
                            <ol class="relative border-s border-primary/15 ml-2 space-y-4">
                                @foreach ($laporan->progress as $prog)
                                    <li class="ms-4">
                                        <span class="absolute -start-1.5 mt-1.5 w-3 h-3 rounded-full bg-white ring-2 ring-primary"></span>
                                        <div class="space-y-1 text-xs">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="font-semibold text-primary">{{ $prog->user?->name ?? 'Ketua RT' }}</span>
                                                <span class="font-mono text-[11px] text-ink-muted tabular-nums">{{ $prog->created_at?->format('d M Y, H:i') }}</span>
                                            </div>
                                            <p class="text-ink leading-relaxed">{{ $prog->catatan }}</p>
                                            @if (is_array($prog->foto) && count($prog->foto) > 0)
                                                <div class="flex flex-wrap gap-2 pt-1">
                                                    @foreach ($prog->foto as $fPath)
                                                        <img src="{{ Storage::disk('public')->url($fPath) }}" data-lightbox data-title="Bukti Progres — {{ $laporan->nomor_laporan }}" alt="Bukti Progres" class="h-14 w-20 rounded-lg object-cover ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition">
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach

                                @foreach ($logs as $log)
                                    <li class="ms-4">
                                        <span class="absolute -start-1.5 mt-1.5 w-3 h-3 rounded-full bg-primary-softer ring-2 ring-primary/40"></span>
                                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <span class="text-ink-soft">{{ $log->description }}</span>
                                            <span class="font-mono text-[11px] text-ink-muted tabular-nums shrink-0">{{ $log->created_at?->format('d M Y, H:i') }}</span>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </x-card>
                </div>
            </div>

            {{-- Kolom Kanan (Desktop): Peta Lokasi + Panel Aksi RT yang Fokus --}}
            <div class="lg:col-span-5 space-y-4" id="panel-aksi-rt">
                <div x-show="isDesktop || mobileTab === 'detail'">
                    <x-card title="Lokasi Kejadian">
                        <div id="rt-detail-map" class="isolate relative z-0 w-full h-56 sm:h-64 rounded-xl overflow-hidden ring-1 ring-primary/[0.1] bg-primary-softer"></div>
                        <p class="mt-2 text-[11px] font-mono text-ink-muted tabular-nums">
                            {{ $laporan->latitude }}, {{ $laporan->longitude }}
                        </p>
                    </x-card>
                </div>

                <div x-show="isDesktop || mobileTab === 'aksi'" class="space-y-4">
                    @if ($canRankRt)
                        <x-laporan-prioritas-form
                            :laporan="$laporan"
                            :action="route('rt.laporan.prioritas', $laporan)"
                            title="Peringkat Prioritas Ketua RT"
                            subtitle="Prioritas awal berasal dari kategori laporan; atur tingkat atau peringkat urutan untuk penanganan RT"
                        />
                    @endif

                    @if ($laporan->status === LaporanStatus::BARU)
                        <x-card title="Tindakan Verifikasi RT">
                            <div
                                x-data="{
                                    actionTab: '{{ $defaultVerifyTab }}',
                                    catatanVerify: @js(old('_action_mode') !== 'tolak' ? old('catatan_rt', '') : ''),
                                    catatanReject: @js(old('_action_mode') === 'tolak' ? old('catatan_rt', '') : ''),
                                }"
                                class="space-y-4"
                            >
                                <div class="grid grid-cols-2 gap-1 p-1 rounded-full bg-primary-softer/80 ring-1 ring-primary/[0.08] text-xs font-semibold">
                                    <button
                                        type="button"
                                        @click="actionTab = 'verifikasi'"
                                        :class="actionTab === 'verifikasi' ? 'bg-primary text-white shadow-soft' : 'text-ink-soft hover:text-primary'"
                                        class="py-2 rounded-full transition cursor-pointer"
                                    >
                                        Setujui
                                    </button>
                                    <button
                                        type="button"
                                        @click="actionTab = 'tolak'"
                                        :class="actionTab === 'tolak' ? 'bg-danger text-white shadow-soft' : 'text-ink-soft hover:text-danger'"
                                        class="py-2 rounded-full transition cursor-pointer"
                                    >
                                        Tolak
                                    </button>
                                </div>

                                {{-- Form Setujui & Verifikasi --}}
                                <form x-show="actionTab === 'verifikasi'" method="POST" action="{{ route('rt.laporan.verifikasi', $laporan) }}" enctype="multipart/form-data" class="space-y-3.5">
                                    @csrf
                                    <input type="hidden" name="_action_mode" value="verifikasi">

                                    <div>
                                        <label for="jalur_penanganan" class="block text-xs font-semibold text-ink mb-1.5">Jalur Penanganan <span class="text-danger">*</span></label>
                                        <select id="jalur_penanganan" name="jalur_penanganan" required class="w-full h-11 px-4 rounded-xl bg-white ring-1 ring-primary/[0.15] text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                                            <option value="mandiri" @selected(old('jalur_penanganan', 'mandiri') === 'mandiri')>Tangani Mandiri RT</option>
                                            <option value="kades" @selected(old('jalur_penanganan') === 'kades')>Ajukan ke Kepala Desa</option>
                                        </select>
                                        @error('jalur_penanganan') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                    </div>

                                    @php
                                        $fotoLaporanBawaan = $laporan->defaultVerifikasiFotoPaths();
                                        $hasFotoBawaan = count($fotoLaporanBawaan) > 0;
                                    @endphp

                                    <div
                                        x-data="{
                                            hasFotoBawaan: @js($hasFotoBawaan),
                                            useLaporanFoto: @js($hasFotoBawaan && old('gunakan_foto_laporan', '1') !== '0'),
                                            selectedCount: 0,
                                        }"
                                        class="space-y-2"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <label for="foto_verifikasi" class="block text-xs font-semibold text-ink">
                                                Foto Cek Lapangan (1–3 foto) <span class="text-danger">*</span>
                                            </label>
                                            @if ($hasFotoBawaan)
                                                <span
                                                    x-show="useLaporanFoto && selectedCount === 0"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-primary-light text-primary text-[10.5px] font-semibold"
                                                >
                                                    <i data-lucide="sparkles" class="w-3 h-3"></i>
                                                    Otomatis dari Foto Laporan
                                                </span>
                                            @endif
                                        </div>

                                        @if ($hasFotoBawaan)
                                            <input type="hidden" name="gunakan_foto_laporan" :value="(useLaporanFoto && selectedCount === 0) ? '1' : '0'">

                                            <div class="p-3 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/15 space-y-2.5">
                                                <div class="flex items-center justify-between gap-2">
                                                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-ink cursor-pointer">
                                                        <input
                                                            type="checkbox"
                                                            x-model="useLaporanFoto"
                                                            @change="if (useLaporanFoto) { selectedCount = 0; $refs.fotoVerifikasiInput.value = ''; }"
                                                            class="rounded border-primary/30 text-primary focus:ring-primary/30"
                                                        >
                                                        <span>Gunakan foto dari laporan warga ({{ count($fotoLaporanBawaan) }} foto)</span>
                                                    </label>
                                                </div>

                                                <div x-show="useLaporanFoto && selectedCount === 0" class="grid grid-cols-3 gap-2">
                                                    @foreach ($fotoLaporanBawaan as $bawaanPath)
                                                        @php
                                                            $bawaanUrl = \App\Models\Laporan::resolvePublicPathUrl($bawaanPath) ?? Storage::disk('public')->url($bawaanPath);
                                                        @endphp
                                                        <img
                                                            src="{{ $bawaanUrl }}"
                                                            data-lightbox
                                                            data-title="Foto Laporan Otomatis — {{ $laporan->nomor_laporan }}"
                                                            alt="Foto Cek Lapangan Otomatis"
                                                            class="rounded-xl h-16 w-full object-cover ring-1 ring-primary/15 cursor-zoom-in hover:opacity-90 transition"
                                                        >
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif

                                        <div>
                                            <input
                                                id="foto_verifikasi"
                                                x-ref="fotoVerifikasiInput"
                                                type="file"
                                                name="foto_verifikasi[]"
                                                multiple
                                                accept="image/png,image/jpeg,image/webp"
                                                :required="!hasFotoBawaan || !useLaporanFoto"
                                                @change="selectedCount = $event.target.files ? $event.target.files.length : 0; if (selectedCount > 0) { useLaporanFoto = false; }"
                                                class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-3.5 file:rounded-full file:border-0 file:bg-primary-light file:text-primary file:font-semibold"
                                            >
                                            @if ($hasFotoBawaan)
                                                <p class="mt-1 text-[11px] text-ink-soft" x-show="useLaporanFoto && selectedCount === 0">
                                                    Foto cek lapangan otomatis menggunakan foto laporan warga. Pilih file di atas hanya jika ingin menggantinya dengan foto cek lapangan baru.
                                                </p>
                                            @endif
                                        </div>

                                        @error('foto_verifikasi') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                        @error('foto_verifikasi.*') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label for="preset_catatan_verifikasi" class="block text-xs font-semibold text-ink mb-1.5">
                                            Template Catatan Cepat (Enum)
                                        </label>
                                        <select
                                            id="preset_catatan_verifikasi"
                                            @change="catatanVerify = $event.target.value"
                                            class="w-full h-10 px-4 rounded-xl bg-primary-softer/60 ring-1 ring-primary/[0.15] text-xs font-medium text-ink focus:outline-none focus:ring-2 focus:ring-primary/30"
                                        >
                                            <option value="">— Kosongkan / tulis bebas di bawah —</option>
                                            @foreach (CatatanVerifikasiRt::approvalOptions() as $preset)
                                                <option value="{{ $preset->value }}">{{ $preset->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <x-textarea
                                        label="Catatan Verifikasi (Opsional)"
                                        name="catatan_rt"
                                        rows="3"
                                        x-model="catatanVerify"
                                        placeholder="Boleh dikosongkan, pilih template enum di atas, atau tulis langsung..."
                                    />

                                    <x-button type="submit" variant="primary" size="md" icon="check-circle" class="w-full">
                                        Setujui &amp; Verifikasi
                                    </x-button>
                                </form>

                                {{-- Form Tolak --}}
                                <form x-show="actionTab === 'tolak'" x-cloak method="POST" action="{{ route('rt.laporan.tolak', $laporan) }}" class="space-y-3.5">
                                    @csrf
                                    <input type="hidden" name="_action_mode" value="tolak">

                                    <div>
                                        <label for="preset_catatan_tolak" class="block text-xs font-semibold text-ink mb-1.5">
                                            Template Alasan Cepat (Enum)
                                        </label>
                                        <select
                                            id="preset_catatan_tolak"
                                            @change="catatanReject = $event.target.value"
                                            class="w-full h-10 px-4 rounded-xl bg-danger/[0.04] ring-1 ring-danger/20 text-xs font-medium text-ink focus:outline-none focus:ring-2 focus:ring-danger/30"
                                        >
                                            <option value="">— Kosongkan / tulis bebas di bawah —</option>
                                            @foreach (CatatanVerifikasiRt::rejectionOptions() as $preset)
                                                <option value="{{ $preset->value }}">{{ $preset->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <x-textarea
                                        label="Alasan Penolakan (Opsional)"
                                        name="catatan_rt"
                                        rows="3"
                                        x-model="catatanReject"
                                        placeholder="Boleh dikosongkan, pilih alasan enum di atas, atau tulis langsung..."
                                    />

                                    <x-button type="submit" variant="danger" size="md" icon="x-circle" class="w-full">
                                        Tolak Laporan
                                    </x-button>
                                </form>
                            </div>
                        </x-card>
                    @elseif ($canProgressOrFinish)
                        <x-card title="Penanganan Mandiri RT">
                            <div x-data="{ workTab: '{{ $defaultProgressTab }}' }" class="space-y-4">
                                <div class="grid grid-cols-2 gap-1 p-1 rounded-full bg-primary-softer/80 ring-1 ring-primary/[0.08] text-xs font-semibold">
                                    <button
                                        type="button"
                                        @click="workTab = 'progres'"
                                        :class="workTab === 'progres' ? 'bg-primary text-white shadow-soft' : 'text-ink-soft hover:text-primary'"
                                        class="py-2 rounded-full transition cursor-pointer"
                                    >
                                        Update Progres
                                    </button>
                                    <button
                                        type="button"
                                        @click="workTab = 'selesai'"
                                        :class="workTab === 'selesai' ? 'bg-success text-white shadow-soft' : 'text-ink-soft hover:text-success'"
                                        class="py-2 rounded-full transition cursor-pointer"
                                    >
                                        Tandai Selesai
                                    </button>
                                </div>

                                {{-- Tab 1: Update Progres --}}
                                <form x-show="workTab === 'progres'" method="POST" action="{{ route('rt.laporan.progress', $laporan) }}" enctype="multipart/form-data" class="space-y-3.5">
                                    @csrf
                                    <x-textarea label="Catatan Progres (min. 10 karakter)" name="catatan" rows="3" placeholder="Contoh: Perbaikan saluran air sudah berjalan 60%..." required />

                                    <div>
                                        <label for="foto_progress" class="block text-xs font-semibold text-ink mb-1.5">Foto Dokumentasi (Opsional)</label>
                                        <input id="foto_progress" type="file" name="foto[]" multiple accept="image/png,image/jpeg,image/webp" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-3.5 file:rounded-full file:border-0 file:bg-primary-light file:text-primary file:font-semibold">
                                    </div>

                                    <x-button type="submit" variant="secondary" size="md" icon="refresh-cw" class="w-full">
                                        Simpan Progres
                                    </x-button>
                                </form>

                                {{-- Tab 2: Tandai Selesai --}}
                                <form x-show="workTab === 'selesai'" x-cloak method="POST" action="{{ route('rt.laporan.selesai', $laporan) }}" enctype="multipart/form-data" class="space-y-3.5">
                                    @csrf
                                    <div>
                                        <label for="foto_sebelum" class="block text-xs font-semibold text-ink mb-1.5">Foto Sebelum Penanganan <span class="text-danger">*</span></label>
                                        <input id="foto_sebelum" type="file" name="foto_sebelum" accept="image/png,image/jpeg,image/webp" required class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-3.5 file:rounded-full file:border-0 file:bg-primary-light file:text-primary file:font-semibold">
                                        @error('foto_sebelum') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label for="foto_sesudah" class="block text-xs font-semibold text-ink mb-1.5">Foto Sesudah Selesai <span class="text-danger">*</span></label>
                                        <input id="foto_sesudah" type="file" name="foto_sesudah" accept="image/png,image/jpeg,image/webp" required class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-3.5 file:rounded-full file:border-0 file:bg-primary-light file:text-primary file:font-semibold">
                                        @error('foto_sesudah') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                    </div>

                                    <x-textarea label="Catatan Penyelesaian (Opsional)" name="catatan_penyelesaian" rows="2" placeholder="Ringkasan hasil pekerjaan..." />

                                    <label class="inline-flex items-start gap-2 text-xs text-ink cursor-pointer">
                                        <input type="checkbox" name="konfirmasi" value="1" required class="mt-0.5 rounded border-primary/30 text-primary">
                                        <span>Saya memastikan pekerjaan di lokasi telah selesai dengan baik.</span>
                                    </label>

                                    <x-button type="submit" variant="primary" size="md" icon="check-circle-2" class="w-full">
                                        Tandai Selesai RT
                                    </x-button>
                                </form>
                            </div>
                        </x-card>
                    @elseif ($canForwardKades)
                        <x-card title="Ajukan ke Kepala Desa" subtitle="Kirim rekomendasi resmi &amp; tingkat urgensi">
                            <form method="POST" action="{{ route('rt.laporan.ajukan-kades', $laporan) }}" enctype="multipart/form-data" class="space-y-3.5">
                                @csrf
                                <div>
                                    <label for="urgensi" class="block text-xs font-semibold text-ink mb-1.5">Tingkat Urgensi <span class="text-danger">*</span></label>
                                    <select id="urgensi" name="urgensi" required class="w-full h-11 px-3.5 rounded-xl bg-white ring-1 ring-primary/[0.15] text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        <option value="sedang" @selected(old('urgensi', 'sedang') === 'sedang')>Sedang</option>
                                        <option value="tinggi" @selected(old('urgensi') === 'tinggi')>Tinggi (Prioritas)</option>
                                        <option value="rendah" @selected(old('urgensi') === 'rendah')>Rendah</option>
                                    </select>
                                </div>

                                <x-textarea label="Rekomendasi untuk Kades (min. 20 karakter)" name="rekomendasi_kades" rows="3" placeholder="Jelaskan kebutuhan material, tenaga, atau anggaran..." required />

                                <x-textarea label="Catatan Tambahan (Opsional)" name="catatan_tambahan" rows="2" placeholder="Informasi akses lokasi atau kontak warga..." />

                                <div>
                                    <label for="bukti_foto" class="block text-xs font-semibold text-ink mb-1.5">Tambahan Foto Bukti (Opsional)</label>
                                    <input id="bukti_foto" type="file" name="bukti_foto" accept="image/png,image/jpeg,image/webp" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-3.5 file:rounded-full file:border-0 file:bg-primary-light file:text-primary file:font-semibold">
                                    @error('bukti_foto') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>

                                <x-button type="submit" variant="primary" size="md" icon="send" class="w-full">
                                    Kirim ke Kepala Desa
                                </x-button>
                            </form>
                        </x-card>
                    @else
                        <div class="rounded-2xl bg-white/85 ring-1 ring-primary/[0.08] px-4 py-3 text-xs text-ink-soft flex items-start gap-2.5">
                            <i data-lucide="info" class="w-4 h-4 text-primary/70 shrink-0 mt-0.5"></i>
                            <span>Laporan ini berstatus <strong class="text-ink">{{ $laporan->status->label() }}</strong>. Pantau perkembangan pada riwayat penanganan.</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <x-gis-boundaries />
    <script>
        (function () {
            function initRtDetailMap() {
                const container = document.getElementById('rt-detail-map');
                if (!container || typeof L === 'undefined') return;
                if (container._leafletMap) container._leafletMap.remove();

                const lat = {{ (float) $laporan->latitude }};
                const lng = {{ (float) $laporan->longitude }};
                const map = L.map(container).setView([lat, lng], 17);
                container._leafletMap = map;
                window.SigapMap?.addBaseLayer(map);

                window.SigapGisBoundaries?.render(map, {
                    highlightRtId: @json($laporan->rt_id),
                    interactive: true,
                });

                @php
                    $issueHoverPayload = [
                        'fotoUrl' => $laporan->resolvedFotoUrl(),
                        'judul' => $laporan->judul,
                        'nomor' => $laporan->nomor_laporan,
                        'statusLabel' => $laporan->status->label(),
                        'kategori' => $laporan->kategori?->nama,
                        'rt' => $laporan->rt?->nama,
                        'color' => $laporan->status->mapColor(),
                    ];
                @endphp
                const detailMarker = L.marker([lat, lng]).addTo(map).bindPopup(@json($laporan->nomor_laporan));
                window.SigapMap?.bindIssueTooltip(detailMarker, @json($issueHoverPayload));
                detailMarker.openPopup();
                setTimeout(() => map.invalidateSize(), 120);
            }

            window.__sigapHooks = window.__sigapHooks || {};
            if (!window.__sigapHooks.rtDetailMap) {
                window.__sigapHooks.rtDetailMap = initRtDetailMap;
                document.addEventListener('DOMContentLoaded', () => window.__sigapHooks.rtDetailMap?.());
                document.addEventListener('livewire:navigated', () => window.__sigapHooks.rtDetailMap?.());
            } else {
                window.__sigapHooks.rtDetailMap = initRtDetailMap;
            }
        })();
    </script>
@endpush
