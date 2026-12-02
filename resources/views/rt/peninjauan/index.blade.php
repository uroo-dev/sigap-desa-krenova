@extends('layouts.dashboard-rt')

@section('title', 'Peninjauan Ulang Laporan — Ketua RT')
@section('page-title', 'Peninjauan Ulang Laporan')
@section('page-subtitle', 'Tinjau laporan warga yang mengajukan peninjauan ulang di wilayah RT Anda')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <x-card :flush="true">
            @if ($laporan->isEmpty())
                <x-empty-state icon="rotate-ccw" title="Tidak ada permohonan peninjauan ulang" description="Semua laporan pada antrean peninjauan ulang telah diproses." />
            @else
                <div class="divide-y divide-primary/[0.06]">
                    @foreach ($laporan as $item)
                        <div class="p-5 sm:p-6 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-primary">{{ $item->nomor_laporan }}</span>
                                        <x-badge :status="$item->status" />
                                    </div>
                                    <h3 class="font-heading font-bold text-base text-ink">{{ $item->judul }}</h3>
                                    <p class="text-xs text-ink-soft">Pelapor: {{ $item->user?->name ?? '-' }} · Kategori: {{ $item->kategori?->nama ?? '-' }}</p>
                                </div>
                                <x-button :href="route('rt.laporan.show', $item)" :navigate="true" variant="outline" size="sm" icon="eye" class="min-h-[44px] w-full sm:w-auto">Detail Lengkap</x-button>
                            </div>

                            @if ($item->alasan_peninjauan)
                                <div class="p-3.5 rounded-2xl bg-warning/10 ring-1 ring-warning/25 text-xs space-y-1">
                                    <p class="font-bold text-warning uppercase">Alasan Peninjauan Warga</p>
                                    <p class="text-ink">{{ $item->alasan_peninjauan }}</p>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('rt.peninjauan.proses', $item) }}" class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-end pt-1">
                                @csrf
                                <div class="lg:col-span-4">
                                    <label class="block text-xs font-semibold text-ink mb-1.5">Keputusan Peninjauan</label>
                                    <select name="keputusan" class="w-full min-h-[44px] px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-base sm:text-sm text-ink">
                                        <option value="terima">Terima &amp; Verifikasi Ulang RT</option>
                                        <option value="teruskan">Teruskan Langsung ke Kepala Desa</option>
                                    </select>
                                </div>

                                <div class="lg:col-span-5">
                                    <label class="block text-xs font-semibold text-ink mb-1.5">Catatan Peninjauan (min. 10 karakter) <span class="text-danger">*</span></label>
                                    <input type="text" name="catatan" required placeholder="Tuliskan catatan tindak lanjut..." class="w-full min-h-[44px] px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-base sm:text-sm text-ink">
                                </div>

                                <div class="lg:col-span-3">
                                    <x-button type="submit" variant="primary" size="md" icon="check" class="w-full min-h-[44px]">
                                        Proses Peninjauan
                                    </x-button>
                                </div>
                            </form>
                        </div>
                    @endforeach
                </div>

                @if ($laporan->hasPages())
                    <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $laporan->links() }}</div>
                @endif
            @endif
        </x-card>
    </div>
@endsection
