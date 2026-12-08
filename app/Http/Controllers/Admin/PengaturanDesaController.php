<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Services\HtmlSanitizerService;
use App\Services\SigapAssistantService;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PengaturanDesaController extends Controller
{
    public function __construct(
        private readonly HtmlSanitizerService $sanitizer,
        private readonly SigapAssistantService $assistantService,
        private readonly WhatsAppService $whatsappService,
    ) {}

    /**
     * Tampilkan halaman pengaturan identitas, peta desa, logo, AI API, dan editor kop surat WYSIWYG.
     */
    public function edit(): View
    {
        $pengaturan = Pengaturan::all()
            ->pluck('value', 'key')
            ->toArray();

        $aiHasSavedKey = filled($pengaturan['ai_api_key_enc'] ?? null);
        unset($pengaturan['ai_api_key_enc']);

        $waHasSavedToken = filled($pengaturan['wa_token_enc'] ?? null);
        unset($pengaturan['wa_token_enc']);

        if (blank($pengaturan['kop_surat_html'] ?? null)) {
            $kab = strtoupper((string) ($pengaturan['kabupaten'] ?? 'KABUPATEN CONTOH'));
            $kec = strtoupper((string) ($pengaturan['kecamatan'] ?? 'KECAMATAN CONTOH'));
            $desa = strtoupper((string) ($pengaturan['nama_desa'] ?? 'DESA CONTOH'));
            $alamat = (string) ($pengaturan['alamat_kantor'] ?? 'Jl. Balai Desa No. 1');
            $pos = (string) ($pengaturan['kode_pos'] ?? '');
            $telp = (string) ($pengaturan['telepon_desa'] ?? '');
            $email = (string) ($pengaturan['email_desa'] ?? '');

            $barisKontak = collect([
                $alamat,
                $pos !== '' ? 'Kode Pos '.$pos : null,
                $telp !== '' ? 'Telp. '.$telp : null,
                $email !== '' ? 'Email: '.$email : null,
            ])->filter()->implode(' · ');

            $pengaturan['kop_surat_html'] = sprintf(
                '<div style="text-align: center;"><p style="margin:0;"><strong>PEMERINTAH %s</strong></p><p style="margin:0;"><strong>%s</strong></p><p style="margin:2px 0;"><strong>KANTOR KEPALA %s</strong></p><p style="margin:0;">%s</p></div>',
                e($kab),
                e($kec),
                e($desa),
                e($barisKontak)
            );
        }

        return view('admin.pengaturan.edit', [
            'pengaturan' => $pengaturan,
            'aiHasSavedKey' => $aiHasSavedKey,
            'aiStatus' => $this->assistantService->getStatusSummary(),
            'waHasSavedToken' => $waHasSavedToken,
            'waHasEnvToken' => filled(config('services.whatsapp.token')),
            'waStatus' => $this->whatsappService->getStatusSummary(),
        ]);
    }

    /**
     * Simpan perubahan pengaturan identitas desa, peta default, AI API, logo, serta teks WYSIWYG kop surat resmi.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_desa' => ['required', 'string', 'max:100'],
            'kode_desa' => ['nullable', 'string', 'max:32'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'email_desa' => ['nullable', 'email', 'max:100'],
            'telepon_desa' => ['nullable', 'string', 'max:20'],
            'alamat_kantor' => ['nullable', 'string', 'max:255'],
            'koordinat_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'koordinat_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'zoom_default' => ['nullable', 'integer', 'between:1,20'],
            'map_provider' => ['nullable', 'in:osm,esri_street,esri_topo,esri_sat'],
            'ai_enabled' => ['nullable', 'boolean'],
            'ai_provider' => ['nullable', 'in:auto,gemini,openai,groq,openrouter,custom'],
            'ai_model' => ['nullable', 'string', 'max:120'],
            'ai_base_url' => ['nullable', 'url', 'max:255'],
            'ai_api_key' => ['nullable', 'string', 'max:300'],
            'ai_clear_key' => ['nullable', 'boolean'],
            'wa_enabled' => ['nullable', 'boolean'],
            'wa_provider' => ['nullable', 'in:auto,meta,fonnte,wablas,custom'],
            'wa_base_url' => ['nullable', 'url', 'max:255'],
            'wa_phone_number_id' => ['nullable', 'string', 'max:80'],
            'wa_custom_url' => ['nullable', 'url', 'max:255'],
            'wa_token' => ['nullable', 'string', 'max:500'],
            'wa_clear_token' => ['nullable', 'boolean'],
            'wa_send_on_rt_approve' => ['nullable', 'boolean'],
            'wa_send_on_kades_terbit' => ['nullable', 'boolean'],
            'wa_send_attachment' => ['nullable', 'boolean'],
            'kop_surat_html' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $textGroups = [
            'nama_desa' => 'identitas',
            'kode_desa' => 'identitas',
            'kecamatan' => 'identitas',
            'kabupaten' => 'identitas',
            'provinsi' => 'identitas',
            'kode_pos' => 'identitas',
            'email_desa' => 'identitas',
            'telepon_desa' => 'identitas',
            'alamat_kantor' => 'identitas',
            'koordinat_lat' => 'peta',
            'koordinat_lng' => 'peta',
            'zoom_default' => 'peta',
            'map_provider' => 'peta',
            'ai_provider' => 'ai',
            'ai_model' => 'ai',
            'ai_base_url' => 'ai',
            'wa_provider' => 'whatsapp',
            'wa_base_url' => 'whatsapp',
            'wa_phone_number_id' => 'whatsapp',
            'wa_custom_url' => 'whatsapp',
        ];

        foreach ($textGroups as $key => $group) {
            if ($request->exists($key) || array_key_exists($key, $validated)) {
                Pengaturan::setValue(
                    $key,
                    $validated[$key] ?? null,
                    'text',
                    $group
                );
            }
        }

        if ($request->exists('ai_enabled')) {
            Pengaturan::setValue('ai_enabled', $request->boolean('ai_enabled') ? '1' : '0', 'text', 'ai');
        }

        if ($request->boolean('ai_clear_key')) {
            Pengaturan::setValue('ai_api_key_enc', null, 'text', 'ai');
        } elseif (filled($validated['ai_api_key'] ?? null)) {
            Pengaturan::setValue(
                'ai_api_key_enc',
                Crypt::encryptString(trim((string) $validated['ai_api_key'])),
                'text',
                'ai'
            );
        }

        if ($request->exists('wa_enabled')) {
            Pengaturan::setValue('wa_enabled', $request->boolean('wa_enabled') ? '1' : '0', 'text', 'whatsapp');
        }

        if ($request->exists('wa_send_on_rt_approve')) {
            Pengaturan::setValue('wa_send_on_rt_approve', $request->boolean('wa_send_on_rt_approve') ? '1' : '0', 'text', 'whatsapp');
        }

        if ($request->exists('wa_send_on_kades_terbit')) {
            Pengaturan::setValue('wa_send_on_kades_terbit', $request->boolean('wa_send_on_kades_terbit') ? '1' : '0', 'text', 'whatsapp');
        }

        if ($request->exists('wa_send_attachment')) {
            Pengaturan::setValue('wa_send_attachment', $request->boolean('wa_send_attachment') ? '1' : '0', 'text', 'whatsapp');
        }

        if ($request->boolean('wa_clear_token')) {
            Pengaturan::setValue('wa_token_enc', null, 'text', 'whatsapp');
        } elseif (filled($validated['wa_token'] ?? null)) {
            Pengaturan::setValue(
                'wa_token_enc',
                Crypt::encryptString(trim((string) $validated['wa_token'])),
                'text',
                'whatsapp'
            );
        }

        if ($request->exists('kop_surat_html')) {
            $rawKop = (string) ($validated['kop_surat_html'] ?? '');
            $sanitizedKop = trim($rawKop) !== '' ? $this->sanitizer->sanitize($rawKop) : null;
            Pengaturan::setValue('kop_surat_html', $sanitizedKop, 'text', 'surat');
        }

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'png');
            $filename = sprintf('logo-%d-%s.%s', time(), Str::lower(Str::random(4)), $ext);

            $oldPath = Pengaturan::query()->where('key', 'logo')->value('value');
            $storedPath = Storage::disk('public')->putFileAs('pengaturan', $file, $filename);

            if ($oldPath && $oldPath !== $storedPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            Pengaturan::setValue('logo', $storedPath, 'file', 'media');
        }

        Cache::forget(Pengaturan::CACHE_KEY);

        return redirect()
            ->route('admin.pengaturan.edit')
            ->with('success', 'Pengaturan desa, AI API, & kop surat berhasil diperbarui.');
    }

    /**
     * Uji koneksi ke penyedia LLM API menggunakan form input saat ini atau key tersimpan.
     */
    public function testAi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ai_provider' => ['nullable', 'in:auto,gemini,openai,groq,openrouter,custom'],
            'ai_model' => ['nullable', 'string', 'max:120'],
            'ai_base_url' => ['nullable', 'url', 'max:255'],
            'ai_api_key' => ['nullable', 'string', 'max:300'],
        ]);

        $override = array_filter([
            'ai_provider' => $validated['ai_provider'] ?? null,
            'ai_model' => $validated['ai_model'] ?? null,
            'ai_base_url' => $validated['ai_base_url'] ?? null,
            'ai_api_key' => $validated['ai_api_key'] ?? null,
        ], static fn ($v) => filled($v));

        return response()->json($this->assistantService->testConnection($override));
    }

    /**
     * Uji koneksi & kirim pesan test WhatsApp Gateway API.
     */
    public function testWhatsapp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'wa_provider' => ['nullable', 'in:auto,meta,fonnte,wablas,custom'],
            'wa_base_url' => ['nullable', 'url', 'max:255'],
            'wa_phone_number_id' => ['nullable', 'string', 'max:80'],
            'wa_custom_url' => ['nullable', 'url', 'max:255'],
            'wa_token' => ['nullable', 'string', 'max:500'],
            'wa_test_phone' => ['nullable', 'string', 'max:25'],
            'wa_send_attachment' => ['nullable', 'boolean'],
        ]);

        $override = array_filter([
            'wa_enabled' => true,
            'wa_provider' => $validated['wa_provider'] ?? null,
            'wa_base_url' => $validated['wa_base_url'] ?? null,
            'wa_phone_number_id' => $validated['wa_phone_number_id'] ?? null,
            'wa_custom_url' => $validated['wa_custom_url'] ?? null,
            'wa_token' => $validated['wa_token'] ?? null,
        ], static fn ($v) => $v === true || filled($v));

        if ($request->has('wa_send_attachment')) {
            $override['wa_send_attachment'] = $request->boolean('wa_send_attachment');
        }

        return response()->json(
            $this->whatsappService->testConnection($validated['wa_test_phone'] ?? null, $override)
        );
    }
}
