@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Tanda Tangan — SIGAP')
@section('page-title', 'Profil Saya')
@section('page-subtitle', 'Kelola spesimen tanda tangan digital Anda')

@php
    use Illuminate\Support\Facades\Storage;

    $hasTtd = filled($user->ttd_path) && Storage::disk('public')->exists($user->ttd_path);
    $ttdUrl = $hasTtd ? Storage::disk('public')->url($user->ttd_path) : null;
@endphp

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        @include('masyarakat.profil._hero')
        @include('masyarakat.profil._subnav')

        <div class="fade-in space-y-4">
            {{-- Info banner --}}
            <div class="flex gap-3 rounded-2xl bg-info/10 p-4 ring-1 ring-info/20">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-info/15 text-info">
                    <i data-lucide="info" class="h-4 w-4"></i>
                </div>
                <div class="text-[12.5px]">
                    <p class="font-semibold text-ink">Tanda Tangan Digital Anda</p>
                    <p class="mt-0.5 text-ink-soft">
                        Simpan spesimen tanda tangan untuk mempermudah verifikasi dokumen pemohon. Gunakan <strong class="text-ink">PNG transparan</strong> atau JPG, maksimal 1 MB.
                    </p>
                </div>
            </div>

            {{-- Card: TTD Upload --}}
            <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
                <div class="flex items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                        <i data-lucide="pen-tool" class="h-4 w-4"></i>
                    </div>
                    <div>
                        <h3 class="font-heading text-[15px] font-bold text-ink">Spesimen Tanda Tangan</h3>
                        <p class="text-[11px] text-ink-soft">Digunakan pada dokumen pengajuan warga</p>
                    </div>
                    @if ($hasTtd)
                        <span class="ml-auto inline-flex items-center gap-1 rounded-full bg-success/10 px-2.5 py-1 text-[10.5px] font-bold text-success ring-1 ring-success/15">
                            <i data-lucide="check" class="h-3 w-3"></i>
                            Tersimpan
                        </span>
                    @endif
                </div>

                <div class="p-5" x-data="{ previewUrl: @js($ttdUrl) }">
                    <div class="grid gap-5 lg:grid-cols-[1fr_240px]">
                        {{-- Upload area --}}
                        <div>
                            <form
                                id="sigap-ttd-form"
                                method="POST"
                                action="{{ route('masyarakat.profil.ttd.update') }}"
                                enctype="multipart/form-data"
                            >
                                @csrf
                                @method('PUT')

                                <div
                                    class="checker-bg flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-primary/30 bg-white/60 p-6 transition hover:border-primary/60 hover:bg-white cursor-pointer"
                                    style="min-height: 220px"
                                    onclick="document.getElementById('sigap-ttd-upload')?.click()"
                                >
                                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-primary-light text-primary">
                                        <i data-lucide="upload-cloud" class="h-5 w-5"></i>
                                    </div>
                                    <p class="text-[13px] font-semibold text-ink">Klik untuk unggah tanda tangan</p>
                                    <p class="mt-0.5 text-[11px] text-ink-muted">atau pilih berkas PNG / JPG dari perangkat</p>
                                    <p class="mt-2 rounded-full bg-canvas px-3 py-1 text-[10px] font-semibold text-ink-soft">PNG / JPG &bull; maks. 1 MB</p>
                                </div>

                                <input
                                    id="sigap-ttd-upload"
                                    type="file"
                                    name="ttd"
                                    accept="image/png,image/jpeg"
                                    class="hidden"
                                    @change="if ($event.target.files.length) { previewUrl = URL.createObjectURL($event.target.files[0]); }"
                                />
                                @error('ttd')
                                    <p class="mt-2 text-xs text-danger font-medium">{{ $message }}</p>
                                @enderror

                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        onclick="document.getElementById('sigap-ttd-upload')?.click()"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-full bg-white px-3.5 text-[12px] font-semibold text-primary ring-1 ring-primary/15 transition hover:bg-primary-light/40 cursor-pointer"
                                    >
                                        <i data-lucide="upload" class="h-3.5 w-3.5"></i> Pilih File
                                    </button>
                                    <button
                                        type="submit"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-full bg-gradient-to-b from-primary-mid to-primary-dark px-4 text-[12px] font-semibold text-white shadow-button transition hover:brightness-110 cursor-pointer"
                                    >
                                        <i data-lucide="save" class="h-3.5 w-3.5"></i> Simpan Tanda Tangan
                                    </button>
                                </div>
                            </form>

                            @if ($hasTtd)
                                <form method="POST" action="{{ route('masyarakat.profil.ttd.update') }}" class="mt-2" onsubmit="return confirm('Hapus spesimen tanda tangan ini?')">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="hapus_ttd" value="1">
                                    <button
                                        type="submit"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-full bg-danger/10 px-3.5 text-[12px] font-semibold text-danger ring-1 ring-danger/20 transition hover:bg-danger/15 cursor-pointer"
                                    >
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5"></i> Hapus Spesimen
                                    </button>
                                </form>
                            @endif
                        </div>

                        {{-- Preview --}}
                        <div>
                            <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-ink-soft">Preview Aktif</p>
                            <div class="checker-bg flex items-center justify-center rounded-xl border border-primary/10 bg-white p-4" style="aspect-ratio: 1">
                                <template x-if="previewUrl">
                                    <img :src="previewUrl" alt="Spesimen tanda tangan" class="max-h-full max-w-full object-contain" />
                                </template>
                                <template x-if="!previewUrl">
                                    <div class="text-center text-ink-muted">
                                        <i data-lucide="pen-tool" class="mx-auto h-7 w-7 opacity-40"></i>
                                        <p class="mt-1.5 text-[11px]">Belum ada TTD</p>
                                    </div>
                                </template>
                            </div>
                            @if ($hasTtd)
                                <p class="mt-2 flex items-center gap-1 text-[10.5px] text-ink-muted">
                                    <i data-lucide="check-circle-2" class="h-3 w-3 text-success"></i>
                                    TTD aktif tersimpan
                                </p>
                                <p class="mt-0.5 text-[10px] text-ink-muted">
                                    Diperbarui: {{ $user->ttd_updated_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                </p>
                            @endif
                        </div>
                    </div>

                    {{-- Used in surat --}}
                    <div class="mt-5 rounded-xl bg-canvas/60 p-3.5 ring-1 ring-primary/[0.06]">
                        <div class="flex items-start gap-2.5">
                            <i data-lucide="file-check-2" class="mt-0.5 h-4 w-4 shrink-0 text-primary"></i>
                            <div class="text-[12px]">
                                <p class="font-semibold text-ink">Tercatat {{ $suratCount }} pengajuan surat</p>
                                <p class="mt-0.5 text-ink-soft">Riwayat surat yang telah Anda ajukan dapat dipantau dan diunduh di Layanan Surat.</p>
                                <a href="{{ route('masyarakat.pengajuan.index') }}" wire:navigate class="mt-1.5 inline-flex items-center gap-1 text-[11px] font-semibold text-primary hover:underline">
                                    Lihat daftar pengajuan <i data-lucide="arrow-right" class="h-3 w-3"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
