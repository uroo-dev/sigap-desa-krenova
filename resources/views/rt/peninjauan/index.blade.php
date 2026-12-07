@extends('layouts.dashboard-rt')

@section('title', 'Peninjauan Ulang Laporan — SIGAP')
@section('page-title', 'Peninjauan Ulang Laporan')
@section('page-subtitle', 'Permohonan warga agar laporan yang ditolak atau selesai diperiksa kembali')

@section('content')
    @php
        use Illuminate\Support\Facades\Storage;
    @endphp

    <div class="space-y-4" data-gsap="fade-up">
        @if ($laporan->isEmpty())
            <x-card>
                <x-empty-state
                    icon="rotate-ccw"
                    title="Belum ada permohonan peninjauan ulang"
                    description="Semua permintaan peninjauan ulang dari warga sudah selesai diproses."
                />
            </x-card>
        @else
            <div class="space-y-3.5">
                @foreach ($laporan as $item)
                    <div
                        x-data="{
                            keputusan: 'terima',
                            catatan: ''
                        }"
                        class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-4 sm:p-5 space-y-4"
                    >
                        {{-- Header Kartu: Nomor, Status, Judul, & Detail --}}
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-primary">{{ $item->nomor_laporan }}</span>
                                    <x-badge :status="$item->status" />
                                </div>
                                <h3 class="font-heading text-base sm:text-lg font-bold text-ink leading-snug">
                                    {{ $item->judul }}
                                </h3>
                                <p class="text-xs text-ink-soft">
                                    Pelapor: <strong class="text-ink">{{ $item->user?->name ?? '-' }}</strong>
                                    <span aria-hidden="true" class="mx-1 text-primary/25">&bull;</span>
                                    <span>{{ $item->kategori?->nama ?? '-' }}</span>
                                </p>
                            </div>

                            <x-button :href="route('rt.laporan.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye" class="shrink-0">
                                Lihat Detail
                            </x-button>
                        </div>

                        {{-- Alasan & Bukti Tambahan dari Warga --}}
                        <div class="grid grid-cols-1 {{ ($item->bukti_peninjauan && Storage::disk('public')->exists($item->bukti_peninjauan)) ? 'sm:grid-cols-12' : '' }} gap-3 items-start">
                            <div class="{{ ($item->bukti_peninjauan && Storage::disk('public')->exists($item->bukti_peninjauan)) ? 'sm:col-span-8' : '' }} space-y-2.5">
                                @if ($item->alasan_peninjauan)
                                    <div class="border-l-2 border-warning pl-3 py-0.5 text-xs space-y-0.5">
                                        <p class="font-semibold text-warning">Alasan Warga Mengajukan Ulang</p>
                                        <p class="text-ink leading-relaxed">{{ $item->alasan_peninjauan }}</p>
                                    </div>
                                @endif

                                @if ($item->catatan_rt)
                                    <div class="border-l-2 border-primary/30 pl-3 py-0.5 text-xs space-y-0.5">
                                        <p class="font-semibold text-primary">Catatan RT Sebelumnya</p>
                                        <p class="text-ink-soft leading-relaxed">{{ $item->catatan_rt }}</p>
                                    </div>
                                @endif
                            </div>

                            @if ($item->bukti_peninjauan && Storage::disk('public')->exists($item->bukti_peninjauan))
                                <div class="sm:col-span-4">
                                    <p class="text-[11px] font-semibold text-ink-soft mb-1">Foto Bukti Baru <span class="text-ink-muted font-normal">(klik perbesar)</span></p>
                                    <img
                                        src="{{ Storage::disk('public')->url($item->bukti_peninjauan) }}"
                                        data-lightbox
                                        data-title="Bukti Peninjauan Ulang — {{ $item->nomor_laporan }}"
                                        alt="Bukti tambahan {{ $item->nomor_laporan }}"
                                        class="w-full h-28 rounded-xl object-cover ring-1 ring-primary/10 cursor-zoom-in hover:opacity-95 transition"
                                    >
                                </div>
                            @endif
                        </div>

                        {{-- Form Keputusan Ketua RT --}}
                        <form method="POST" action="{{ route('rt.peninjauan.proses', $item) }}" class="pt-3 border-t border-primary/[0.06] space-y-3">
                            @csrf
                            <input type="hidden" name="keputusan" x-model="keputusan">

                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">
                                <div class="lg:col-span-5 space-y-1.5">
                                    <span class="block text-xs font-semibold text-ink">Langkah Tindak Lanjut</span>
                                    <div class="grid grid-cols-2 gap-1 p-1 rounded-full bg-primary-softer/80 ring-1 ring-primary/[0.08] text-xs font-semibold">
                                        <button
                                            type="button"
                                            @click="keputusan = 'terima'"
                                            :class="keputusan === 'terima' ? 'bg-primary text-white shadow-soft' : 'text-ink-soft hover:text-primary'"
                                            class="py-2 px-2 rounded-full transition cursor-pointer"
                                        >
                                            Cek Ulang RT
                                        </button>
                                        <button
                                            type="button"
                                            @click="keputusan = 'teruskan'"
                                            :class="keputusan === 'teruskan' ? 'bg-secondary text-ink shadow-soft' : 'text-ink-soft hover:text-primary'"
                                            class="py-2 px-2 rounded-full transition cursor-pointer"
                                        >
                                            Teruskan ke Kades
                                        </button>
                                    </div>
                                    <p class="text-[11px] text-ink-soft leading-relaxed" x-text="keputusan === 'terima' ? 'Laporan dibuka kembali untuk dicek di lapangan oleh RT.' : 'Laporan langsung dikirim ke Kepala Desa untuk ditinjau.'"></p>
                                </div>

                                <div class="lg:col-span-5">
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <label for="catatan-peninjauan-{{ $item->id }}" class="block text-xs font-semibold text-ink">
                                            Catatan Peninjauan <span class="text-danger">*</span>
                                        </label>
                                        <span
                                            class="text-[11px] font-medium tabular-nums"
                                            :class="catatan.trim().length >= 10 ? 'text-success' : 'text-ink-muted'"
                                            x-text="catatan.trim().length + ' / min. 10 huruf'"
                                        ></span>
                                    </div>
                                    <input
                                        id="catatan-peninjauan-{{ $item->id }}"
                                        type="text"
                                        name="catatan"
                                        x-model="catatan"
                                        required
                                        placeholder="Contoh: Akan dicek ulang di lokasi besok pagi..."
                                        class="w-full h-11 px-4 rounded-xl bg-white ring-1 ring-primary/[0.15] text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                                    >
                                </div>

                                <div class="lg:col-span-2 lg:pt-6">
                                    <x-button type="submit" variant="primary" size="md" icon="check" class="w-full">
                                        Proses
                                    </x-button>
                                </div>
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>

            @if ($laporan->hasPages())
                <div class="pt-1">{{ $laporan->links() }}</div>
            @endif
        @endif
    </div>
@endsection
