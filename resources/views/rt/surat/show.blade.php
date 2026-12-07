@extends('layouts.dashboard-rt')

@php
    use App\Enums\SuratStatus;

    $isPendingRt = $surat->status === SuratStatus::DIAJUKAN;

    $warga = $surat->user?->warga;
    $pemohonArr = is_array($surat->data_isian['_pemohon'] ?? null) ? $surat->data_isian['_pemohon'] : [];
    $berkasList = is_array($surat->data_isian['_berkas'] ?? null) ? $surat->data_isian['_berkas'] : [];
    $extraIsian = collect($surat->data_isian ?? [])
        ->reject(fn ($v, $k) => str_starts_with((string) $k, '_'));

    $fieldLabels = collect($surat->jenis?->effectiveFormFields() ?? [])
        ->pluck('label', 'key')
        ->all();

    $pemohonNama = $pemohonArr['nama'] ?? $warga?->nama_lengkap ?? $surat->user?->name ?? '-';
    $pemohonAlamat = $pemohonArr['alamat'] ?? $warga?->alamat ?? null;
    $pemohonKontak = $pemohonArr['telepon'] ?? $pemohonArr['no_hp'] ?? $warga?->no_hp ?? $surat->user?->phone ?? null;

    $defaultDecisionTab = ($errors->has('catatan_rt') && old('_action_mode') === 'tolak')
        ? 'tolak'
        : 'setujui';
@endphp

@section('title', 'Periksa Pengajuan Surat #' . $surat->id . ' — SIGAP')
@section('page-title', 'Periksa Pengajuan Surat Warga')
@section('page-subtitle', ($surat->jenis?->nama ?? 'Pengajuan Surat') . ' · ' . $pemohonNama)

