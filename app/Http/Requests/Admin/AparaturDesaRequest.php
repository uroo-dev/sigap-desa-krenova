<?php

namespace App\Http\Requests\Admin;

use App\Enums\JabatanAparatur;
use App\Support\PermissionCatalog;
use App\Support\SiakStandards;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AparaturDesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return PermissionCatalog::userHasAnyPermission($this->user(), ['admin.aparatur.create', 'admin.aparatur.edit']);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('aparatur');
        $ignoreId = is_object($target) ? $target->id : (is_numeric($target) ? (int) $target : null);

        return [
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jabatan' => ['required', Rule::enum(JabatanAparatur::class)],
            'nip' => ['nullable', 'string', 'max:32'],
            'nik' => [
                'nullable',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail): void {
                    if (filled($value) && ($err = SiakStandards::validateNikStructure((string) $value)) !== null) {
                        $fail($err);
                    }
                },
            ],
            'user_id' => ['nullable', 'exists:users,id'],
            'warga_id' => ['nullable', 'exists:warga,id'],
            'wilayah_id' => ['nullable', 'exists:wilayah,id'],
            'parent_id' => array_filter([
                'nullable',
                'exists:aparatur_desa,id',
                $ignoreId !== null ? Rule::notIn([$ignoreId]) : null,
            ]),
            'no_hp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'sk_pengangkatan' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'masa_jabatan_mulai' => ['nullable', 'date'],
            'masa_jabatan_selesai' => ['nullable', 'date', 'after_or_equal:masa_jabatan_mulai'],
            'status' => ['required', Rule::in(['aktif', 'tidak_aktif'])],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
