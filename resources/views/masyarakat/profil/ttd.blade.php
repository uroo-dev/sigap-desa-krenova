@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Tanda Tangan — SIGAP')
@section('page-title', 'Profil Saya')
@section('page-subtitle', 'Gambar dan simpan spesimen tanda tangan digital Anda')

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
                        Gambar tanda tangan Anda langsung pada kanvas di bawah menggunakan <strong class="text-ink">mouse, stylus, atau layar sentuh</strong>. Hasilnya akan disimpan sebagai PNG transparan.
                    </p>
                </div>
            </div>

            {{-- Card: Kanvas TTD --}}
            <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
                <div class="flex items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                        <i data-lucide="pen-tool" class="h-4 w-4"></i>
                    </div>
                    <div>
                        <h3 class="font-heading text-[15px] font-bold text-ink">Spesimen Tanda Tangan</h3>
                        <p class="text-[11px] text-ink-soft">Gambar langsung untuk dokumen pengajuan warga</p>
                    </div>
                    @if ($hasTtd)
                        <span class="ml-auto inline-flex items-center gap-1 rounded-full bg-success/10 px-2.5 py-1 text-[10.5px] font-bold text-success ring-1 ring-success/15">
                            <i data-lucide="check" class="h-3 w-3"></i>
                            Tersimpan
                        </span>
                    @endif
                </div>

                <div class="p-5">
                    <div class="grid gap-5 lg:grid-cols-[1fr_240px]">
                        {{-- Kanvas Menggambar --}}
                        <div class="space-y-3">
                            <form
                                id="sigap-ttd-form"
                                method="POST"
                                action="{{ route('masyarakat.profil.ttd.update') }}"
                                class="space-y-3"
                            >
                                @csrf
                                @method('PUT')

                                <x-signature-pad
                                    name="ttd_data"
                                    label="Kanvas Tanda Tangan"
                                    hint="Goreskan tanda tangan Anda langsung di area kanvas."
                                    heightClass="h-52 sm:h-56"
                                />
                                @error('ttd_data')
                                    <p class="text-xs text-danger font-medium">{{ $message }}</p>
                                @enderror

                                <div class="flex flex-wrap items-center gap-2 pt-1">
                                    <button
                                        type="submit"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-full bg-gradient-to-b from-primary-mid to-primary-dark px-4 text-[12px] font-semibold text-white shadow-button transition hover:brightness-110 cursor-pointer"
                                    >
                                        <i data-lucide="save" class="h-3.5 w-3.5"></i> Simpan Tanda Tangan
                                    </button>
                                </div>
                            </form>

                            @if ($hasTtd)
                                <form method="POST" action="{{ route('masyarakat.profil.ttd.update') }}" onsubmit="return confirm('Hapus spesimen tanda tangan ini?')">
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

                        {{-- Preview Aktif --}}
                        <div>
                            <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-ink-soft">Preview Aktif</p>
                            <div class="checker-bg flex items-center justify-center rounded-xl border border-primary/10 bg-white p-4" style="aspect-ratio: 1">
                                @if ($ttdUrl)
                                    <img src="{{ $ttdUrl }}" alt="Spesimen tanda tangan {{ $user->name }}" class="max-h-full max-w-full object-contain" />
                                @else
                                    <div class="text-center text-ink-muted">
                                        <i data-lucide="pen-tool" class="mx-auto h-7 w-7 opacity-40"></i>
                                        <p class="mt-1.5 text-[11px]">Belum ada TTD tersimpan</p>
                                    </div>
                                @endif
                            </div>
                            @if ($hasTtd)
                                <p class="mt-2 flex items-center gap-1 text-[10.5px] text-ink-muted">
                                    <i data-lucide="check-circle-2" class="h-3 w-3 text-success"></i>
                                    TTD aktif tersimpan
                                </p>
                                <p class="mt-0.5 text-[10px] text-ink-muted tabular-nums">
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
