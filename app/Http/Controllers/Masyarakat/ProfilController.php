<?php

namespace App\Http\Controllers\Masyarakat;

use App\Http\Controllers\Controller;
use App\Http\Requests\Masyarakat\UpdateProfilRequest;
use App\Models\Surat;
use App\Services\SignatureStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class ProfilController extends Controller
{
    /**
     * FR-PRO-01 — Halaman Data Diri warga (akun + NIK 16 digit + data keluarga).
     */
    public function index(): View
    {
        $user = Auth::user();
        $user->loadMissing('warga');

        return view('masyarakat.profil.index', [
            'user' => $user,
            'warga' => $user->warga,
        ]);
    }

    /**
     * FR-PRO-01 — Simpan perubahan Data Diri (akun & data warga/NIK).
     */
    public function update(UpdateProfilRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'] ?? null,
        ]);

        $wargaData = [
            'nik' => $validated['nik'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'tanggal_lahir' => $validated['tanggal_lahir'],
            'tempat_lahir' => $validated['tempat_lahir'] ?? null,
            'agama' => $validated['agama'] ?? null,
            'pekerjaan' => $validated['pekerjaan'] ?? null,
            'status_keluarga' => $validated['status_keluarga'],
        ];

        if ($user->warga) {
            $user->warga->update($wargaData);
        } else {
            $user->warga()->create($wargaData);
        }

        activity('profil_masyarakat')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Warga memperbarui data diri di profil.');

        return redirect()
            ->route('masyarakat.profil.index')
            ->with('success', 'Data Diri berhasil diperbarui.');
    }

    /**
     * Unggah dan simpan foto profil akun warga ke disk public.
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'avatar.required' => 'Pilih file gambar terlebih dahulu.',
            'avatar.image' => 'Foto profil harus berupa gambar.',
            'avatar.mimes' => 'Foto profil hanya mendukung format JPG atau PNG.',
            'avatar.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $user = Auth::user();
        $file = $request->file('avatar');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
        $filename = sprintf('avatars/user-%d-%s-%s.%s', $user->id, now()->format('YmdHis'), Str::lower(Str::random(5)), $ext);

        Storage::disk('public')->putFileAs('avatars', $file, basename($filename));

        if (filled($user->avatar) && str_starts_with((string) $user->avatar, 'avatars/') && Storage::disk('public')->exists((string) $user->avatar)) {
            Storage::disk('public')->delete((string) $user->avatar);
        }

        $user->update(['avatar' => $filename]);

        activity('profil_masyarakat')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Warga memperbarui foto profil.');

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Halaman spesimen tanda tangan digital warga.
     */
    public function ttd(): View
    {
        $user = Auth::user();
        $user->loadMissing(['warga.rt', 'wilayah']);

        $suratCount = Surat::query()->where('user_id', $user->id)->count();

        return view('masyarakat.profil.ttd', [
            'user' => $user,
            'suratCount' => $suratCount,
        ]);
    }

    /**
     * Simpan atau hapus spesimen tanda tangan digital warga.
     */
    public function updateTtd(Request $request, SignatureStorageService $signatureService): RedirectResponse
    {
        $validated = $request->validate([
            'ttd' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
            'hapus_ttd' => ['sometimes', 'boolean'],
        ], [
            'ttd.mimes' => 'Spesimen tanda tangan harus berformat PNG atau JPG.',
            'ttd.max' => 'Ukuran maksimal file tanda tangan adalah 1 MB.',
        ]);

        $user = Auth::user();

        if ($request->boolean('hapus_ttd')) {
            $signatureService->deleteIfExists($user->ttd_path);
            $user->update([
                'ttd_path' => null,
                'ttd_updated_at' => now(),
            ]);

            activity('profil_masyarakat')
                ->performedOn($user)
                ->causedBy($user)
                ->log('Warga menghapus spesimen tanda tangan.');

            return redirect()
                ->route('masyarakat.profil.ttd')
                ->with('success', 'Spesimen tanda tangan berhasil dihapus.');
        }

        if (! $request->hasFile('ttd')) {
            return back()->withErrors(['ttd' => 'Silakan pilih file tanda tangan PNG/JPG terlebih dahulu.']);
        }

        $storedPath = $signatureService->storeUploadedFile($request->file('ttd'), "ttd-warga-{$user->id}", $user->ttd_path);

        $user->update([
            'ttd_path' => $storedPath,
            'ttd_updated_at' => now(),
        ]);

        activity('profil_masyarakat')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Warga memperbarui spesimen tanda tangan digital.');

        return redirect()
            ->route('masyarakat.profil.ttd')
            ->with('success', 'Spesimen tanda tangan berhasil disimpan.');
    }

    /**
     * Halaman riwayat aktivitas akun warga dari Activity Log.
     */
    public function aktivitas(Request $request): View
    {
        $user = Auth::user();
        $user->loadMissing(['warga.rt', 'wilayah']);

        $logName = $request->query('kategori');

        $activities = Activity::query()
            ->where('causer_id', $user->id)
            ->where('causer_type', $user->getMorphClass())
            ->when(filled($logName), fn ($q) => $q->where('log_name', (string) $logName))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $totalActivities = Activity::query()
            ->where('causer_id', $user->id)
            ->where('causer_type', $user->getMorphClass())
            ->count();

        return view('masyarakat.profil.aktivitas', [
            'user' => $user,
            'activities' => $activities,
            'totalActivities' => $totalActivities,
            'selectedKategori' => $logName,
        ]);
    }

    /**
     * Nonaktifkan akun warga atas permintaan sendiri.
     */
    public function deactivate(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm_deactivate' => ['accepted'],
        ], [
            'confirm_deactivate.accepted' => 'Centang konfirmasi penonaktifan akun terlebih dahulu.',
        ]);

        $user = Auth::user();
        $user->update(['is_active' => false]);

        activity('profil_masyarakat')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Warga menonaktifkan akun sendiri.');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Akun Anda telah dinonaktifkan. Hubungi admin desa jika ingin mengaktifkannya kembali.');
    }
}
