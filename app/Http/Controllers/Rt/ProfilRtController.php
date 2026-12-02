<?php

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfilRtController extends Controller
{
    public function edit(): View
    {
        $user = Auth::user()->load('wilayah');

        return view('rt.profil.edit', [
            'user' => $user,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'ttd' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
            'hapus_ttd' => ['sometimes', 'boolean'],
        ], [
            'ttd.mimes' => 'Spesimen tanda tangan harus berformat PNG atau JPG.',
            'ttd.max' => 'Ukuran maksimal file tanda tangan adalah 1 MB.',
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'no_hp' => $validated['no_hp'] ?? null,
        ];

        if ($request->boolean('hapus_ttd')) {
            if ($user->ttd_path && Storage::disk('public')->exists($user->ttd_path)) {
                Storage::disk('public')->delete($user->ttd_path);
            }
            $payload['ttd_path'] = null;
            $payload['ttd_updated_at'] = now();
        } elseif ($request->hasFile('ttd')) {
            $file = $request->file('ttd');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
            $filename = sprintf('ttd-rt-%d-%s.%s', $user->id, Str::lower(Str::random(5)), $ext);
            $storedPath = Storage::disk('public')->putFileAs('ttd', $file, $filename);

            if ($user->ttd_path && $user->ttd_path !== $storedPath && Storage::disk('public')->exists($user->ttd_path)) {
                Storage::disk('public')->delete($user->ttd_path);
            }

            $payload['ttd_path'] = $storedPath;
            $payload['ttd_updated_at'] = now();
        }

        $user->update($payload);

        activity('rt_profil')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Ketua RT memperbarui profil / spesimen TTD.');

        return redirect()
            ->route('rt.profil.edit')
            ->with('success', 'Profil Ketua RT berhasil diperbarui.');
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

        activity('rt_profil')
            ->performedOn($user)
            ->causedBy($user)
            ->log('Ketua RT memperbarui kata sandi akun.');

        return redirect()
            ->route('rt.profil.edit')
            ->with('success', 'Kata sandi berhasil diperbarui.');
    }
}
