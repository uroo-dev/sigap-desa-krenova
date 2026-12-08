<?php

namespace App\Services;

use App\Models\Pengaturan;
use App\Models\Surat;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class WhatsAppService
{
    /**
     * Base URL WhatsApp API (Meta Cloud API / Fonnte / Wablas / Custom Gateway).
     */
    protected string $baseUrl;

    protected string $token;

    protected string $phoneNumberId;

    public function __construct()
    {
        $cfg = $this->resolveConfig();
        $this->baseUrl = $cfg['base_url'];
        $this->token = $cfg['token'];
        $this->phoneNumberId = $cfg['phone_number_id'];
    }

    /**
     * Cek apakah WhatsApp API aktif dan memiliki kredensial lengkap.
     *
     * @param  array<string, mixed>  $override
     */
    public function isConfigured(array $override = []): bool
    {
        $cfg = $this->resolveConfig($override);

        if (! $cfg['enabled'] || blank($cfg['token'])) {
            return false;
        }

        return match ($cfg['provider']) {
            'meta' => filled($cfg['phone_number_id']),
            'custom' => filled($cfg['custom_url']),
            default => true, // fonnte, wablas
        };
    }

    /**
     * Ringkasan status untuk tampilan Pengaturan Admin (tanpa membocorkan token rahasia).
     *
     * @return array<string, mixed>
     */
    public function getStatusSummary(): array
    {
        $cfg = $this->resolveConfig();

        $providerLabels = [
            'meta' => 'Meta WhatsApp Cloud API',
            'fonnte' => 'Fonnte Gateway',
            'wablas' => 'Wablas Gateway',
            'custom' => 'Custom Webhook / WA Gateway',
        ];

        return [
            'enabled' => $cfg['enabled'],
            'configured' => $this->isConfigured(),
            'provider' => $cfg['provider'],
            'label' => $providerLabels[$cfg['provider']] ?? 'WhatsApp Gateway',
            'send_on_rt_approve' => $cfg['send_on_rt_approve'],
            'send_on_kades_terbit' => $cfg['send_on_kades_terbit'],
            'send_attachment' => $cfg['send_attachment'],
        ];
    }

    /**
     * Apakah pengiriman WA otomatis saat RT menyetujui surat diaktifkan.
     */
    public function shouldSendOnRtApprove(): bool
    {
        return $this->resolveConfig()['send_on_rt_approve'];
    }

    /**
     * Apakah pengiriman WA otomatis saat Kades menerbitkan surat diaktifkan.
     */
    public function shouldSendOnKadesTerbit(): bool
    {
        return $this->resolveConfig()['send_on_kades_terbit'];
    }

    /**
     * Apakah lampiran biner PDF dikirim bersama pesan WA (false = kirim teks + tautan langsung).
     */
    public function shouldSendAttachment(): bool
    {
        return $this->resolveConfig()['send_attachment'];
    }

    /**
     * Kirim pesan teks WhatsApp ke nomor telepon.
     *
     * @param  string  $to  Nomor telepon tujuan
     * @param  string  $message  Isi pesan
     * @param  array<string, mixed>  $override
     * @return array{success: bool, data?: array<string, mixed>, error?: string}
     */
    public function sendMessage(string $to, string $message, array $override = []): array
    {
        $cfg = $this->resolveConfig($override);

        if (! $this->isConfigured($override)) {
            Log::warning('WhatsApp API belum dikonfigurasi. Pesan tidak dikirim ke '.$to);

            return [
                'success' => false,
                'error' => 'WhatsApp API belum dikonfigurasi atau dinonaktifkan.',
            ];
        }

        $normalizedTo = $this->normalizePhone($to);
        if ($normalizedTo === '') {
            return [
                'success' => false,
                'error' => 'Nomor WhatsApp tujuan tidak valid.',
            ];
        }

        try {
            $response = match ($cfg['provider']) {
                'fonnte' => $this->client(4, 12)
                    ->withHeaders(['Authorization' => $cfg['token']])
                    ->acceptJson()
                    ->asForm()
                    ->post($this->resolveFonnteUrl($cfg['base_url']), [
                        'target' => $normalizedTo,
                        'message' => $message,
                    ]),
                'wablas' => $this->client(4, 12)
                    ->withHeaders(['Authorization' => $cfg['token']])
                    ->acceptJson()
                    ->asForm()
                    ->post(rtrim($cfg['base_url'], '/').'/api/send-message', [
                        'phone' => $normalizedTo,
                        'message' => $message,
                    ]),
                'custom' => $this->client(4, 12)
                    ->withToken($cfg['token'])
                    ->acceptJson()
                    ->post($cfg['custom_url'], [
                        'to' => $normalizedTo,
                        'target' => $normalizedTo,
                        'phone' => $normalizedTo,
                        'type' => 'text',
                        'message' => $message,
                    ]),
                default => $this->client(4, 12)
                    ->withToken($cfg['token'])
                    ->acceptJson()
                    ->post("{$cfg['base_url']}/{$cfg['phone_number_id']}/messages", [
                        'messaging_product' => 'whatsapp',
                        'to' => $normalizedTo,
                        'type' => 'text',
                        'text' => ['body' => $message],
                    ]),
            };

            return $this->parseProviderResponse($response->successful(), $response->status(), $response->json(), $response->body(), $cfg['provider'], $normalizedTo, 'text');
        } catch (Throwable $e) {
            Log::error('WhatsApp exception: '.$e->getMessage(), ['to' => $normalizedTo]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Kirim berkas PDF/dokumen langsung via WhatsApp API dari byte mentah file.
     *
     * @param  array<string, mixed>  $override
     * @return array{success: bool, data?: array<string, mixed>, error?: string}
     */
    public function sendDocumentContent(
        string $to,
        string $binaryContent,
        string $filename,
        ?string $caption = null,
        string $mimeType = 'application/pdf',
        array $override = [],
    ): array {
        $cfg = $this->resolveConfig($override);

        if (! $this->isConfigured($override)) {
            Log::warning('WhatsApp API belum dikonfigurasi. Dokumen PDF tidak dikirim ke '.$to);

            return [
                'success' => false,
                'error' => 'WhatsApp API belum dikonfigurasi atau dinonaktifkan.',
            ];
        }

        if ($binaryContent === '') {
            return [
                'success' => false,
                'error' => 'Konten dokumen kosong.',
            ];
        }

        $normalizedTo = $this->normalizePhone($to);
        if ($normalizedTo === '') {
            return [
                'success' => false,
                'error' => 'Nomor WhatsApp tujuan tidak valid.',
            ];
        }

        $safeFilename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename) ?: 'dokumen-sigap.pdf';
        $captionText = $caption ?? '';

        try {
            if ($cfg['provider'] === 'fonnte') {
                $response = $this->client(5, 20)
                    ->withHeaders(['Authorization' => $cfg['token']])
                    ->attach('file', $binaryContent, $safeFilename, ['Content-Type' => $mimeType])
                    ->post($this->resolveFonnteUrl($cfg['base_url']), [
                        'target' => $normalizedTo,
                        'message' => $captionText,
                        'filename' => $safeFilename,
                    ]);

                return $this->parseProviderResponse($response->successful(), $response->status(), $response->json(), $response->body(), 'fonnte', $normalizedTo, 'document', $cfg['token']);
            }

            if ($cfg['provider'] === 'wablas') {
                $response = $this->client(5, 20)
                    ->withHeaders(['Authorization' => $cfg['token']])
                    ->attach('file', $binaryContent, $safeFilename, ['Content-Type' => $mimeType])
                    ->post(rtrim($cfg['base_url'], '/').'/api/v2/send-document', [
                        'phone' => $normalizedTo,
                        'caption' => $captionText,
                    ]);

                return $this->parseProviderResponse($response->successful(), $response->status(), $response->json(), $response->body(), 'wablas', $normalizedTo, 'document');
            }

            if ($cfg['provider'] === 'custom') {
                $response = $this->client(5, 20)
                    ->withToken($cfg['token'])
                    ->attach('file', $binaryContent, $safeFilename, ['Content-Type' => $mimeType])
                    ->post($cfg['custom_url'], [
                        'to' => $normalizedTo,
                        'target' => $normalizedTo,
                        'phone' => $normalizedTo,
                        'type' => 'document',
                        'filename' => $safeFilename,
                        'caption' => $captionText,
                        'message' => $captionText,
                    ]);

                return $this->parseProviderResponse($response->successful(), $response->status(), $response->json(), $response->body(), 'custom', $normalizedTo, 'document');
            }

            // Meta WhatsApp Cloud API: langkah 1 unggah media biner PDF, langkah 2 kirim pesan bertipe document
            $upload = $this->client(5, 20)
                ->withToken($cfg['token'])
                ->attach('file', $binaryContent, $safeFilename, ['Content-Type' => $mimeType])
                ->post("{$cfg['base_url']}/{$cfg['phone_number_id']}/media", [
                    'messaging_product' => 'whatsapp',
                    'type' => $mimeType,
                ]);

            if (! $upload->successful() || blank($upload->json('id'))) {
                Log::error('WhatsApp media upload error: '.$upload->status(), [
                    'response' => $upload->body(),
                    'to' => $normalizedTo,
                ]);

                return [
                    'success' => false,
                    'error' => 'Gagal mengunggah PDF ke Meta WhatsApp Media API ('.$upload->status().').',
                ];
            }

            $mediaId = (string) $upload->json('id');

            $response = $this->client(4, 15)
                ->withToken($cfg['token'])
                ->acceptJson()
                ->post("{$cfg['base_url']}/{$cfg['phone_number_id']}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $normalizedTo,
                    'type' => 'document',
                    'document' => [
                        'id' => $mediaId,
                        'filename' => $safeFilename,
                        'caption' => $captionText,
                    ],
                ]);

            return $this->parseProviderResponse($response->successful(), $response->status(), $response->json(), $response->body(), 'meta', $normalizedTo, 'document');
        } catch (Throwable $e) {
            Log::error('WhatsApp document exception: '.$e->getMessage(), ['to' => $normalizedTo]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Kirim berkas PDF dari path file lokal atau disk `public`.
     *
     * @param  array<string, mixed>  $override
     * @return array{success: bool, data?: array<string, mixed>, error?: string}
     */
    public function sendDocument(
        string $to,
        string $filePath,
        ?string $caption = null,
        ?string $filename = null,
        array $override = [],
    ): array {
        $bytes = '';
        if (is_file($filePath)) {
            $bytes = (string) file_get_contents($filePath);
        } elseif (Storage::disk('public')->exists($filePath)) {
            $bytes = (string) Storage::disk('public')->get($filePath);
        }

        if ($bytes === '') {
            return [
                'success' => false,
                'error' => 'Berkas PDF tidak ditemukan.',
            ];
        }

        return $this->sendDocumentContent(
            $to,
            $bytes,
            $filename ?: basename($filePath),
            $caption,
            'application/pdf',
            $override
        );
    }

    /**
     * Kirim notifikasi (tautan langsung atau lampiran PDF bila diaktifkan) setelah disetujui Ketua RT via WhatsApp.
     *
     * @return array{success: bool, attachment_sent?: bool, data?: array<string, mixed>, error?: string, warning?: string}
     */
    public function sendSuratPengantarRtPdf(
        string $to,
        string $nama,
        Surat $surat,
        ?string $pdfBytes,
        string $url,
        ?string $pdfDownloadUrl = null,
    ): array {
        $desaNama = $this->resolveDesaName();
        $jenisSurat = $surat->jenis?->nama ?? 'Surat Keterangan';
        $rtNama = $surat->rt?->nama ?? 'Ketua RT';
        $slugJenis = Str::slug($jenisSurat) ?: 'surat';
        $filename = "Pengantar-RT-{$slugJenis}-{$surat->id}.pdf";

        $headerLines = [
            '*SIGAP — Layanan Surat Desa*',
            "_Pemerintah {$desaNama}_",
            '',
            "Yth. *{$nama}*,",
            'Pengajuan surat Anda telah *DISETUJUI Ketua RT*.',
            '',
            '*Rincian Pengajuan:*',
            "• Jenis Surat: {$jenisSurat}",
            "• Pengantar RT: {$rtNama}",
            '• Status: Menunggu penerbitan Kepala Desa',
            '',
        ];

        $linkMessage = implode("\n", array_merge($headerLines, $this->buildSuratLinkLines(
            'Unduh Pengantar PDF',
            $pdfDownloadUrl,
            'Pantau Progres Pengajuan',
            $url
        )));

        if ($this->shouldSendAttachment() && filled($pdfBytes)) {
            $attachmentCaption = implode("\n", array_merge($headerLines, [
                '📄 Dokumen pengantar PDF terlampir pada pesan ini.',
            ]));

            $res = $this->sendDocumentContent($to, (string) $pdfBytes, $filename, $attachmentCaption);
            if ($res['success'] || ! $this->isConfigured()) {
                return $res + ['attachment_sent' => $res['success'] && ! array_key_exists('attachment_sent', $res)];
            }
        }

        $res = $this->sendMessage($to, $linkMessage);

        return $res + ['attachment_sent' => false];
    }

    /**
     * Kirim notifikasi (tautan langsung atau lampiran PDF resmi bila diaktifkan) saat surat diterbitkan via WhatsApp.
     *
     * @return array{success: bool, attachment_sent?: bool, data?: array<string, mixed>, error?: string, warning?: string}
     */
    public function sendSuratTerbitkanNotifikasi(
        string $to,
        string $nama,
        string $nomorSurat,
        string $jenisSurat,
        string $url,
        ?string $pdfBytes = null,
        ?string $pdfFilename = null,
        ?string $pdfDownloadUrl = null,
    ): array {
        $desaNama = $this->resolveDesaName();

        $headerLines = [
            '*SIGAP — Surat Resmi Diterbitkan*',
            "_Pemerintah {$desaNama}_",
            '',
            "Yth. *{$nama}*,",
            'Surat resmi Anda telah *DITERBITKAN* lengkap dengan TTD Digital & QR Verifikasi.',
            '',
            '*Rincian Dokumen:*',
            "• Jenis Surat: {$jenisSurat}",
            "• Nomor Surat: *{$nomorSurat}*",
            '• Status: Terbit & Terverifikasi',
            '',
        ];

        $linkMessage = implode("\n", array_merge($headerLines, $this->buildSuratLinkLines(
            'Unduh PDF Resmi',
            $pdfDownloadUrl,
            'Detail & Verifikasi Surat',
            $url
        )));

        if ($this->shouldSendAttachment() && filled($pdfBytes)) {
            $safeName = $pdfFilename ?: (str_replace(['/', '\\', ' '], '-', $nomorSurat).'.pdf');
            $attachmentCaption = implode("\n", array_merge($headerLines, [
                '📄 Dokumen resmi PDF terlampir langsung pada pesan ini.',
            ]));

            $res = $this->sendDocumentContent($to, (string) $pdfBytes, $safeName, $attachmentCaption);
            if ($res['success'] || ! $this->isConfigured()) {
                return $res + ['attachment_sent' => $res['success'] && ! array_key_exists('attachment_sent', $res)];
            }
        }

        $res = $this->sendMessage($to, $linkMessage);

        return $res + ['attachment_sent' => false];
    }

    /**
     * Kirim notifikasi laporan diproses ke warga via WhatsApp.
     *
     * @return array{success: bool, data?: array<string, mixed>, error?: string}
     */
    public function sendLaporanDiprosesNotifikasi(string $to, string $nama, string $nomorLaporan, string $status, string $url): array
    {
        $desaNama = $this->resolveDesaName();

        $message = implode("\n", [
            '*SIGAP — Pembaruan Laporan Warga*',
            "_Pemerintah {$desaNama}_",
            '',
            "Yth. *{$nama}*,",
            'Status laporan Anda telah diperbarui:',
            '',
            '*Rincian Laporan:*',
            "• No. Laporan: *{$nomorLaporan}*",
            "• Status Terbaru: *{$status}*",
            '',
            '🔗 *Lihat Detail Laporan:*',
            $url,
        ]);

        return $this->sendMessage($to, $message);
    }

    /**
     * Uji pengiriman WhatsApp dari panel Pengaturan Admin.
     *
     * @param  array<string, mixed>  $override
     * @return array{ok: bool, message: string}
     */
    public function testConnection(?string $to = null, array $override = []): array
    {
        if (! $this->isConfigured($override)) {
            return [
                'ok' => false,
                'message' => 'Token / Phone ID / URL WhatsApp Gateway belum lengkap atau fitur WA API sedang nonaktif.',
            ];
        }

        $cfg = $this->resolveConfig($override);
        $target = trim((string) $to);
        if ($target === '') {
            return [
                'ok' => true,
                'message' => 'Konfigurasi '.$cfg['provider'].' valid. Masukkan nomor WhatsApp uji coba untuk mengirim pesan test nyata.',
            ];
        }

        $desaNama = $this->resolveDesaName();
        $modeLabel = $cfg['send_attachment'] ? 'lampiran file PDF' : 'tautan surat langsung';
        $testMessage = implode("\n", [
            '*SIGAP — Uji Koneksi WhatsApp*',
            "_Pemerintah {$desaNama}_",
            '',
            "Integrasi WhatsApp Gateway SIGAP berhasil terhubung dan siap mengirim notifikasi ({$modeLabel}).",
        ]);

        $res = $this->sendMessage($target, $testMessage, $override);

        if ($res['success']) {
            $msg = 'Pesan uji WhatsApp berhasil dikirim ke '.$this->normalizePhone($target).'.';

            if ($cfg['send_attachment'] && $cfg['provider'] === 'fonnte' && ! app()->runningUnitTests()) {
                $cap = $this->fetchFonnteDeviceCapability($cfg['token']);
                if ($cap !== null && ($cap['attachment'] ?? null) === false) {
                    $msg .= ' Catatan: device Fonnte Anda berpaket '.($cap['package'] ?? 'Free').' (attachment: false), sehingga server Fonnte menolak/mengabaikan lampiran PDF.';
                }
            }

            return [
                'ok' => true,
                'message' => $msg,
            ];
        }

        return [
            'ok' => false,
            'message' => 'Pengiriman uji gagal: '.($res['error'] ?? 'Kesalahan tidak diketahui'),
        ];
    }

    /**
     * Normalisasi nomor telepon: hapus spasi, tanda hubung, awalan 0/+ diganti 62.
     */
    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (! str_starts_with($digits, '62')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array{
     *     enabled: bool,
     *     provider: string,
     *     base_url: string,
     *     token: string,
     *     phone_number_id: string,
     *     custom_url: string,
     *     send_on_rt_approve: bool,
     *     send_on_kades_terbit: bool,
     *     send_attachment: bool,
     * }
     */
    private function resolveConfig(array $override = []): array
    {
        $dbEnabled = null;
        $dbProvider = null;
        $dbBaseUrl = null;
        $dbPhoneId = null;
        $dbCustomUrl = null;
        $dbToken = null;
        $dbOnRtApprove = null;
        $dbOnKadesTerbit = null;
        $dbSendAttachment = null;

        try {
            if (Schema::hasTable('pengaturan')) {
                $dbEnabled = Pengaturan::getValue('wa_enabled');
                $dbProvider = Pengaturan::getValue('wa_provider');
                $dbBaseUrl = Pengaturan::getValue('wa_base_url');
                $dbPhoneId = Pengaturan::getValue('wa_phone_number_id');
                $dbCustomUrl = Pengaturan::getValue('wa_custom_url');
                $dbOnRtApprove = Pengaturan::getValue('wa_send_on_rt_approve');
                $dbOnKadesTerbit = Pengaturan::getValue('wa_send_on_kades_terbit');
                $dbSendAttachment = Pengaturan::getValue('wa_send_attachment');

                $encToken = Pengaturan::getValue('wa_token_enc');
                if (filled($encToken)) {
                    try {
                        $dbToken = Crypt::decryptString((string) $encToken);
                    } catch (Throwable) {
                        $dbToken = null;
                    }
                }
            }
        } catch (Throwable) {
            // Abaikan bila tabel pengaturan belum siap
        }

        $enabled = array_key_exists('wa_enabled', $override)
            ? (bool) $override['wa_enabled']
            : ($dbEnabled !== null ? ($dbEnabled !== '0' && $dbEnabled !== 'false') : true);

        $baseUrl = rtrim((string) ($override['wa_base_url'] ?? ($dbBaseUrl ?: config('services.whatsapp.base_url', 'https://graph.facebook.com/v18.0'))), '/');
        $token = trim((string) ($override['wa_token'] ?? ($dbToken ?: config('services.whatsapp.token', ''))));
        $phoneId = trim((string) ($override['wa_phone_number_id'] ?? ($dbPhoneId ?: config('services.whatsapp.phone_number_id', ''))));
        $customUrl = trim((string) ($override['wa_custom_url'] ?? ($dbCustomUrl ?: config('services.whatsapp.custom_url', ''))));

        $rawProvider = strtolower(trim((string) ($override['wa_provider'] ?? ($dbProvider ?: config('services.whatsapp.provider', 'auto')))));
        $provider = $rawProvider;

        if ($provider === '' || $provider === 'auto') {
            $lowerUrl = strtolower($baseUrl);
            if ($customUrl !== '') {
                $provider = 'custom';
            } elseif (str_contains($lowerUrl, 'fonnte.com')) {
                $provider = 'fonnte';
            } elseif (str_contains($lowerUrl, 'wablas.com')) {
                $provider = 'wablas';
            } else {
                $provider = 'meta';
            }
        }

        return [
            'enabled' => $enabled,
            'provider' => $provider,
            'base_url' => $baseUrl,
            'token' => $token,
            'phone_number_id' => $phoneId,
            'custom_url' => $customUrl,
            'send_on_rt_approve' => $dbOnRtApprove !== null ? ($dbOnRtApprove !== '0') : true,
            'send_on_kades_terbit' => $dbOnKadesTerbit !== null ? ($dbOnKadesTerbit !== '0') : true,
            'send_attachment' => array_key_exists('wa_send_attachment', $override)
                ? (bool) $override['wa_send_attachment']
                : ($dbSendAttachment !== null
                    ? ($dbSendAttachment !== '0' && $dbSendAttachment !== 'false')
                    : (bool) config('services.whatsapp.send_attachment', false)),
        ];
    }

    /**
     * @return list<string>
     */
    private function buildSuratLinkLines(
        string $pdfLabel,
        ?string $pdfDownloadUrl,
        string $detailLabel,
        string $detailUrl,
    ): array {
        $lines = [];
        $cleanPdf = trim((string) $pdfDownloadUrl);
        $cleanDetail = trim($detailUrl);

        if ($cleanPdf !== '') {
            $lines[] = "📄 *{$pdfLabel}:*";
            $lines[] = $cleanPdf;
        }

        if ($cleanDetail !== '' && $cleanDetail !== $cleanPdf) {
            if ($lines !== []) {
                $lines[] = '';
            }
            $lines[] = "🔗 *{$detailLabel}:*";
            $lines[] = $cleanDetail;
        }

        return $lines;
    }

    private function resolveFonnteUrl(string $baseUrl): string
    {
        if (str_contains(strtolower($baseUrl), 'fonnte.com')) {
            return str_ends_with(strtolower($baseUrl), '/send') ? $baseUrl : rtrim($baseUrl, '/').'/send';
        }

        return 'https://api.fonnte.com/send';
    }

    /**
     * @param  array<string, mixed>|null  $json
     * @return array{success: bool, data?: array<string, mixed>, error?: string}
     */
    private function parseProviderResponse(
        bool $httpOk,
        int $statusCode,
        mixed $json,
        string $rawBody,
        string $provider,
        string $to,
        string $kind,
        string $token = '',
    ): array {
        $jsonArray = is_array($json) ? $json : [];

        // Fonnte / Wablas terkadang mengembalikan HTTP 200 dengan { "status": false, "reason": "..." }
        $logicalFail = ($provider === 'fonnte' || $provider === 'wablas')
            && array_key_exists('status', $jsonArray)
            && $jsonArray['status'] === false;

        if ($httpOk && ! $logicalFail) {
            Log::info("WhatsApp ({$provider}/{$kind}) terkirim ke {$to}");

            $result = [
                'success' => true,
                'data' => $jsonArray,
            ];

            if ($provider === 'fonnte' && $kind === 'document' && $token !== '' && ! app()->runningUnitTests()) {
                $cap = $this->fetchFonnteDeviceCapability($token);
                if ($cap !== null && ($cap['attachment'] ?? null) === false) {
                    $result['attachment_sent'] = false;
                    $result['warning'] = 'Pesan WhatsApp terkirim, namun device Fonnte berpaket '.($cap['package'] ?? 'Free').' (attachment: false) sehingga file PDF diabaikan server Fonnte. Upgrade paket Fonnte atau gunakan Meta Cloud API / gateway lokal (WAHA) agar file PDF terkirim langsung.';
                }
            }

            return $result;
        }

        $reason = (string) ($jsonArray['reason'] ?? $jsonArray['message'] ?? $jsonArray['error']['message'] ?? "API error: {$statusCode}");
        Log::error("WhatsApp API ({$provider}/{$kind}) gagal ({$statusCode}): {$reason}", [
            'response' => Str::limit($rawBody, 400),
            'to' => $to,
        ]);

        return [
            'success' => false,
            'error' => $reason,
        ];
    }

    /**
     * Buat HTTP client dengan fallback CA bundle sistem jika php.ini tidak menyetel curl.cainfo/openssl.cafile.
     */
    private function client(int $connectTimeout, int $timeout): PendingRequest
    {
        $request = Http::connectTimeout($connectTimeout)->timeout($timeout);

        $caBundle = $this->resolveCaBundlePath();
        if ($caBundle !== null) {
            $request = $request->withOptions(['verify' => $caBundle]);
        }

        return $request;
    }

    private function resolveCaBundlePath(): ?string
    {
        if (filled(ini_get('curl.cainfo')) || filled(ini_get('openssl.cafile'))) {
            return null;
        }

        foreach (['CURL_CA_BUNDLE', 'SSL_CERT_FILE'] as $envKey) {
            $envPath = getenv($envKey);
            if (is_string($envPath) && $envPath !== '' && is_file($envPath)) {
                return $envPath;
            }
        }

        $defaultCert = openssl_get_cert_locations()['default_cert_file'] ?? '';
        if (filled($defaultCert) && is_file($defaultCert)) {
            return null;
        }

        foreach ([
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
            '/etc/ssl/cert.pem',
        ] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function resolveDesaName(): string
    {
        try {
            if (Schema::hasTable('pengaturan')) {
                $nama = trim((string) Pengaturan::getValue('nama_desa'));
                if ($nama !== '') {
                    return $nama;
                }
            }
        } catch (Throwable) {
            // Abaikan bila tabel pengaturan belum siap
        }

        return 'Desa';
    }

    /**
     * Cek kapabilitas attachment device Fonnte secara ringkas (non-blocking, cache 60 detik).
     *
     * @return array<string, mixed>|null
     */
    private function fetchFonnteDeviceCapability(string $token): ?array
    {
        if (blank($token)) {
            return null;
        }

        try {
            $cacheKey = 'wa_fonnte_device_cap_'.sha1($token);

            return Cache::remember($cacheKey, 60, function () use ($token): ?array {
                $res = $this->client(3, 6)
                    ->withHeaders(['Authorization' => $token])
                    ->acceptJson()
                    ->post('https://api.fonnte.com/device');

                $data = $res->json();

                return is_array($data) && ($data['status'] ?? false) === true ? $data : null;
            });
        } catch (Throwable) {
            return null;
        }
    }
}
