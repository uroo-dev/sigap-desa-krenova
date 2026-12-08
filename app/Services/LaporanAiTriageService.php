<?php

namespace App\Services;

use App\Enums\LaporanStatus;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\LaporanPendukung;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LaporanAiTriageService
{
    public const DEFAULT_RADIUS_METERS = 150;

    /**
     * Urutan bobot tingkat urgensi untuk perbandingan eskalasi.
     *
     * @var array<string, int>
     */
    private const URGENCY_RANK = [
        'rendah' => 1,
        'sedang' => 2,
        'tinggi' => 3,
        'darurat' => 4,
    ];

    /**
     * Normalisasi kata kunci/sinonim bahasa Indonesia untuk deteksi kemiripan topik laporan.
     *
     * @var array<string, string>
     */
    private const SYNONYMS = [
        'bolong' => 'lubang',
        'berlubang' => 'lubang',
        'retak' => 'rusak',
        'amblas' => 'rusak',
        'ambles' => 'rusak',
        'hancur' => 'rusak',
        'pecah' => 'rusak',
        'aspal' => 'jalan',
        'trotoar' => 'jalan',
        'gang' => 'jalan',
        'penerangan' => 'lampu',
        'pju' => 'lampu',
        'padam' => 'mati',
        'gelap' => 'mati',
        'selokan' => 'drainase',
        'got' => 'drainase',
        'saluran' => 'drainase',
        'parit' => 'drainase',
        'gorong' => 'drainase',
        'mampet' => 'tersumbat',
        'buntu' => 'tersumbat',
        'meluap' => 'banjir',
        'genangan' => 'banjir',
        'tergenang' => 'banjir',
        'tumpukan' => 'sampah',
        'bau' => 'sampah',
        'kotor' => 'sampah',
        'roboh' => 'tumbang',
        'ambruk' => 'tumbang',
    ];

    /**
     * @var list<string>
     */
    private const STOPWORDS = [
        'di', 'ke', 'dari', 'dan', 'atau', 'yang', 'ada', 'ini', 'itu', 'pada', 'untuk', 'dengan',
        'dekat', 'depan', 'sekitar', 'area', 'wilayah', 'desa', 'rt', 'rw', 'dusun', 'mohon',
        'segera', 'tolong', 'perlu', 'warga', 'sudah', 'sangat', 'banget', 'parah', 'sekali',
        'bagian', 'titik', 'lokasi', 'masalah', 'laporan', 'terjadi', 'kondisi', 'air', 'nya',
    ];

    public function __construct(
        private readonly SigapAssistantService $assistantService,
    ) {}

    /**
     * Proses analisa AI (foto + lokasi + deskripsi) serta penggabungan otomatis ke laporan serupa dalam radius.
     *
     * @param  array<string, mixed>  $validated
     * @param  list<string>  $fotoPaths
     * @return array{
     *     merged: bool,
     *     laporan: Laporan,
     *     distance_meters: int|null,
     *     triage: array{valid: bool, urgensi: string, skor: int, ringkasan: string, via: string}
     * }
     */
    public function processSubmission(User $user, array $validated, array $fotoPaths): array
    {
        $primaryFoto = $fotoPaths[0] ?? null;
        $triage = $this->analyzeIncoming($validated, $primaryFoto);

        $radiusMeters = max(30, (int) $this->safeSetting('laporan_radius_cluster_meter', (string) self::DEFAULT_RADIUS_METERS));
        $clusterMatch = $this->findMatchingActiveCluster($validated, $triage, $radiusMeters);

        if ($clusterMatch !== null) {
            return $this->mergeIntoCluster(
                $clusterMatch['laporan'],
                $user,
                $validated,
                $primaryFoto,
                $triage,
                $clusterMatch['distance_meters'],
                $clusterMatch['reason']
            );
        }

        $laporan = DB::transaction(function () use ($user, $validated, $primaryFoto, $fotoPaths, $triage): Laporan {
            $created = null;
            $lastNomor = '';

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $lastId = (int) Laporan::withTrashed()->lockForUpdate()->orderByDesc('id')->value('id');
                $seq = $lastId + 1 + $attempt;
                $suffix = $attempt > 0 ? '-'.Str::upper(Str::random(3)) : '';
                $lastNomor = 'LAP-'.now()->format('Ymd').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT).$suffix;

                try {
                    $created = Laporan::create([
                        'user_id' => $user->id,
                        'nomor_laporan' => $lastNomor,
                        'kategori_id' => (int) $validated['kategori_id'],
                        'rt_id' => (int) $validated['rt_id'],
                        'judul' => $validated['judul'],
                        'deskripsi' => $validated['deskripsi'],
                        'latitude' => (float) $validated['latitude'],
                        'longitude' => (float) $validated['longitude'],
                        'alamat_lokasi' => $validated['alamat_lokasi'] ?? null,
                        'foto' => $primaryFoto,
                        'status' => LaporanStatus::BARU->value,
                        'prioritas' => $this->mapUrgencyToPriority($triage['urgensi'], $triage['valid']),
                        'poin_laporan' => 1,
                        'ai_verified' => $triage['valid'],
                        'ai_urgensi' => $triage['urgensi'],
                        'ai_skor_urgensi' => $triage['skor'],
                        'ai_ringkasan' => $triage['ringkasan'],
                        'ai_analyzed_at' => now(),
                    ]);
                    break;
                } catch (QueryException $e) {
                    if ($attempt === 4 || ! in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                        throw $e;
                    }
                }
            }

            if ($created === null) {
                throw new \RuntimeException('Gagal membuat nomor laporan unik setelah beberapa percobaan.');
            }

            if (count($fotoPaths) > 1) {
                activity('laporan_lampiran')
                    ->performedOn($created)
                    ->causedBy($user)
                    ->withProperties(['foto_paths' => $fotoPaths])
                    ->log('Lampiran foto tambahan laporan warga.');
            }

            activity('laporan_ai')
                ->performedOn($created)
                ->causedBy($user)
                ->withProperties([
                    'via' => $triage['via'],
                    'valid' => $triage['valid'],
                    'urgensi' => $triage['urgensi'],
                    'skor' => $triage['skor'],
                ])
                ->log("Triase AI menilai laporan {$lastNomor} (urgensi: {$triage['urgensi']}, valid: ".($triage['valid'] ? 'ya' : 'tinjau').').');

            return $created;
        });

        return [
            'merged' => false,
            'laporan' => $laporan,
            'distance_meters' => null,
            'triage' => $triage,
        ];
    }

    /**
     * Analisa kelayakan & tingkat urgensi aduan berdasarkan foto unggahan, lokasi, kategori, dan deskripsi.
     *
     * @param  array<string, mixed>  $input
     * @return array{valid: bool, urgensi: string, skor: int, ringkasan: string, via: string}
     */
    public function analyzeIncoming(array $input, ?string $fotoPath): array
    {
        $kategoriNama = KategoriLaporan::whereKey((int) ($input['kategori_id'] ?? 0))->value('nama') ?? '-';
        $rtNama = Wilayah::whereKey((int) ($input['rt_id'] ?? 0))->value('nama') ?? '-';

        $aiConfig = $this->assistantService->resolveAiConfiguration();
        if ($aiConfig !== null) {
            $aiResult = $this->requestVisionOrTextTriage($aiConfig, $input, $kategoriNama, $rtNama, $fotoPath);
            if ($aiResult !== null) {
                return $aiResult;
            }
        }

        return $this->heuristicTriage($input, $kategoriNama, $rtNama, $fotoPath);
    }

    /**
     * Cari laporan aktif yang serupa secara semantik dan berada dalam radius geografis yang sesuai.
     *
     * @param  array<string, mixed>  $input
     * @param  array{valid: bool, urgensi: string, skor: int, ringkasan: string, via: string}  $triage
     * @return array{laporan: Laporan, distance_meters: int, reason: string}|null
     */
    public function findMatchingActiveCluster(
        array $input,
        array $triage,
        int $radiusMeters = self::DEFAULT_RADIUS_METERS
    ): ?array {
        $lat = (float) ($input['latitude'] ?? 0);
        $lng = (float) ($input['longitude'] ?? 0);
        if (! is_finite($lat) || ! is_finite($lng)) {
            return null;
        }

        $closedStatuses = [
            LaporanStatus::DITOLAK_RT->value,
            LaporanStatus::DITOLAK_KADES->value,
            LaporanStatus::SELESAI_RT->value,
            LaporanStatus::DIVALIDASI_KADES->value,
            LaporanStatus::ARSIP->value,
        ];

        // Bounding box kasar (~0.005 derajat ≈ 550m) agar query ringan sebelum hitung Haversine eksak.
        $degDelta = max(0.003, ($radiusMeters / 111000) * 1.6);

        $candidates = Laporan::query()
            ->with('kategori')
            ->whereNotIn('status', $closedStatuses)
            ->whereBetween('latitude', [$lat - $degDelta, $lat + $degDelta])
            ->whereBetween('longitude', [$lng - $degDelta, $lng + $degDelta])
            ->latest()
            ->take(20)
            ->get();

        $nearby = $candidates
            ->map(function (Laporan $candidate) use ($lat, $lng): array {
                $distance = $this->haversineMeters($lat, $lng, (float) $candidate->latitude, (float) $candidate->longitude);

                return [
                    'laporan' => $candidate,
                    'distance' => $distance,
                ];
            })
            ->filter(static fn (array $row): bool => $row['distance'] <= $radiusMeters)
            ->sortBy('distance')
            ->values();

        if ($nearby->isEmpty()) {
            return null;
        }

        $aiConfig = $this->assistantService->resolveAiConfiguration();
        $incomingKategori = KategoriLaporan::whereKey((int) ($input['kategori_id'] ?? 0))->value('nama') ?? '-';

        foreach ($nearby->take(5) as $row) {
            /** @var Laporan $candidate */
            $candidate = $row['laporan'];
            $distance = (int) round($row['distance']);

            if ($aiConfig !== null) {
                $aiMatch = $this->askAiSimilarity($aiConfig, $candidate, $input, $incomingKategori, $distance);
                if ($aiMatch !== null) {
                    if ($aiMatch['sama']) {
                        return [
                            'laporan' => $candidate,
                            'distance_meters' => $distance,
                            'reason' => $aiMatch['alasan'],
                        ];
                    }

                    continue;
                }
            }

            $heuristicMatch = $this->heuristicSimilarity($candidate, $input, $distance, $radiusMeters);
            if ($heuristicMatch !== null) {
                return [
                    'laporan' => $candidate,
                    'distance_meters' => $distance,
                    'reason' => $heuristicMatch,
                ];
            }
        }

        return null;
    }

    /**
     * Gabungkan laporan baru ke titik laporan aktif yang sama dan hitung poin pelapor unik.
     *
     * @param  array<string, mixed>  $validated
     * @param  array{valid: bool, urgensi: string, skor: int, ringkasan: string, via: string}  $triage
     * @return array{
     *     merged: bool,
     *     laporan: Laporan,
     *     distance_meters: int,
     *     triage: array{valid: bool, urgensi: string, skor: int, ringkasan: string, via: string}
     * }
     */
    public function mergeIntoCluster(
        Laporan $cluster,
        User $reporter,
        array $validated,
        ?string $primaryFoto,
        array $triage,
        int $distanceMeters,
        string $reason
    ): array {
        $updated = DB::transaction(function () use ($cluster, $reporter, $validated, $primaryFoto, $triage, $distanceMeters, $reason): Laporan {
            /** @var Laporan $locked */
            $locked = Laporan::query()->whereKey($cluster->id)->lockForUpdate()->firstOrFail();

            LaporanPendukung::create([
                'laporan_id' => $locked->id,
                'user_id' => $reporter->id,
                'judul' => $validated['judul'],
                'deskripsi' => $validated['deskripsi'],
                'latitude' => (float) $validated['latitude'],
                'longitude' => (float) $validated['longitude'],
                'alamat_lokasi' => $validated['alamat_lokasi'] ?? null,
                'foto' => $primaryFoto,
                'jarak_meter' => $distanceMeters,
                'catatan_ai' => $reason,
            ]);

            $uniqueReporters = count($locked->allReporterUserIds());

            $currentRank = self::URGENCY_RANK[(string) ($locked->ai_urgensi ?? $locked->prioritas ?? 'sedang')] ?? 2;
            $incomingRank = self::URGENCY_RANK[$triage['urgensi']] ?? 2;

            $newUrgensi = $incomingRank > $currentRank
                ? $triage['urgensi']
                : (string) ($locked->ai_urgensi ?? $triage['urgensi']);

            $newSkor = max((int) ($locked->ai_skor_urgensi ?? 0), $triage['skor']);
            // Banyak pelapor pada titik sama menaikkan urgensi penanganan lapangan.
            if ($uniqueReporters >= 3 && (self::URGENCY_RANK[$newUrgensi] ?? 2) < self::URGENCY_RANK['tinggi']) {
                $newUrgensi = 'tinggi';
                $newSkor = max($newSkor, 80);
            }

            $newPriority = $this->mapUrgencyToPriority($newUrgensi, $triage['valid'] || (bool) $locked->ai_verified);
            if ($uniqueReporters >= 3 && $newPriority === 'rendah') {
                $newPriority = 'sedang';
            }

            $locked->update([
                'poin_laporan' => max(1, $uniqueReporters),
                'ai_verified' => ($locked->ai_verified ?? false) || $triage['valid'],
                'ai_urgensi' => $newUrgensi,
                'ai_skor_urgensi' => $newSkor,
                'prioritas' => $newPriority,
                'ai_ringkasan' => $locked->ai_ringkasan ?: $triage['ringkasan'],
                'ai_analyzed_at' => now(),
            ]);

            activity('laporan_cluster')
                ->performedOn($locked)
                ->causedBy($reporter)
                ->withProperties([
                    'poin_laporan' => $locked->poin_laporan,
                    'jarak_meter' => $distanceMeters,
                    'alasan' => $reason,
                ])
                ->log("Laporan warga digabungkan ke {$locked->nomor_laporan} (total {$locked->poin_laporan} poin pelapor, jarak {$distanceMeters}m).");

            return $locked->fresh();
        });

        return [
            'merged' => true,
            'laporan' => $updated,
            'distance_meters' => $distanceMeters,
            'triage' => $triage,
        ];
    }

    /**
     * @param  array{provider: string, label: string, api_key: string, model: string, base_url: string, source: string}  $aiConfig
     * @param  array<string, mixed>  $input
     * @return array{valid: bool, urgensi: string, skor: int, ringkasan: string, via: string}|null
     */
    private function requestVisionOrTextTriage(
        array $aiConfig,
        array $input,
        string $kategoriNama,
        string $rtNama,
        ?string $fotoPath
    ): ?array {
        $prompt = "Evaluasi laporan masalah warga desa berikut.\n"
            ."Kategori: {$kategoriNama}\n"
            ."Wilayah: {$rtNama}\n"
            ."Koordinat: {$input['latitude']}, {$input['longitude']}\n"
            .'Alamat: '.($input['alamat_lokasi'] ?? '-')."\n"
            ."Judul: {$input['judul']}\n"
            ."Deskripsi: {$input['deskripsi']}\n\n"
            ."Jika ada foto terlampir, periksa kesesuaian visual foto dengan deskripsi dan tingkat bahaya/urgensi di lokasi.\n"
            .'Balas HANYA JSON valid tanpa markdown dengan format: '
            .'{"valid":true,"urgensi":"rendah|sedang|tinggi|darurat","skor_urgensi":0-100,"ringkasan":"1-2 kalimat singkat alasan validasi & urgensi"}';

        $imageDataUri = $this->encodePublicPhotoAsDataUri($fotoPath);

        $raw = $this->callJsonPrompt($aiConfig, $prompt, $imageDataUri);
        if ($raw === null && $imageDataUri !== null) {
            // Sebagian model gratis tidak mendukung input vision; ulangi text-only agar tetap terbaca LLM.
            $raw = $this->callJsonPrompt($aiConfig, $prompt, null);
        }

        if ($raw === null) {
            return null;
        }

        $parsed = $this->extractJsonObject($raw);
        if (! is_array($parsed) || ! array_key_exists('urgensi', $parsed)) {
            return null;
        }

        $urgensi = strtolower(trim((string) ($parsed['urgensi'] ?? 'sedang')));
        if (! array_key_exists($urgensi, self::URGENCY_RANK)) {
            $urgensi = 'sedang';
        }

        $skor = max(10, min(100, (int) ($parsed['skor_urgensi'] ?? match ($urgensi) {
            'darurat' => 95,
            'tinggi' => 80,
            'sedang' => 55,
            default => 30,
        })));

        $ringkasan = trim((string) ($parsed['ringkasan'] ?? ''));
        if ($ringkasan === '') {
            $ringkasan = 'Laporan teranalisa oleh AI dengan tingkat urgensi '.ucfirst($urgensi).'.';
        }

        return [
            'valid' => (bool) ($parsed['valid'] ?? true),
            'urgensi' => $urgensi,
            'skor' => $skor,
            'ringkasan' => Str::limit($ringkasan, 400),
            'via' => 'ai',
        ];
    }

    /**
     * @param  array{provider: string, label: string, api_key: string, model: string, base_url: string, source: string}  $aiConfig
     * @param  array<string, mixed>  $incoming
     * @return array{sama: bool, alasan: string}|null
     */
    private function askAiSimilarity(
        array $aiConfig,
        Laporan $existing,
        array $incoming,
        string $incomingKategori,
        int $distanceMeters
    ): ?array {
        $existingKategori = $existing->kategori?->nama ?? '-';
        $prompt = "Tentukan apakah dua laporan warga berikut merujuk pada MASALAH YANG SAMA di lokasi berdekatan ({$distanceMeters} meter), walaupun judul atau kata-katanya berbeda.\n\n"
            ."LAPORAN EKSISTING ({$existing->nomor_laporan}):\n"
            ."Kategori: {$existingKategori}\n"
            ."Judul: {$existing->judul}\n"
            ."Deskripsi: {$existing->deskripsi}\n"
            .'Alamat: '.($existing->alamat_lokasi ?? '-')."\n\n"
            ."LAPORAN BARU MASUK:\n"
            ."Kategori: {$incomingKategori}\n"
            ."Judul: {$incoming['judul']}\n"
            ."Deskripsi: {$incoming['deskripsi']}\n"
            .'Alamat: '.($incoming['alamat_lokasi'] ?? '-')."\n\n"
            .'Balas HANYA JSON valid: {"sama":true|false,"alasan":"1 kalimat singkat"}';

        $raw = $this->callJsonPrompt($aiConfig, $prompt, null);
        if ($raw === null) {
            return null;
        }

        $parsed = $this->extractJsonObject($raw);
        if (! is_array($parsed) || ! array_key_exists('sama', $parsed)) {
            return null;
        }

        return [
            'sama' => (bool) $parsed['sama'],
            'alasan' => Str::limit(trim((string) ($parsed['alasan'] ?? 'Laporan serupa terdeteksi pada lokasi berdekatan.')), 240),
        ];
    }

    /**
     * @param  array{provider: string, label: string, api_key: string, model: string, base_url: string, source: string}  $aiConfig
     */
    private function callJsonPrompt(array $aiConfig, string $prompt, ?string $imageDataUri): ?string
    {
        $system = 'Anda adalah modul AI Verifikator & Triase Laporan Warga SIGAP Desa. Jawab ringkas HANYA dengan JSON murni yang valid.';
        $verifyOpt = $this->assistantService->resolveCaVerifyOption();

        try {
            if ($aiConfig['provider'] === 'gemini') {
                $parts = [['text' => $prompt]];
                if ($imageDataUri !== null && preg_match('/^data:([^;]+);base64,(.+)$/', $imageDataUri, $m) === 1) {
                    $parts[] = [
                        'inlineData' => [
                            'mimeType' => $m[1],
                            'data' => $m[2],
                        ],
                    ];
                }

                $endpoint = "{$aiConfig['base_url']}/models/{$aiConfig['model']}:generateContent?key={$aiConfig['api_key']}";
                $response = Http::withOptions(['verify' => $verifyOpt])
                    ->connectTimeout(4)
                    ->timeout(12)
                    ->post($endpoint, [
                        'system_instruction' => ['parts' => [['text' => $system]]],
                        'contents' => [['role' => 'user', 'parts' => $parts]],
                        'generationConfig' => [
                            'temperature' => 0.15,
                            'maxOutputTokens' => 260,
                        ],
                    ]);

                if (! $response->successful()) {
                    return null;
                }

                $text = $response->json('candidates.0.content.parts.0.text');

                return is_string($text) && trim($text) !== '' ? trim($text) : null;
            }

            $userContent = $imageDataUri !== null
                ? [
                    ['type' => 'text', 'text' => $prompt],
                    ['type' => 'image_url', 'image_url' => ['url' => $imageDataUri]],
                ]
                : $prompt;

            $endpoint = str_ends_with($aiConfig['base_url'], '/chat/completions')
                ? $aiConfig['base_url']
                : "{$aiConfig['base_url']}/chat/completions";

            $headers = [];
            if ($aiConfig['provider'] === 'openrouter') {
                $headers['HTTP-Referer'] = (string) config('app.url', 'http://localhost');
                $headers['X-Title'] = 'SIGAP Desa';
            }

            $response = Http::withOptions(['verify' => $verifyOpt])
                ->connectTimeout(4)
                ->timeout(12)
                ->withToken($aiConfig['api_key'])
                ->withHeaders($headers)
                ->acceptJson()
                ->post($endpoint, [
                    'model' => $aiConfig['model'],
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $userContent],
                    ],
                    'temperature' => 0.15,
                    'max_tokens' => 260,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $text = $response->json('choices.0.message.content');

            return is_string($text) && trim($text) !== '' ? trim($text) : null;
        } catch (\Throwable $e) {
            Log::warning('LaporanAiTriageService call error', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Analisa deterministik lokal (fallback saat API AI tidak tersedia atau offline).
     *
     * @param  array<string, mixed>  $input
     * @return array{valid: bool, urgensi: string, skor: int, ringkasan: string, via: string}
     */
    private function heuristicTriage(array $input, string $kategoriNama, string $rtNama, ?string $fotoPath): array
    {
        $hasFoto = filled($fotoPath) && Storage::disk('public')->exists($fotoPath);
        $text = Str::lower(trim(($input['judul'] ?? '').' '.($input['deskripsi'] ?? '').' '.$kategoriNama));
        $descLength = mb_strlen(trim((string) ($input['deskripsi'] ?? '')));

        $valid = $hasFoto && $descLength >= 10 && isset($input['latitude'], $input['longitude']);

        $urgensi = 'sedang';
        $skor = 55;

        if (preg_match('/\b(darurat|banjir bandang|longsor|jembatan putus|kebakaran|tiang roboh|kabel listrik putus|tersengat|ambruk|gawat)\b/u', $text) === 1) {
            $urgensi = 'darurat';
            $skor = 94;
        } elseif (preg_match('/\b(banjir|tumbang|roboh|ambles|amblas|pipa bocor|membahayakan|kecelakaan|lubang dalam|rusak berat|listrik|kabel|terputus)\b/u', $text) === 1) {
            $urgensi = 'tinggi';
            $skor = 82;
        } elseif (preg_match('/\b(mati|padam|tersumbat|mampet|berlubang|bolong|rusak|bau|menumpuk|tergenang)\b/u', $text) === 1) {
            $urgensi = 'sedang';
            $skor = 60;
        } elseif (preg_match('/\b(usulan|saran|pengecatan|rapikan|ringan|kecil)\b/u', $text) === 1) {
            $urgensi = 'rendah';
            $skor = 32;
        }

        if (! $valid) {
            $urgensi = 'rendah';
            $skor = min($skor, 35);
        }

        $statusFoto = $hasFoto ? 'Foto bukti & titik koordinat GPS lengkap' : 'Foto bukti belum terbaca jelas di penyimpanan';
        $ringkasan = "{$statusFoto} untuk kategori {$kategoriNama} di {$rtNama}. Tingkat urgensi otomatis dinilai ".ucfirst($urgensi)." (skor {$skor}/100).";

        return [
            'valid' => $valid,
            'urgensi' => $urgensi,
            'skor' => $skor,
            'ringkasan' => $ringkasan,
            'via' => 'heuristik',
        ];
    }

    /**
     * Cek kemiripan semantik & kategori dalam radius ketika API AI tidak digunakan.
     *
     * @param  array<string, mixed>  $incoming
     */
    private function heuristicSimilarity(Laporan $existing, array $incoming, int $distanceMeters, int $radiusMeters): ?string
    {
        $sameCategory = (int) $existing->kategori_id === (int) ($incoming['kategori_id'] ?? 0);
        $tokensA = $this->normalizeTokens(($existing->judul ?? '').' '.($existing->deskripsi ?? ''));
        $tokensB = $this->normalizeTokens(($incoming['judul'] ?? '').' '.($incoming['deskripsi'] ?? ''));

        $overlap = array_values(array_intersect($tokensA, $tokensB));
        $unionCount = count(array_unique(array_merge($tokensA, $tokensB)));
        $jaccard = $unionCount > 0 ? count($overlap) / $unionCount : 0.0;

        if ($sameCategory && $distanceMeters <= min(80, $radiusMeters)) {
            return "Kategori sama ({$existing->kategori?->nama}) dalam radius {$distanceMeters} meter.";
        }

        if ($sameCategory && (count($overlap) >= 1 || $jaccard >= 0.15)) {
            return "Kategori & konteks laporan serupa dalam radius {$distanceMeters} meter (".implode(', ', array_slice($overlap, 0, 3)).').';
        }

        if (count($overlap) >= 2 || $jaccard >= 0.28) {
            return "Pokok masalah serupa terdeteksi dalam radius {$distanceMeters} meter (".implode(', ', array_slice($overlap, 0, 3)).').';
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function normalizeTokens(string $text): array
    {
        $clean = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', Str::lower($text)) ?? '';
        $words = preg_split('/\s+/', trim($clean)) ?: [];
        $tokens = [];

        foreach ($words as $word) {
            if (mb_strlen($word) < 3 || in_array($word, self::STOPWORDS, true)) {
                continue;
            }
            $normalized = self::SYNONYMS[$word] ?? $word;
            if (! in_array($normalized, self::STOPWORDS, true)) {
                $tokens[$normalized] = $normalized;
            }
        }

        return array_values($tokens);
    }

    private function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return $earthRadius * $c;
    }

    private function mapUrgencyToPriority(string $urgensi, bool $valid): string
    {
        if (! $valid) {
            return 'rendah';
        }

        return match ($urgensi) {
            'darurat', 'tinggi' => 'tinggi',
            'rendah' => 'rendah',
            default => 'sedang',
        };
    }

    private function encodePublicPhotoAsDataUri(?string $fotoPath): ?string
    {
        if (! filled($fotoPath) || ! Storage::disk('public')->exists($fotoPath)) {
            return null;
        }

        try {
            $bytes = Storage::disk('public')->get($fotoPath);
            if (! is_string($bytes) || $bytes === '' || strlen($bytes) > 3_145_728) {
                return null;
            }

            $mime = Storage::disk('public')->mimeType($fotoPath) ?: 'image/jpeg';
            if (! str_starts_with((string) $mime, 'image/')) {
                return null;
            }

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractJsonObject(string $raw): ?array
    {
        if (preg_match('/\{[\s\S]*\}/', $raw, $m) !== 1) {
            return null;
        }

        $decoded = json_decode($m[0], true);

        return is_array($decoded) ? $decoded : null;
    }

    private function safeSetting(string $key, string $default): string
    {
        try {
            return (string) pengaturan($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }
}
