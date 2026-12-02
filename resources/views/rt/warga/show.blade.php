@extends('layouts.dashboard-rt')

@section('title', "Detail Warga {$warga->nama_lengkap} — Ketua RT")
@section('page-title', $warga->nama_lengkap)
@section('page-subtitle', 'Data lengkap kependudukan & usulan pencatatan mutasi (kelahiran/kematian/pindah)')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex items-center justify-between gap-3">
            <x-button :href="route('rt.warga.index')" :navigate="true" variant="ghost" size="sm" icon="arrow-left" class="min-h-[44px]">
                Kembali ke Data Warga
            </x-button>
            <x-badge :tone="$warga->status_kependudukan === 'aktif' ? 'success' : 'warning'">
                Status: {{ ucfirst($warga->status_kependudukan) }}
            </x-badge>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-7 space-y-5">
                <x-card title="Identitas Kependudukan" subtitle="Akses NIK lengkap tercatat di ActivityLog demi perlindungan privasi">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-[10.5px] uppercase font-bold text-primary/60">NIK Lengkap</p>
                            <p class="font-mono font-bold text-ink mt-0.5">{{ $warga->nik }}</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] uppercase font-bold text-primary/60">Nomor KK</p>
                            <p class="font-mono text-ink mt-0.5">{{ $warga->keluarga?->no_kk ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] uppercase font-bold text-primary/60">Tempat / Tanggal Lahir</p>
                            <p class="text-ink mt-0.5">{{ $warga->tempat_lahir ?? '-' }}, {{ $warga->tanggal_lahir?->format('d M Y') }}</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] uppercase font-bold text-primary/60">Jenis Kelamin</p>
                            <p class="text-ink mt-0.5">{{ $warga->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] uppercase font-bold text-primary/60">Agama &amp; Pekerjaan</p>
                            <p class="text-ink mt-0.5">{{ $warga->agama ?? '-' }} · {{ $warga->pekerjaan ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-[10.5px] uppercase font-bold text-primary/60">Alamat Domisili</p>
                            <p class="text-ink mt-0.5">{{ $warga->alamat ?? ($warga->rt?->nama ?? '-') }}</p>
                        </div>
                    </div>
                </x-card>

                <x-card title="Riwayat Mutasi Kependudukan" subtitle="Catatan perubahan status penduduk yang dilaporkan RT/Admin">
                    <div class="space-y-2.5 text-xs">
                        @forelse ($warga->mutasi as $mutasi)
                            <div class="p-3.5 rounded-2xl bg-primary-softer/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <span class="font-bold uppercase text-primary">{{ str_replace('_', ' ', $mutasi->tipe) }}</span>
                                    <p class="text-ink mt-0.5">{{ $mutasi->keterangan ?? 'Tidak ada keterangan tambahan.' }}</p>
                                </div>
                                <div class="text-right text-ink-soft font-mono">
                                    <div>{{ $mutasi->tanggal?->format('d M Y') }}</div>
                                    <div class="text-[10.5px]">Oleh: {{ $mutasi->user?->name ?? 'Sistem' }}</div>
                                </div>
                            </div>
                        @empty
                            <p class="text-ink-soft">Belum ada riwayat mutasi untuk warga ini.</p>
                        @endforelse
                    </div>
                </x-card>
            </div>

            <div class="lg:col-span-5">
                <x-card title="Catat Mutasi Warga" subtitle="Laporkan peristiwa lahir, wafat, pindah masuk, atau pindah keluar">
                    <form method="POST" action="{{ route('rt.warga.mutasi', $warga) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="mutasi-tipe" class="block text-xs font-semibold text-ink mb-1.5">Jenis Mutasi <span class="text-danger">*</span></label>
                            <select id="mutasi-tipe" name="tipe" required class="w-full min-h-[44px] px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-base sm:text-sm text-ink">
                                <option value="lahir">Kelahiran / Penambahan Anggota</option>
                                <option value="wafat">Wafat / Meninggal Dunia</option>
                                <option value="pindah_masuk">Pindah Masuk</option>
                                <option value="pindah_keluar">Pindah Keluar</option>
                            </select>
                        </div>

                        <x-input label="Tanggal Peristiwa" name="tanggal" type="date" :value="old('tanggal', now()->toDateString())" class="text-base sm:text-sm" required />
                        <x-textarea label="Keterangan Tambahan (Opsional)" name="keterangan" rows="3" class="text-base sm:text-sm" placeholder="Contoh: Pindah domisili ke luar kecamatan per surat pengantar..." />

                        <x-button type="submit" variant="primary" size="md" icon="save" class="w-full min-h-[44px]">
                            Simpan Catatan Mutasi
                        </x-button>
                    </form>
                </x-card>
            </div>
        </div>
    </div>
@endsection
