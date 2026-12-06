<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Warga;
use App\Services\KtpVerificationService;
use App\Support\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register', [
            'pendingGoogle' => session('pending_google_registration'),
        ]);
    }

    public function store(Request $request, KtpVerificationService $ktpService): RedirectResponse
    {
        $pendingGoogle = session('pending_google_registration');

        if ($request->filled('no_hp')) {
            $raw = (string) $request->input('no_hp');
            $normalized = PhoneNumber::normalize($raw);
            $request->merge(['no_hp' => $normalized !== '' ? $normalized : $raw]);
        }

        $rules = [
            'foto_ktp' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'nik' => ['required', 'digits:16'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => $pendingGoogle ? ['nullable'] : ['required', 'string', 'min:8', 'confirmed'],
        ];

        $data = $request->validate($rules, [
            'foto_ktp.required' => 'Foto KTP wajib diunggah untuk memverifikasi status warga desa.',
            'nik.required' => 'NIK 16 digit wajib diisi.',
            'nik.digits' => 'NIK harus tepat 16 digit angka.',
        ]);

        if ($pendingGoogle && isset($pendingGoogle['email'])) {
            $data['email'] = $pendingGoogle['email'];
        }

        $warga = $ktpService->verifyAndDetect($request->file('foto_ktp'), $data['nik']);

        $user = DB::transaction(function () use ($request, $data, $warga, $pendingGoogle): User {
            $lockedWarga = Warga::query()->whereKey($warga->id)->lockForUpdate()->firstOrFail();

            if ($lockedWarga->user_id !== null) {
                throw ValidationException::withMessages([
                    'nik' => 'Satu akun hanya dapat menggunakan satu KTP. KTP ini sudah terdaftar pada akun lain.',
                ]);
            }

            $ktpPath = $request->file('foto_ktp')->store('ktp/register', 'local');

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'google_id' => $pendingGoogle['google_id'] ?? null,
                'avatar' => $pendingGoogle['avatar'] ?? null,
                'email_verified_at' => $pendingGoogle ? now() : null,
                'no_hp' => $data['no_hp'] ?? $lockedWarga->no_hp,
                'rt_id' => $lockedWarga->rt_id,
                'password' => $pendingGoogle ? null : Hash::make($data['password']),
                'is_active' => true,
            ]);

            $user->assignRole(RoleName::MASYARAKAT->value);

            $lockedWarga->update([
                'user_id' => $user->id,
                'foto_ktp' => $ktpPath,
            ]);

            return $user;
        });

        session()->forget('pending_google_registration');

        Auth::login($user, remember: (bool) $pendingGoogle);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', 'Verifikasi KTP warga desa berhasil! Akun Anda aktif.');
    }
}
