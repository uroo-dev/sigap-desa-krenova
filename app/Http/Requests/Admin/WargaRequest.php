<?php

namespace App\Http\Requests\Admin;

use App\Models\Warga;
use App\Support\PermissionCatalog;
use App\Support\SiakStandards;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WargaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return PermissionCatalog::userHasAnyPermission($this->user(), ['admin.warga.create', 'admin.warga.edit']);
    }

    /**
     * Aturan validasi bersama antara FormRequest dan Livewire WargaTable.
     *
     * @return array<string, mixed>
     */
    public static function baseRules(
        ?int $ignoreId = null,
        mixed $keluargaIdInput = null,
        mixed $statusKeluargaInput = null,
    ): array {
        return [
            'nik' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail) use ($ignoreId): void {
                    $nik = (string) $value;

                    if ($structError = SiakStandards::validateNikStructure($nik)) {
                        $fail($structError);

                        return;
                    }

                    $exists = Warga::query()
                        ->where('nik_hash', hash('sha256', $nik))
                        ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                        ->exists();

                    if ($exists) {
                        $fail('NIK tersebut sudah terdaftar.');
                    }
                },
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['required', 'date'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'agama' => ['nullable', 'string', 'max:40'],
            'pekerjaan' => ['nullable', 'string', 'max:80'],
            'pendidikan' => ['nullable', 'string', 'max:40'],
            'status_perkawinan' => ['nullable', 'string', 'max:30'],
            'status_keluarga' => [
                'required',
                Rule::in(array_keys(SiakStandards::STATUS_KELUARGA)),
                function (string $attribute, mixed $value, callable $fail) use ($ignoreId, $keluargaIdInput, $statusKeluargaInput): void {
                    $status = (string) ($statusKeluargaInput ?? $value);
                    $kkId = is_numeric($keluargaIdInput) ? (int) $keluargaIdInput : null;

                    if ($status !== 'kepala_keluarga' || $kkId === null) {
                        return;
                    }

                    $otherHeadExists = Warga::query()
                        ->where('keluarga_id', $kkId)
                        ->where('status_keluarga', 'kepala_keluarga')
                        ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                        ->exists();

                    if ($otherHeadExists) {
                        $fail('Kartu Keluarga yang dipilih sudah memiliki seorang Kepala Keluarga.');
                    }
                },
            ],
            'status_kependudukan' => ['sometimes', Rule::in(array_keys(SiakStandards::STATUS_KEPENDUDUKAN))],
            'golongan_darah' => ['nullable', Rule::in(SiakStandards::GOLONGAN_DARAH)],
            'kewarganegaraan' => ['sometimes', Rule::in(SiakStandards::KEWARGANEGARAAN)],
            'no_akta_lahir' => ['nullable', 'string', 'max:64'],
            'no_akta_nikah' => ['nullable', 'string', 'max:64'],
            'disabilitas' => ['nullable', 'string', 'max:60'],
            'rt_id' => ['nullable', 'exists:wilayah,id'],
            'keluarga_id' => ['nullable', 'exists:keluarga,id'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('warga');
        $ignoreId = is_object($target) ? $target->id : (is_numeric($target) ? (int) $target : null);

        $rules = self::baseRules(
            $ignoreId,
            $this->input('keluarga_id'),
            $this->input('status_keluarga')
        );

        $rules['foto_ktp'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

        return $rules;
    }
}
