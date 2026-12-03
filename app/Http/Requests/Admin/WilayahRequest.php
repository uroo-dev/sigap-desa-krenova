<?php

namespace App\Http\Requests\Admin;

use App\Models\Wilayah;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WilayahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return PermissionCatalog::userHasAnyPermission($this->user(), ['admin.wilayah.create', 'admin.wilayah.edit']);
    }

    /**
     * @return array<string, mixed>
     */
    public static function baseRules(?int $ignoreId = null, ?string $tipeInput = null): array
    {
        return [
            'tipe' => ['required', 'in:desa,dusun,rw,rt'],
            'nama' => ['required', 'string', 'max:100'],
            'parent_id' => array_filter([
                'nullable',
                'exists:wilayah,id',
                $ignoreId !== null ? Rule::notIn([$ignoreId]) : null,
                function (string $attribute, mixed $value, callable $fail) use ($tipeInput): void {
                    $parentId = filled($value) ? (int) $value : null;
                    $tipe = (string) ($tipeInput ?: request()->input('tipe', 'rt'));

                    if ($hierarchyError = Wilayah::validateParentHierarchy($parentId, $tipe)) {
                        $fail($hierarchyError);
                    }
                },
            ]),
            'kode' => ['nullable', 'string', 'max:32', Rule::unique('wilayah', 'kode')->ignore($ignoreId)],
            'kepala_user_id' => ['nullable', 'exists:users,id'],
            'nama_ketua' => ['nullable', 'string', 'max:120'],
            'luas_ha' => ['nullable', 'numeric', 'min:0', 'max:999999.9999'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'geojson' => [
                'nullable',
                'json',
                function (string $attribute, mixed $value, callable $fail): void {
                    if (filled($value) && Wilayah::extractValidPolygonGeometry((string) $value) === null) {
                        $fail('GeoJSON harus bertipe Polygon atau MultiPolygon dengan koordinat valid.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $target = $this->route('wilayah');
        $ignoreId = is_object($target) ? $target->id : (is_numeric($target) ? (int) $target : null);

        return self::baseRules($ignoreId, $this->input('tipe'));
    }
}
