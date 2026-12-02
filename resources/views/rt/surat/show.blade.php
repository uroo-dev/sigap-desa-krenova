@extends('layouts.dashboard-rt')

@php
    use App\Enums\SuratStatus;
    $pemohonWarga = $surat->user?->warga;
@endphp

@section('title', "Review Surat #{$surat->id} — Ketua RT")
@section('page-title', $surat->jenis?->nama ?? 'Review Pengantar Surat')
@section('page-subtitle', 'Verifikasi data pemohon dan beri persetujuan pengantar tingkat RT')

@section('content')
    <div class="space-y-5 pb-16 md:pb-0" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('rt.surat.index')" :navigate="true" variant="ghost" size="sm" icon="arrow-left" class="min-h-[44px]">
                Kembali ke Pengantar Surat
            </x-button>
            <x-badge :status="$surat->status" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-7 space-y-5">
                <x-card title="Ringkasan Pemohon &amp; Isian Surat" subtitle="Tanggal pengajuan: {{ ($surat->tanggal_pengajuan ?? $surat->created_at)?->format('d M Y H:i') }}">
                    <div class="space-y-4 text-sm">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 rounded-2xl bg-primary-softer/70">
                            <div>
                                <p class="text-[10.5px] uppercase font-bold text-primary/60">Nama Pemohon</p>
                                <p class="font-semibold text-ink mt-0.5">{{ $surat->user?->name ?? ($surat->data_isian['nama_pemohon'] ?? '-') }}</p>
                            </div>
                            <div>
                                <p class="text-[10.5px] uppercase font-bold text-primary/60">NIK (Tersamar)</p>
                                <p class="font-mono text-ink mt-0.5">{{ $pemohonWarga?->masked_nik ?? 'Belum terhubung ke data warga' }}</p>
                            </div>
                            <div>
                                <p class="text-[10.5px] uppercase font-bold text-primary/60">Wilayah RT</p>
                                <p class="font-medium text-ink mt-0.5">{{ $surat->rt?->nama ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[10.5px] uppercase font-bold text-primary/60">Nomor Surat</p>
                                <p class="font-mono text-ink mt-0.5">{{ $surat->nomor_surat ?? 'Diterbitkan setelah Kades setuju' }}</p>
                            </div>
                        </div>

                        @if ($pemohonWarga)
                            <div>
                                <x-button :href="route('rt.warga.show', $pemohonWarga)" :navigate="true" variant="secondary" size="sm" icon="user-check" class="min-h-[44px] w-full sm:w-auto">
                                    Lihat Data Lengkap Warga
                                </x-button>
                            </div>
                        @endif

                        @if (is_array($surat->data_isian) && count($surat->data_isian) > 0)
                            <div class="space-y-2">
                                <p class="text-[10.5px] uppercase font-bold tracking-[0.08em] text-primary/60">Data Isian Permohonan</p>
                                <div class="divide-y divide-primary/[0.06] rounded-2xl ring-1 ring-primary/[0.08] overflow-hidden">
                                    @foreach ($surat->data_isian as $key => $val)
                                        @php
                                            $displayVal = is_array($val) ? json_encode($val) : (string) $val;
                                            if (str_contains(strtolower((string) $key), 'nik') && strlen($displayVal) >= 12) {
                                                $displayVal = substr($displayVal, 0, 6).'******'.substr($displayVal, -4);
                                            }
                                        @endphp
                                        <div class="px-4 py-2.5 flex flex-col sm:flex-row sm:justify-between gap-1 bg-white/75 text-xs">
                                            <span class="font-semibold text-ink-soft uppercase">{{ str_replace('_', ' ', $key) }}</span>
                                            <span class="text-ink font-medium">{{ $displayVal }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (is_array($surat->jenis?->persyaratan) && count($surat->jenis->persyaratan) > 0)
                            <div class="space-y-1.5">
                                <p class="text-[10.5px] uppercase font-bold tracking-[0.08em] text-primary/60">Checklist Persyaratan</p>
                                <ul class="space-y-1.5 text-xs text-ink">
                                    @foreach ($surat->jenis->persyaratan as $syarat)
                                        <li class="flex items-center gap-2">
                                            <i data-lucide="check-square" class="w-4 h-4 text-primary shrink-0"></i>
                                            <span>{{ $syarat }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if ($surat->catatan_rt)
                            <div class="p-3.5 rounded-2xl bg-primary-light/60 text-xs">
                                <p class="font-bold text-primary uppercase">Catatan RT</p>
                                <p class="text-ink mt-1">{{ $surat->catatan_rt }}</p>
                            </div>
                        @endif
                    </div>
                </x-card>

                <x-card title="Log Aktivitas Surat" subtitle="Catatan verifikasi dan alur penerbitan">
                    <div class="space-y-2 text-xs">
                        @forelse ($logs as $log)
                            <div class="p-3 rounded-xl bg-primary-softer/60 flex justify-between gap-2">
                                <span class="font-medium text-ink">{{ $log->description }}</span>
                                <span class="font-mono text-ink-muted shrink-0">{{ $log->created_at?->format('d M Y H:i') }}</span>
                            </div>
                        @empty
                            <p class="text-ink-soft">Belum ada aktivitas tercatat.</p>
                        @endforelse
                    </div>
                </x-card>
            </div>

            <div class="lg:col-span-5 space-y-5" id="panel-aksi-surat">
                @if ($surat->status === SuratStatus::DIAJUKAN)
                    <x-card title="Keputusan Pengantar RT" subtitle="Setujui pengantar untuk diteruskan ke Kepala Desa atau tolak dengan alasan">
                        <form method="POST" action="{{ route('rt.surat.approve', $surat) }}" class="space-y-3.5 pb-5 border-b border-primary/[0.08]">
                            @csrf
                            <x-textarea label="Catatan Pengantar RT (Opsional)" name="catatan_rt" rows="2" class="text-base sm:text-sm" placeholder="Contoh: Pemohon benar warga tetap RT 01, surat pengantar disetujui..." />
                            <x-button type="submit" variant="primary" size="md" icon="check-circle" class="w-full min-h-[44px]">
                                Setujui Pengantar &amp; Kirim ke Kades
                            </x-button>
                        </form>

                        <form method="POST" action="{{ route('rt.surat.reject', $surat) }}" class="space-y-3 pt-4">
                            @csrf
                            <x-textarea label="Alasan Penolakan (min. 20 karakter)" name="catatan_rt" rows="3" class="text-base sm:text-sm" placeholder="Jelaskan kekurangan persyaratan atau data tidak sesuai..." required />
                            <x-button type="submit" variant="danger" size="md" icon="x-circle" class="w-full min-h-[44px]">
                                Tolak Pengajuan Surat
                            </x-button>
                        </form>
                    </x-card>
                @else
                    <x-card title="Status Pengantar RT" subtitle="Ringkasan tindak lanjut">
                        <p class="text-xs text-ink-soft leading-relaxed">
                            Surat ini berstatus <strong>{{ $surat->status->label() }}</strong> dan tidak menunggu verifikasi awal RT lagi.
                        </p>
                    </x-card>
                @endif
            </div>
        </div>
    </div>
@endsection
