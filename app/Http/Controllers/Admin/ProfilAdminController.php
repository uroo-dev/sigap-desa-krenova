<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AccountProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfilAdminController extends Controller
{
    public function edit(Request $request, AccountProfileService $profileService): View
    {
        $user = Auth::user()->load('wilayah');

        return view('admin.profil.edit', [
            'user' => $user,
            'sessions' => $profileService->activeSessions($user, $request->session()->getId()),
            'activities' => $profileService->recentActivities($user),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'] ?? null,
        ]);

        activity('admin_profil')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Admin memperbarui profil akun.');

        return redirect()
            ->route('admin.profil.edit')
            ->with('success', 'Profil Admin berhasil diperbarui.');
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

        activity('admin_profil')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Admin memperbarui foto profil.');

        return back()->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        activity('admin_profil')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Admin memperbarui kata sandi akun.');

        return redirect()
            ->route('admin.profil.edit')
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function destroySession(Request $request, AccountProfileService $profileService, ?string $sessionId = null): RedirectResponse
    {
        $message = $profileService->destroySession(Auth::user(), $request->session()->getId(), $sessionId);

        return back()->with('success', $message);
    }
}
