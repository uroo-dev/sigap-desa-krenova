@extends('layouts.kades')

@section('title', 'Peninjauan Ulang — Kepala Desa')
@section('page-title', 'Peninjauan Ulang Laporan')
@section('page-subtitle', 'Evaluasi permohonan peninjauan ulang warga terhadap laporan wilayah desa')

@section('content')
    @php
        use Illuminate\Support\Facades\Storage;
    @endphp

    <div class="space-y-4" data-gsap="fade-up">
        @if ($laporan->isEmpty())
            <x-card>
                <x-empty-state
                    icon="rotate-ccw"
                    title="Tidak ada permohonan peninjauan ulang"
                    description="Semua pengajuan peninjauan ulang dari warga telah diproses."
                />
            </x-card>
        @else
            <div class="space-y-4">
                @foreach ($laporan as $item)
                    <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-4 sm:p-5">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                            {{-- Kolom Kiri: Info & Alasan Peninjauan --}}
                            <div class="lg:col-span-7 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-primary">{{ $item->nomor_laporan }}</span>
                                        <x-badge :status="$item->status" />
                                    </div>
                                    <x-button :href="route('kades.laporan.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye">
                                        Detail
                                    </x-button>
                                </div>

                                <div>
                                    <h3 class="font-heading text-base sm:text-lg font-bold tracking-tightest text-ink">{{ $item->judul }}</h3>
                                    <p class="mt-1 text-xs text-ink-soft">
                                        {{ $item->rt?->nama ?? '-' }} &bull; {{ $item->kategori?->nama ?? '-' }} &bull; {{ $item->created_at?->format('d M Y') }}
                                    </p>
                                </div>

                                <p class="text-sm text-ink-soft leading-relaxed">{{ $item->deskripsi }}</p>

                                <div class="border-l-2 border-warning pl-3 py-0.5 text-xs space-y-0.5">
                                    <p class="font-semibold text-warning">Alasan Peninjauan Ulang Warga</p>
                                    <p class="text-ink leading-relaxed">{{ $item->alasan_peninjauan ?: 'Warga mengajukan verifikasi ulang atas kendala lapangan terbaru.' }}</p>
                                </div>

                                @if ($item->catatan_rt)
                                    <div class="border-l-2 border-primary/30 pl-3 py-0.5 text-xs space-y-0.5">
                                        <p class="font-semibold text-primary">Catatan RT Sebelumnya</p>
                                        <p class="text-ink-soft leading-relaxed">{{ $item->catatan_rt }}</p>
                                    </div>
                                @endif

                                @if ($item->bukti_peninjauan && Storage::disk('public')->exists($item->bukti_peninjauan))
                                    <div>
                                        <p class="text-[11px] font-semibold text-ink-soft mb-1">Foto Bukti Tambahan <span class="text-ink-muted font-normal">(klik untuk layar penuh)</span></p>
                                        <img
                                            src="{{ Storage::disk('public')->url($item->bukti_peninjauan) }}"
                                            data-lightbox
                                            data-title="Bukti Tambahan {{ $item->nomor_laporan }}"
                                            alt="Bukti Tambahan {{ $item->nomor_laporan }}"
                                            class="rounded-xl max-h-44 object-cover ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition"
                                        >
                                    </div>
                                @endif
                            </div>

                            {{-- Kolom Kanan: Tab Switcher Terima / Tolak --}}
                            <div
                                x-data="{ actionTab: 'terima', rejectNote: '' }"
                                class="lg:col-span-5 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08] p-4 space-y-4"
                            >
                                <div class="grid grid-cols-2 gap-1 p-1 rounded-full bg-white/90 ring-1 ring-primary/[0.08] text-xs font-semibold">
                                    <button
                                        type="button"
                                        @click="actionTab = 'terima'"
                                        :class="actionTab === 'terima' ? 'bg-primary text-white shadow-soft' : 'text-ink-soft hover:text-primary'"
                                        class="py-2 rounded-full transition cursor-pointer"
                                    >
                                        Terima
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

                                <form x-show="actionTab === 'terima'" method="POST" action="{{ route('kades.peninjauan.proses', $item) }}" class="space-y-3">
                                    @csrf
                                    <input type="hidden" name="keputusan" value="terima">
                                    <div>
                                        <label for="kades-terima-{{ $item->id }}" class="block text-xs font-semibold text-ink mb-1.5">Catatan Penerimaan (Opsional)</label>
                                        <textarea
                                            id="kades-terima-{{ $item->id }}"
                                            name="catatan_kades"
                                            rows="2"
                                            placeholder="Catatan pengantar peninjauan ulang..."
                                            class="w-full p-3.5 rounded-2xl bg-white text-sm text-ink placeholder-ink-muted ring-1 ring-primary/[0.12] focus:outline-none focus:ring-2 focus:ring-primary/30"
                                        ></textarea>
                                    </div>
                                    <x-button type="submit" variant="primary" size="md" icon="check-circle" class="w-full">
                                        Terima Peninjauan
                                    </x-button>
                                </form>

                                <form x-show="actionTab === 'tolak'" x-cloak method="POST" action="{{ route('kades.peninjauan.proses', $item) }}" class="space-y-3">
                                    @csrf
                                    <input type="hidden" name="keputusan" value="tolak">
                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-1.5">
                                            <label for="kades-tolak-{{ $item->id }}" class="block text-xs font-semibold text-ink">
                                                Alasan Tolak Peninjauan <span class="text-danger">*</span>
                                            </label>
                                            <span
                                                class="text-[11px] font-medium tabular-nums"
                                                :class="rejectNote.trim().length >= 10 ? 'text-success' : 'text-ink-muted'"
                                                x-text="rejectNote.trim().length + ' / min. 10 huruf'"
                                            ></span>
                                        </div>
                                        <textarea
                                            id="kades-tolak-{{ $item->id }}"
                                            name="catatan_kades"
                                            x-model="rejectNote"
                                            rows="3"
                                            required
                                            placeholder="Jelaskan alasan penolakan banding..."
                                            class="w-full p-3.5 rounded-2xl bg-white text-sm text-ink placeholder-ink-muted ring-1 ring-primary/[0.12] focus:outline-none focus:ring-2 focus:ring-primary/30"
                                        ></textarea>
                                    </div>
                                    <x-button type="submit" variant="danger" size="md" icon="x-circle" class="w-full">
                                        Tolak Peninjauan
                                    </x-button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($laporan->hasPages())
                <div class="pt-1">{{ $laporan->links() }}</div>
            @endif
        @endif
    </div>
@endsection
