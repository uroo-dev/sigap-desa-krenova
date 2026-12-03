<?php

namespace App\Http\Requests\Admin;

use App\Support\PermissionCatalog;
use Illuminate\Foundation\Http\FormRequest;

class BeritaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return PermissionCatalog::userHasPermission($this->user(), 'admin.berita.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public static function baseRules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'ringkasan' => ['nullable', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'tipe' => ['required', 'in:berita,pengumuman,agenda'],
            'published_at' => ['nullable', 'date'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::baseRules();
    }
}
