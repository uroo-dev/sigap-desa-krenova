<?php

namespace App\Http\Requests\Admin;

use App\Models\StrukturJabatan;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StrukturJabatanRequest extends FormRequest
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
        $target = $this->route('jabatan');
        $ignoreId = is_object($target) ? $target->id : (is_numeric($target) ? (int) $target : null);

        return [
            'nama' => ['required', 'string', 'max:120'],
            'bagian' => ['required', Rule::in(array_keys(StrukturJabatan::bagianOptions()))],
            'parent_id' => array_filter([
                'nullable',
                'exists:struktur_jabatan,id',
                $ignoreId !== null ? Rule::notIn([$ignoreId]) : null,
            ]),
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
            'wajib_wilayah' => ['nullable', 'boolean'],
            'tampil_di_bagan' => ['nullable', 'boolean'],
            'aktif' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
