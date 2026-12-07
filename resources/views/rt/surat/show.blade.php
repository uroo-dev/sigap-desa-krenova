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
    $maskedNik = $warga?->masked_nik ?? (! empty($pemohonArr['nik'])
        ? substr((string) $pemohonArr['nik'], 0, 4) . '••••••••' . substr((string) $pemohonArr['nik'], -4)
        : '-');
    $pemohonAlamat = $pemohonArr['alamat'] ?? $warga?->alamat ?? null;

    $defaultDecisionTab = ($errors->has('catatan_rt') && old('_action_mode') === 'tolak')
        ? 'tolak'
        : 'setujui';
@endphp

@section('title', 'Review Pengantar Surat #' . $surat->id . ' — SIGAP')
@section('page-title', 'Review Pengantar Surat Warga')
@section('page-subtitle', ($surat->jenis?->nama ?? 'Pengajuan Surat') . ' · ' . $pemohonNama)

@section('content')
    <div
        x-data="{
            mobileTab: '{{ ($errors->any() && $isPendingRt) ? 'aksi' : 'detail' }}',
            isDesktop: window.innerWidth >= 1024
        }"
        @resize.window="isDesktop = window.innerWidth >= 1024"
        class="space-y-4"
        data-gsap="fade-up"
    >
        {{-- Top Bar: Kembali + Preview PDF + Status --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <x-button :href="route('rt.surat.index')" :navigate="true" variant="outline" size="sm" icon="arrow-left">
                Kembali
            </x-button>

            <div class="flex items-center gap-2">
                <x-button :href="route('rt.surat.preview', $surat)" target="_blank" variant="ghost" size="sm" icon="file-text" class="hidden sm:inline-flex">
                    Preview PDF
                </x-button>
                <x-badge :status="$surat->status" />
            </div>
        </div>

        {{-- Segmented Tab Switcher Mobile/Tablet (< lg) --}}
        <div class="grid lg:hidden {{ $isPendingRt ? 'grid-cols-4' : 'grid-cols-3' }} gap-1 p-1 rounded-full bg-white/85 ring-1 ring-primary/[0.08] shadow-soft text-xs font-semibold">
            <button
                type="button"
                @click="mobileTab = 'detail'"
                :class="mobileTab === 'detail' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Detail
            </button>
            <button
                type="button"
                @click="mobileTab = 'pdf'"
                :class="mobileTab === 'pdf' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                PDF
            </button>
            @if ($isPendingRt)
                <button
                    type="button"
                    @click="mobileTab = 'aksi'"
                    :class="mobileTab === 'aksi' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                    class="py-2 rounded-full transition cursor-pointer"
                >
                    Tindakan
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
            {{-- Kolom Kiri (Desktop): Detail Pengajuan & Riwayat --}}
            <div class="lg:col-span-7 space-y-4">
                {{-- Ringkasan Pengajuan --}}
                <div x-show="isDesktop || mobileTab === 'detail'" class="space-y-4">
                    <x-card>
                        <div class="space-y-4">
                            <div>
                                <h3 class="font-heading text-lg sm:text-xl font-extrabold text-ink leading-snug">
                                    {{ $surat->jenis?->nama ?? 'Pengajuan Surat Warga' }}
                                </h3>
                                <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-soft tabular-nums">
                                    <span>{{ $surat->rt?->nama ?? 'RT' }}</span>
                                    <span aria-hidden="true" class="text-primary/25">&bull;</span>
                                    <span>{{ ($surat->tanggal_pengajuan ?? $surat->created_at)?->format('d M Y, H:i') }}</span>
                                    <span aria-hidden="true" class="text-primary/25">&bull;</span>
                                    <span class="font-mono font-medium text-primary">{{ $surat->nomor_surat ?? ('#' . $surat->id) }}</span>
                                </div>
                            </div>

                            {{-- Identitas Pemohon --}}
                            <div class="pt-3 border-t border-primary/[0.06] space-y-2">
                                <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-primary/60">Identitas Pemohon</p>
                                <dl class="divide-y divide-primary/[0.06] text-xs sm:text-sm">
                                    <div class="py-2 flex items-center justify-between gap-4">
                                        <dt class="text-ink-soft">Nama Lengkap</dt>
                                        <dd class="font-semibold text-ink text-right">{{ $pemohonNama }}</dd>
                                    </div>
                                    <div class="py-2 flex items-center justify-between gap-4">
                                        <dt class="text-ink-soft">NIK (Tersamar)</dt>
                                        <dd class="font-mono text-ink text-right">{{ $maskedNik }}</dd>
                                    </div>
                                    @if ($pemohonAlamat)
                                        <div class="py-2 flex items-start justify-between gap-4">
                                            <dt class="text-ink-soft shrink-0">Alamat</dt>
                                            <dd class="text-ink text-right">{{ $pemohonAlamat }}</dd>
                                        </div>
                                    @endif
                                </dl>
                            </div>

                            {{-- Data Isian Permohonan --}}
                            @if ($extraIsian->isNotEmpty())
                                <div class="pt-3 border-t border-primary/[0.06] space-y-2">
                                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-primary/60">Data Isian Permohonan</p>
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

                            {{-- Daftar Berkas Persyaratan Terunggah --}}
                            @if (count($berkasList) > 0)
                                <div class="pt-3 border-t border-primary/[0.06] space-y-2">
                                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-primary/60">Berkas Persyaratan Terunggah</p>
                                    <ul class="space-y-1.5 text-xs">
                                        @foreach ($berkasList as $bKey => $bItem)
                                            @php
                                                $docTitle = is_array($bItem)
                                                    ? ($bItem['persyaratan'] ?? ($bItem['original_name'] ?? 'Dokumen Persyaratan'))
                                                    : ucwords(str_replace('_', ' ', (string) $bKey));
                                                $docName = is_array($bItem)
                                                    ? ($bItem['original_name'] ?? null)
                                                    : (is_string($bItem) ? basename($bItem) : null);
                                            @endphp
                                            <li class="flex items-center justify-between gap-2 rounded-xl bg-primary-softer/60 ring-1 ring-primary/[0.08] px-3 py-2">
                                                <span class="inline-flex items-center gap-2 font-medium text-ink min-w-0">
                                                    <i data-lucide="paperclip" class="w-3.5 h-3.5 text-primary shrink-0"></i>
                                                    <span class="truncate">{{ $docTitle }}</span>
                                                </span>
                                                @if ($docName)
                                                    <span class="text-[11px] text-ink-soft truncate max-w-[40%]">{{ $docName }}</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            {{-- Checklist Persyaratan --}}
                            @if (count($surat->jenis?->persyaratan ?? []) > 0)
                                <div class="pt-3 border-t border-primary/[0.06] space-y-2">
                                    <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-primary/60">Checklist Persyaratan</p>
                                    <ul class="space-y-1.5 text-xs text-ink">
                                        @foreach ($surat->jenis->persyaratan as $syarat)
                                            <li class="flex items-start gap-2">
                                                <i data-lucide="check-square" class="w-3.5 h-3.5 text-primary shrink-0 mt-0.5"></i>
                                                <span>{{ $syarat }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            {{-- Status & Catatan RT untuk mobile ketika sudah diproses --}}
                            @if (! $isPendingRt)
                                <div class="lg:hidden pt-3 border-t border-primary/[0.06] space-y-2">
                                    <div class="rounded-xl bg-primary-softer/70 ring-1 ring-primary/10 p-3 text-xs text-ink-soft space-y-1">
                                        <p class="font-semibold text-ink">Status: {{ $surat->status->label() }}</p>
                                        @if ($surat->catatan_rt)
                                            <p><strong class="text-ink">Catatan RT:</strong> {{ $surat->catatan_rt }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </x-card>
                </div>

                {{-- Pratinjau Dokumen PDF --}}
                <div x-show="isDesktop || mobileTab === 'pdf'" x-cloak>
                    <x-card title="Pratinjau Dokumen PDF">
                        <x-slot:actions>
                            <x-button :href="route('rt.surat.preview', $surat)" target="_blank" variant="outline" size="sm" icon="external-link">
                                Tab Baru
                            </x-button>
                        </x-slot:actions>

                        <div class="rounded-xl overflow-hidden ring-1 ring-primary/[0.12] bg-primary-softer">
                            <iframe
                                :src="(isDesktop || mobileTab === 'pdf') ? '{{ route('rt.surat.preview', $surat) }}' : null"
                                title="Pratinjau PDF Surat #{{ $surat->id }}"
                                class="w-full h-[520px] sm:h-[640px] bg-white"
                            ></iframe>
                        </div>
                    </x-card>
                </div>

                {{-- Timeline Aktivitas --}}
                <div x-show="isDesktop || mobileTab === 'riwayat'" x-cloak>
                    <x-card title="Riwayat Aktivitas">
                        @if ($logs->isEmpty())
                            <p class="text-xs text-ink-soft">Belum ada catatan aktivitas untuk pengajuan ini.</p>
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

            {{-- Kolom Kanan (Desktop) / Tab "Tindakan RT" (Mobile): Keputusan Pengantar RT --}}
            <div x-show="isDesktop || mobileTab === 'aksi'" x-cloak class="lg:col-span-5 space-y-4">
                @if ($isPendingRt)
                    <x-card title="Keputusan Pengantar RT">
                        <div x-data="{ actionTab: '{{ $defaultDecisionTab }}' }" class="space-y-4">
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

                                <x-textarea
                                    label="Catatan Pengantar RT (Opsional)"
                                    name="catatan_rt"
                                    rows="3"
                                    placeholder="Contoh: Pemohon benar warga tetap RT 01, surat pengantar disetujui..."
                                />

                                <x-button type="submit" variant="primary" size="md" icon="check-circle" class="w-full">
                                    Setujui &amp; Kirim ke Kades
                                </x-button>
                            </form>

                            {{-- Form Tolak Pengajuan --}}
                            <form x-show="actionTab === 'tolak'" x-cloak method="POST" action="{{ route('rt.surat.reject', $surat) }}" class="space-y-3.5">
                                @csrf
                                <input type="hidden" name="_action_mode" value="tolak">

                                <div>
                                    <label for="catatan_rt_tolak" class="block text-xs font-semibold text-ink mb-1.5">
                                        Alasan Penolakan (min. 20 karakter) <span class="text-danger">*</span>
                                    </label>
                                    <textarea
                                        id="catatan_rt_tolak"
                                        name="catatan_rt"
                                        rows="3"
                                        required
                                        placeholder="Jelaskan kekurangan persyaratan atau data yang tidak sesuai..."
                                        class="w-full p-4 rounded-2xl bg-white/90 text-sm text-ink placeholder-ink-muted ring-1 focus:outline-none focus:ring-2 focus:ring-primary/30 transition-all {{ $errors->has('catatan_rt') ? 'ring-danger/50' : 'ring-primary/[0.12]' }}"
                                    >{{ old('_action_mode') === 'tolak' ? old('catatan_rt') : '' }}</textarea>
                                    @if ($errors->has('catatan_rt') && old('_action_mode') === 'tolak')
                                        <p class="mt-1.5 text-xs text-danger font-medium">{{ $errors->first('catatan_rt') }}</p>
                                    @endif
                                </div>

                                <x-button type="submit" variant="danger" size="md" icon="x-circle" class="w-full">
                                    Tolak Pengajuan Surat
                                </x-button>
                            </form>
                        </div>
                    </x-card>
                @else
                    <x-card title="Status Keputusan RT">
                        <div class="space-y-3 text-xs sm:text-sm text-ink-soft leading-relaxed">
                            <p>
                                Pengajuan surat ini saat ini berstatus
                                <strong class="text-ink">{{ $surat->status->label() }}</strong>.
                            </p>
                            @if ($surat->catatan_rt)
                                <div class="rounded-xl bg-primary-softer/70 ring-1 ring-primary/10 px-3.5 py-2.5 text-xs text-ink">
                                    <span class="font-semibold text-primary block mb-0.5">Catatan Ketua RT</span>
                                    {{ $surat->catatan_rt }}
                                </div>
                            @endif
                        </div>
                    </x-card>
                @endif
            </div>
        </div>
    </div>
@endsection
