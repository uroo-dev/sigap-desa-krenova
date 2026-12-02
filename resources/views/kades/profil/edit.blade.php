@extends('layouts.kades')

@section('title', 'Profil & TTD Kepala Desa — SIGAP')
@section('page-title', 'Profil &amp; Tanda Tangan Digital')
@section('page-subtitle', 'Kelola identitas akun Kepala Desa serta unggah spesimen tanda tangan resmi untuk penerbitan surat PDF')

@section('content')
    @php
        use Illuminate\Support\Facades\Storage;
        $hasTtd = filled($user->ttd_path) && Storage::disk('public')->exists($user->ttd_path);
    @endphp

    <div class="max-w-3xl space-y-5" data-gsap="fade-up">
        <form method="POST" action="{{ route('kades.profil.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <x-card title="Data Akun Kepala Desa" subtitle="Informasi identitas dan kontak resmi Kepala Desa">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Nama Lengkap &amp; Gelar" name="name" :value="$user->name" required />
                    <x-input label="Alamat Email" name="email" type="email" :value="$user->email" required />
                    <x-input label="No. HP / WhatsApp" name="no_hp" :value="$user->no_hp" placeholder="08xxxxxxxxxx" />
                </div>
            </x-card>

            <x-card title="Spesimen Tanda Tangan Digital (TTD)" subtitle="Buat langsung tanda tangan di layar untuk penerbitan dokumen surat PDF resmi beserta QR Verifikasi">
                @if (! $hasTtd)
                    <div class="mb-4 p-3.5 rounded-2xl bg-warning/10 ring-1 ring-warning/20 text-xs text-ink">
                        Belum ada tanda tangan tersimpan. Goreskan tanda tangan langsung pada kanvas di bawah ini agar dapat menerbitkan surat resmi.
                    </div>
                @endif

                <x-signature-pad
                    name="ttd_data"
                    label="Kanvas Tanda Tangan Kepala Desa"
                    :existingUrl="$hasTtd ? Storage::disk('public')->url($user->ttd_path) : null"
                    hapusName="hapus_ttd"
                />
                @error('ttd_data') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
                @error('ttd') <p class="mt-2 text-xs text-danger">{{ $message }}</p> @enderror
            </x-card>

            <x-card title="Ubah Kata Sandi (Opsional)" subtitle="Kosongkan apabila tidak ingin mengganti kata sandi saat ini">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input label="Kata Sandi Baru" name="password" type="password" placeholder="Minimal 8 karakter" />
                    <x-input label="Konfirmasi Kata Sandi Baru" name="password_confirmation" type="password" placeholder="Ulangi kata sandi baru" />
                </div>

                <div class="flex justify-end pt-5 mt-5 border-t border-primary/[0.06]">
                    <x-button type="submit" variant="primary" size="md" icon="save">
                        Simpan Profil &amp; TTD
                    </x-button>
                </div>
            </x-card>
        </form>
    </div>
@endsection
