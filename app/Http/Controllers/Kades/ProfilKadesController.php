<?php

namespace App\Http\Controllers\Kades;

use App\Http\Controllers\Controller;
use App\Services\AccountProfileService;
use App\Services\SignatureStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfilKadesController extends Controller
{
    public function edit(Request $request, AccountProfileService $profileService): View
    {
        $user = Auth::user()->load('wilayah');

        return view('kades.profil.edit', [
            'user' => $user,
            'sessions' => $profileService->activeSessions($user, $request->session()->getId()),
            'activities' => $profileService->recentActivities($user),
        ]);
    }

    public function update(Request $request, SignatureStorageService $signatureService): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'ttd_data' => ['nullable', 'string', SignatureStorageService::base64PngRule()],
            'ttd' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
            'hapus_ttd' => ['sometimes', 'boolean'],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'ttd.mimes' => 'File tanda tangan harus berformat PNG atau JPG.',
            'ttd.max' => 'Ukuran maksimal file tanda tangan adalah 1 MB.',
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'] ?? null,
        ];

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = Hash::make($validated['password']);
        }

        if ($request->boolean('hapus_ttd')) {
            $signatureService->deleteIfExists($user->ttd_path);
            $payload['ttd_path'] = null;
            $payload['ttd_updated_at'] = now();
        } elseif (filled($validated['ttd_data'] ?? null)) {
            $payload['ttd_path'] = $signatureService->storeBase64Png($validated['ttd_data'], "kades-{$user->id}", $user->ttd_path);
            $payload['ttd_updated_at'] = now();
        } elseif ($request->hasFile('ttd')) {
            $payload['ttd_path'] = $signatureService->storeUploadedFile($request->file('ttd'), "ttd-kades-{$user->id}", $user->ttd_path);
            $payload['ttd_updated_at'] = now();
        }

        $user->update($payload);

        activity('kades_profil')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Kepala Desa memperbarui profil/spesimen TTD.');

        return redirect()
            ->route('kades.profil.edit')
            ->with('success', 'Profil & spesimen tanda tangan Kepala Desa berhasil diperbarui.');
    }

    public function updateAvatar(Request $request, AccountProfileService $profileService): RedirectResponse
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
        $profileService->storeAvatar($user, $request->file('avatar'));

        activity('kades_profil')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Kepala Desa memperbarui foto profil.');

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        activity('kades_profil')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Kepala Desa memperbarui kata sandi akun.');

        return redirect()
            ->route('kades.profil.edit')
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function destroySession(Request $request, AccountProfileService $profileService, ?string $sessionId = null): RedirectResponse
    {
        $message = $profileService->destroySession(Auth::user(), $request->session()->getId(), $sessionId);

        return back()->with('success', $message);
    }
}
