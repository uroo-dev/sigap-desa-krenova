<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\SignatureStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);
        $users = User::with(['roles', 'wilayah'])->latest()->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create', [
            'roles' => Role::all(),
            'wilayahRt' => Wilayah::rt()->orderBy('nama')->get(),
        ]);
    }

    public function store(UserRequest $request, SignatureStorageService $signatureService): RedirectResponse
    {
        $this->authorize('create', User::class);
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'no_hp' => $data['no_hp'] ?? null,
            'rt_id' => $data['rt_id'] ?? null,
            'is_active' => true,
        ]);

        $user->assignRole($data['role']);

        $allowsTtd = in_array($data['role'], ['kepala_desa', 'ketua_rt', 'admin', 'masyarakat'], true);
        if ($allowsTtd && filled($data['ttd_data'] ?? null)) {
            $user->update([
                'ttd_path' => $signatureService->storeBase64Png($data['ttd_data'], "user-{$user->id}"),
                'ttd_updated_at' => now(),
            ]);
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna dibuat.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => Role::all(),
            'wilayahRt' => Wilayah::rt()->orderBy('nama')->get(),
        ]);
    }

    public function update(UserRequest $request, User $user, SignatureStorageService $signatureService): RedirectResponse
    {
        $this->authorize('update', $user);
        $data = $request->validated();

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'no_hp' => $data['no_hp'] ?? null,
            'rt_id' => $data['rt_id'] ?? null,
        ];

        if (array_key_exists('is_active', $data)) {
            $payload['is_active'] = (bool) $data['is_active'];
        }

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $allowsTtd = in_array($data['role'], ['kepala_desa', 'ketua_rt', 'admin', 'masyarakat'], true);

        if ($request->boolean('hapus_ttd') && filled($user->ttd_path)) {
            $signatureService->deleteIfExists($user->ttd_path);
            $payload['ttd_path'] = null;
            $payload['ttd_updated_at'] = null;
        } elseif ($allowsTtd && filled($data['ttd_data'] ?? null)) {
            $payload['ttd_path'] = $signatureService->storeBase64Png($data['ttd_data'], "user-{$user->id}", $user->ttd_path);
            $payload['ttd_updated_at'] = now();
        } elseif ($allowsTtd && $request->hasFile('ttd')) {
            $payload['ttd_path'] = $signatureService->storeUploadedFile($request->file('ttd'), "ttd-{$user->id}", $user->ttd_path);
            $payload['ttd_updated_at'] = now();
        }

        $user->update($payload);
        $user->syncRoles([$data['role']]);

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => false]);

        return back()->with('info', 'Akun pengguna dinonaktifkan.');
    }
}