@section('content')
    <div
        x-data="{
            mobileTab: '{{ ($errors->any() && $isPendingRt) ? 'aksi' : 'detail' }}',
            isDesktop: window.innerWidth >= 1024,
            jumpToAksi() {
                this.mobileTab = 'aksi';
                this.$nextTick(() => document.getElementById('panel-keputusan-rt')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            }
        }"
        @resize.window="isDesktop = window.innerWidth >= 1024"
        class="space-y-4"
        data-gsap="fade-up"
    >
        {{-- Top Bar: Kembali + Status --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <x-button :href="route('rt.surat.index')" :navigate="true" variant="outline" size="sm" icon="arrow-left">
                Kembali
            </x-button>

            <div class="flex items-center gap-2">
                <x-button :href="route('rt.surat.preview', $surat)" target="_blank" variant="ghost" size="sm" icon="file-text" class="hidden sm:inline-flex">
                    Lihat Surat (PDF)
                </x-button>
                <x-badge :status="$surat->status" />
            </div>
        </div>

        {{-- Panduan Singkat untuk Pengguna Awam --}}
        @if ($isPendingRt)
            <div class="rounded-2xl bg-primary-light/70 ring-1 ring-primary/15 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-2.5 text-xs sm:text-sm text-ink">
                    <i data-lucide="info" class="w-4 h-4 text-primary shrink-0 mt-0.5"></i>
                    <p class="leading-relaxed">
                        <strong class="text-primary">Cara memeriksa:</strong> Pastikan nama, alamat, keperluan, dan contoh surat PDF sudah benar. Setelah itu pilih <strong class="text-ink">Setujui</strong> atau <strong class="text-ink">Tolak</strong>.
                    </p>
                </div>

                <button
                    type="button"
                    @click="jumpToAksi()"
                    class="lg:hidden inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-primary text-white text-xs font-semibold shadow-sm shrink-0 cursor-pointer"
                >
                    <span>Pilih Keputusan</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                </button>
            </div>
        @endif

        {{-- Segmented Tab Switcher Mobile/Tablet (< lg) --}}
        <div class="grid lg:hidden {{ $isPendingRt ? 'grid-cols-4' : 'grid-cols-3' }} gap-1 p-1 rounded-full bg-white/85 ring-1 ring-primary/[0.08] shadow-soft text-xs font-semibold">
            <button
                type="button"
                @click="mobileTab = 'detail'"
                :class="mobileTab === 'detail' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Data
            </button>
            <button
                type="button"
                @click="mobileTab = 'pdf'"
                :class="mobileTab === 'pdf' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Surat
            </button>
            @if ($isPendingRt)
                <button
                    type="button"
                    @click="mobileTab = 'aksi'"
                    :class="mobileTab === 'aksi' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                    class="py-2 rounded-full transition cursor-pointer"
                >
                    Keputusan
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
            {{-- Kolom Kiri (Desktop): Data Pengajuan, Pratinjau PDF, & Riwayat --}}
            <div class="lg:col-span-7 space-y-4">
                {{-- Ringkasan Pengajuan --}}
                <div x-show="isDesktop || mobileTab === 'detail'" class="space-y-4">
                    <x-card>
                        <div class="space-y-4">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-primary">Jenis Surat yang Diajukan</p>
                                <h3 class="mt-0.5 font-heading text-lg sm:text-xl font-extrabold text-ink leading-snug">
                                    {{ $surat->jenis?->nama ?? 'Pengajuan Surat Warga' }}
                                </h3>
                                <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-soft tabular-nums">
                                    <span>{{ $surat->rt?->nama ?? 'RT' }}</span>
                                    <span aria-hidden="true" class="text-primary/25">&bull;</span>
                                    <span>Diajukan {{ ($surat->tanggal_pengajuan ?? $surat->created_at)?->format('d M Y, H:i') }}</span>
                                </div>
                            </div>

                            {{-- Siapa Pemohonnya --}}
                            <div class="pt-3 border-t border-primary/[0.06] space-y-2">
                                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-primary/60">Data Pemohon</p>
                                <dl class="divide-y divide-primary/[0.06] text-xs sm:text-sm">
                                    <div class="py-2 flex items-center justify-between gap-4">
                                        <dt class="text-ink-soft">Nama Warga</dt>
                                        <dd class="font-semibold text-ink text-right">{{ $pemohonNama }}</dd>
                                    </div>
                                    @if ($pemohonAlamat)
                                        <div class="py-2 flex items-start justify-between gap-4">
                                            <dt class="text-ink-soft shrink-0">Alamat</dt>
                                            <dd class="text-ink text-right">{{ $pemohonAlamat }}</dd>
                                        </div>
                                    @endif
                                    @if ($pemohonKontak)
                                        <div class="py-2 flex items-center justify-between gap-4">
                                            <dt class="text-ink-soft">No. HP / Kontak</dt>
                                            <dd class="font-mono text-ink text-right">{{ $pemohonKontak }}</dd>
                                        </div>
                                    @endif
                                </dl>
                            </div>

                            {{-- Keterangan & Keperluan Surat --}}
                            @if ($extraIsian->isNotEmpty())
                                <div class="pt-3 border-t border-primary/[0.06] space-y-2">
                                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-primary/60">Keterangan yang Diisi Warga</p>
                                    <dl class="divide-y divide-primary/[0.06] rounded-xl bg-primary-softer/50 ring-1 ring-primary/[0.06] px-3.5 text-xs">
                                        @foreach ($extraIsian as $k => $v)
                                            @php
                                                $label = $fieldLabels[$k] ?? ucwords(str_replace('_', ' ', (string) $k));
                                                $displayVal = is_bool($v)
                                                    ? ($v ? 'Ya' : 'Tidak')
                                                    : (is_scalar($v) && trim((string) $v) !== '' ? (string) $v : (is_array($v) ? collect($v)->filter()->implode(', ') : '-'));
                                            @endphp
                                            <div class="py-2.5 flex items-start justify-between gap-4">
                                                <dt class="text-ink-soft">{{ $label }}</dt>
                                                <dd class="font-semibold text-ink text-right break-words max-w-[60%]">{{ $displayVal ?: '-' }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </div>
                            @endif

                            {{-- Lampiran Berkas Warga --}}
                            @if (count($berkasList) > 0)
                                <div class="pt-3 border-t border-primary/[0.06] space-y-2">
                                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-primary/60">Lampiran Berkas dari Warga</p>
                                    <div class="space-y-2">
                                        @foreach ($berkasList as $idx => $bItem)
                                            @php
                                                $isStruct = is_array($bItem) && filled($bItem['path'] ?? null);
                                                $docTitle = is_array($bItem)
                                                    ? ($bItem['persyaratan'] ?? ($bItem['original_name'] ?? 'Dokumen Lampiran'))
                                                    : ucwords(str_replace('_', ' ', (string) $idx));
                                                $docName = is_array($bItem)
                                                    ? ($bItem['original_name'] ?? 'berkas')
                                                    : (is_string($bItem) ? basename($bItem) : 'berkas');
                                                $ext = strtolower(pathinfo((string) $docName, PATHINFO_EXTENSION));
                                                $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
                                            @endphp
                                            <div class="rounded-xl bg-primary-softer/60 ring-1 ring-primary/[0.08] px-3.5 py-2.5 flex items-center justify-between gap-3">
                                                <div class="min-w-0">
                                                    <p class="text-xs font-semibold text-ink truncate">{{ $docTitle }}</p>
                                                    <p class="text-[11px] text-ink-soft truncate">{{ $docName }}</p>
                                                </div>

                                                @if ($isStruct)
                                                    <div class="flex items-center gap-1.5 shrink-0">
                                                        @if ($isImage)
                                                            <button
                                                                type="button"
                                                                data-lightbox
                                                                data-src="{{ route('rt.surat.berkas', ['surat' => $surat, 'index' => $idx, 'inline' => 1]) }}"
                                                                data-title="{{ $docTitle }}"
                                                                class="inline-flex h-8 items-center gap-1 rounded-full bg-white px-3 text-xs font-semibold text-primary ring-1 ring-primary/20 hover:bg-primary-light/60 cursor-pointer"
                                                            >
                                                                <i data-lucide="maximize-2" class="w-3.5 h-3.5"></i>
                                                                <span>Lihat</span>
                                                            </button>
                                                        @else
                                                            <a
                                                                href="{{ route('rt.surat.berkas', ['surat' => $surat, 'index' => $idx, 'inline' => 1]) }}"
                                                                target="_blank"
                                                                rel="noopener"
                                                                class="inline-flex h-8 items-center gap-1 rounded-full bg-white px-3 text-xs font-semibold text-primary ring-1 ring-primary/20 hover:bg-primary-light/60"
                                                            >
                                                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                                                                <span>Buka</span>
                                                            </a>
                                                        @endif

                                                        <a
                                                            href="{{ route('rt.surat.berkas', ['surat' => $surat, 'index' => $idx]) }}"
                                                            class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white text-ink-soft ring-1 ring-primary/15 hover:text-primary"
                                                            title="Unduh {{ $docName }}"
                                                            aria-label="Unduh {{ $docName }}"
                                                        >
                                                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                                        </a>
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Syarat Surat (ringkas, bisa dibuka) --}}
                            @if (count($surat->jenis?->persyaratan ?? []) > 0)
                                <details class="pt-3 border-t border-primary/[0.06] group">
                                    <summary class="flex items-center justify-between text-xs font-semibold text-ink-soft cursor-pointer select-none hover:text-primary">
                                        <span>Lihat Daftar Syarat Surat Ini ({{ count($surat->jenis->persyaratan) }})</span>
                                        <i data-lucide="chevron-down" class="w-4 h-4 transition-transform group-open:rotate-180"></i>
                                    </summary>
                                    <ul class="mt-2.5 space-y-1.5 text-xs text-ink">
                                        @foreach ($surat->jenis->persyaratan as $syarat)
                                            <li class="flex items-start gap-2">
                                                <i data-lucide="check-square" class="w-3.5 h-3.5 text-primary shrink-0 mt-0.5"></i>
                                                <span>{{ $syarat }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif

                            {{-- Status & Catatan RT untuk mobile ketika sudah diproses --}}
                            @if (! $isPendingRt)
                                <div class="lg:hidden pt-3 border-t border-primary/[0.06] space-y-2">
                                    <div class="rounded-xl bg-primary-softer/70 ring-1 ring-primary/10 p-3 text-xs text-ink-soft space-y-1">
                                        <p class="font-semibold text-ink">Status: {{ $surat->status->label() }}</p>
                                        @if ($surat->catatan_rt)
                                            <p><strong class="text-ink">Catatan Ketua RT:</strong> {{ $surat->catatan_rt }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            {{-- Aksi cepat ke Surat PDF / Keputusan pada mobile --}}
                            <div class="lg:hidden pt-3 border-t border-primary/[0.06] flex gap-2">
                                <button
                                    type="button"
                                    @click="mobileTab = 'pdf'"
                                    class="flex-1 h-10 rounded-full ring-1 ring-primary/20 bg-white text-primary text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                >
                                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                    <span>Lihat Contoh Surat</span>
                                </button>
                                @if ($isPendingRt)
                                    <button
                                        type="button"
                                        @click="jumpToAksi()"
                                        class="flex-1 h-10 rounded-full bg-primary text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-sm"
                                    >
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                        <span>Buat Keputusan</span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </x-card>
                </div>

                {{-- Pratinjau Dokumen PDF --}}
                <div x-show="isDesktop || mobileTab === 'pdf'" x-cloak>
                    <x-card title="Pratinjau Dokumen PDF" subtitle="Contoh tampilan surat yang akan diterbitkan kepala desa">
                        <x-slot:actions>
                            <x-button :href="route('rt.surat.preview', $surat)" target="_blank" variant="outline" size="sm" icon="external-link">
                                Buka Tab Baru
                            </x-button>
                        </x-slot:actions>

                        <div class="rounded-xl overflow-hidden ring-1 ring-primary/[0.12] bg-primary-softer">
                            <iframe
                                :src="(isDesktop || mobileTab === 'pdf') ? '{{ route('rt.surat.preview', $surat) }}' : null"
                                title="Pratinjau PDF Surat #{{ $surat->id }}"
                                class="w-full h-[460px] sm:h-[600px] bg-white"
                            ></iframe>
                        </div>

                        @if ($isPendingRt)
                            <div class="lg:hidden mt-3">
                                <button
                                    type="button"
                                    @click="jumpToAksi()"
                                    class="w-full h-10 rounded-full bg-primary text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-sm"
                                >
                                    <span>Sudah Sesuai? Berikan Keputusan</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        @endif
                    </x-card>
                </div>

                {{-- Timeline Aktivitas --}}
                <div x-show="isDesktop || mobileTab === 'riwayat'" x-cloak>
                    <x-card title="Riwayat Proses Surat">
                        @if ($logs->isEmpty())
                            <p class="text-xs text-ink-soft">Belum ada catatan proses untuk pengajuan ini.</p>
                        @else
                            <div class="space-y-3 border-l-2 border-primary/15 pl-4 ml-1.5">
                                @foreach ($logs as $log)
                                    <div class="relative">
                                        <span class="w-2.5 h-2.5 rounded-full bg-primary ring-4 ring-white absolute -left-[22px] top-1"></span>
                                        <p class="text-xs font-medium text-ink">{{ $log->description }}</p>
                                        <p class="mt-0.5 text-[11px] text-ink-muted tabular-nums">
                                            {{ $log->causer?->name ?? 'Sistem' }} &bull; {{ $log->created_at?->format('d M Y, H:i') }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </x-card>
                </div>
            </div>

            {{-- Kolom Kanan (Desktop) / Tab "Keputusan" (Mobile): Keputusan Pengantar RT --}}
            <div id="panel-keputusan-rt" x-show="isDesktop || mobileTab === 'aksi'" x-cloak class="lg:col-span-5 lg:sticky lg:top-24 space-y-4">
                @if ($isPendingRt)
                    <x-card title="Keputusan Pengantar RT" subtitle="Pilih salah satu keputusan di bawah ini">
                        <div x-data="{ actionTab: '{{ $defaultDecisionTab }}', rejectNote: @js(old('_action_mode') === 'tolak' ? old('catatan_rt', '') : '') }" class="space-y-4">
                            <div class="grid grid-cols-2 gap-1 p-1 rounded-full bg-primary-softer/80 ring-1 ring-primary/[0.08] text-xs font-semibold">
                                <button
                                    type="button"
                                    @click="actionTab = 'setujui'"
                                    :class="actionTab === 'setujui' ? 'bg-primary text-white shadow-soft' : 'text-ink-soft hover:text-primary'"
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

                            {{-- Form Setujui Pengantar --}}
                            <form x-show="actionTab === 'setujui'" method="POST" action="{{ route('rt.surat.approve', $surat) }}" class="space-y-3.5">
                                @csrf
                                <input type="hidden" name="_action_mode" value="setujui">

                                <div class="rounded-xl bg-primary-softer/70 ring-1 ring-primary/10 px-3.5 py-2.5 text-xs text-ink-soft leading-relaxed">
                                    Klik tombol hijau di bawah jika pemohon benar warga RT Anda dan data surat sudah sesuai. Pengajuan akan langsung dikirim ke Kepala Desa.
                                </div>

                                <x-textarea
                                    label="Catatan untuk Kepala Desa / Warga (Boleh dikosongkan)"
                                    name="catatan_rt"
                                    rows="2"
                                    placeholder="Contoh: Benar warga RT kami, surat pengantar disetujui..."
                                />

                                <x-button type="submit" variant="primary" size="md" icon="check-circle" class="w-full">
                                    Setujui &amp; Kirim ke Kepala Desa
                                </x-button>
                            </form>

                            {{-- Form Tolak Pengajuan --}}
                            <form x-show="actionTab === 'tolak'" x-cloak method="POST" action="{{ route('rt.surat.reject', $surat) }}" class="space-y-3.5">
                                @csrf
                                <input type="hidden" name="_action_mode" value="tolak">

                                <div class="rounded-xl bg-danger/5 ring-1 ring-danger/15 px-3.5 py-2.5 text-xs text-ink-soft leading-relaxed">
                                    Gunakan pilihan ini jika ada data yang salah atau syarat belum lengkap. Warga akan membaca alasan Anda agar dapat memperbaikinya.
                                </div>

                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <label for="catatan_rt_tolak" class="block text-xs font-semibold text-ink">
                                            Alasan Penolakan <span class="text-danger">*</span>
                                        </label>
                                        <span
                                            class="text-[11px] font-medium tabular-nums"
                                            :class="rejectNote.trim().length >= 20 ? 'text-success' : 'text-ink-muted'"
                                            x-text="rejectNote.trim().length + ' / min. 20 huruf'"
                                        ></span>
                                    </div>
                                    <textarea
                                        id="catatan_rt_tolak"
                                        name="catatan_rt"
                                        x-model="rejectNote"
                                        rows="3"
                                        required
                                        placeholder="Contoh: Foto KK kurang jelas atau alamat domisili belum lengkap..."
                                        class="w-full p-4 rounded-2xl bg-white/90 text-sm text-ink placeholder-ink-muted ring-1 focus:outline-none focus:ring-2 focus:ring-primary/30 transition-all {{ $errors->has('catatan_rt') ? 'ring-danger/50' : 'ring-primary/[0.12]' }}"
                                    ></textarea>
                                    @if ($errors->has('catatan_rt') && old('_action_mode') === 'tolak')
                                        <p class="mt-1.5 text-xs text-danger font-medium">{{ $errors->first('catatan_rt') }}</p>
                                    @endif
                                </div>

                                <x-button type="submit" variant="danger" size="md" icon="x-circle" class="w-full">
                                    Tolak &amp; Kembalikan ke Warga
                                </x-button>
                            </form>
                        </div>
                    </x-card>
                @else
                    <x-card title="Status Keputusan RT">
                        <div class="space-y-3 text-xs sm:text-sm text-ink-soft leading-relaxed">
                            <p>
                                Pengajuan surat ini sudah diproses dengan status
                                <strong class="text-ink">{{ $surat->status->label() }}</strong>.
                            </p>
                            @if ($surat->catatan_rt)
                                <div class="rounded-xl bg-primary-softer/70 ring-1 ring-primary/10 px-3.5 py-2.5 text-xs text-ink">
                                    <span class="font-semibold text-primary block mb-0.5">Catatan Ketua RT</span>
                                    {{ $surat->catatan_rt }}
                                </div>
                            @endif
                            @if ($surat->catatan_kades)
                                <div class="rounded-xl bg-secondary-light/60 ring-1 ring-primary/10 px-3.5 py-2.5 text-xs text-ink">
                                    <span class="font-semibold text-primary-dark block mb-0.5">Catatan Kepala Desa</span>
                                    {{ $surat->catatan_kades }}
                                </div>
                            @endif
                        </div>
                    </x-card>
                @endif
            </div>
        </div>
    </div>
@endsection
