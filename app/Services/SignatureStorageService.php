<?php

namespace App\Services;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SignatureStorageService
{
    private const MAX_BYTES = 1048576; // 1 MB

    /**
     * Aturan validasi aman untuk string base64 PNG hasil kanvas tanda tangan web.
     */
    public static function base64PngRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || trim($value) === '') {
                return;
            }

            if (self::decodeValidatedPng($value) === null) {
                $fail('Data tanda tangan kanvas tidak valid atau melebihi batas 1 MB.');
            }
        };
    }

    /**
     * Sanitasi data URI PNG agar aman dipakai langsung di pratinjau DomPDF live.
     */
    public function sanitizeLiveDataUri(?string $dataUri): ?string
    {
        if (blank($dataUri)) {
            return null;
        }

        $binary = self::decodeValidatedPng($dataUri);
        if ($binary === null) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($binary);
    }

    /**
     * Simpan tanda tangan base64 PNG dari kanvas web ke disk public/ttd.
     */
    public function storeBase64Png(string $dataUri, string $prefix = 'ttd', ?string $oldPath = null): string
    {
        $binary = self::decodeValidatedPng($dataUri);
        if ($binary === null) {
            throw new InvalidArgumentException('Data gambar tanda tangan kanvas tidak valid.');
        }

        $filename = sprintf('ttd/%s-%s-%s.png', $prefix, now()->format('YmdHis'), Str::lower(Str::random(6)));
        Storage::disk('public')->put($filename, $binary);

        $this->deleteIfExists($oldPath, $filename);

        return $filename;
    }

    /**
     * Simpan file upload gambar TTD (fallback kompatibilitas) ke disk public/ttd.
     */
    public function storeUploadedFile(UploadedFile $file, string $prefix = 'ttd', ?string $oldPath = null): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
        $filename = sprintf('%s-%s-%s.%s', $prefix, now()->format('YmdHis'), Str::lower(Str::random(5)), $ext);
        $storedPath = Storage::disk('public')->putFileAs('ttd', $file, $filename);

        $this->deleteIfExists($oldPath, $storedPath);

        return (string) $storedPath;
    }

    public function deleteIfExists(?string $path, ?string $exceptPath = null): void
    {
        if (filled($path) && $path !== $exceptPath && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private static function decodeValidatedPng(string $dataUri): ?string
    {
        if (! preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/=\r\n]+)$/', trim($dataUri), $matches)) {
            return null;
        }

        $rawBase64 = preg_replace('/\s+/', '', $matches[1]) ?? '';
        $binary = base64_decode($rawBase64, true);
        if ($binary === false || $binary === '' || strlen($binary) > self::MAX_BYTES) {
            return null;
        }

        $info = @getimagesizefromstring($binary);
        if (! is_array($info) || ($info['mime'] ?? '') !== 'image/png') {
            return null;
        }

        return $binary;
    }
}
