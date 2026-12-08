<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Warga;
use App\Support\SiakStandards;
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
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nik' => ['required', 'digits:16'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nik.required' => 'Nomor KTP (NIK) 16 digit wajib diisi.',
            'nik.digits' => 'Nomor KTP (NIK) harus tepat 16 digit angka.',
        ]);

        if ($structError = SiakStandards::validateNikStructure($data['nik'])) {
            throw ValidationException::withMessages(['nik' => $structError]);
        }

        $warga = Warga::query()
            ->where('nik_hash', hash('sha256', $data['nik']))
            ->first();

        if (! $warga || $warga->status_kependudukan !== 'aktif') {
            throw ValidationException::withMessages([
                'nik' => 'Nomor KTP (NIK) Anda tidak terdaftar sebagai warga aktif desa ini. Silakan menghubungi Admin Desa untuk pendataan terlebih dahulu.',
            ]);
        }

        if ($warga->user_id !== null) {
            throw ValidationException::withMessages([
                'nik' => 'Satu akun hanya dapat menggunakan satu Nomor KTP. NIK ini sudah terhubung dengan akun lain.',
            ]);
        }

        $user = DB::transaction(function () use ($data, $warga): User {
            $lockedWarga = Warga::query()->whereKey($warga->id)->lockForUpdate()->firstOrFail();

            if ($lockedWarga->user_id !== null) {
                throw ValidationException::withMessages([
                    'nik' => 'Satu akun hanya dapat menggunakan satu Nomor KTP. NIK ini sudah terhubung dengan akun lain.',
                ]);
            }

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'no_hp' => $data['no_hp'] ?? $lockedWarga->no_hp,
                'rt_id' => $lockedWarga->rt_id,
                'password' => Hash::make($data['password']),
                'is_active' => true,
            ]);

            $user->assignRole(RoleName::MASYARAKAT->value);
            $lockedWarga->update(['user_id' => $user->id]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRoute())
            ->with('success', 'Pendaftaran berhasil! Selamat datang di SIGAP.');
    }
}
