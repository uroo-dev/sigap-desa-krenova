<?php

namespace App\Services;

use App\Enums\LaporanStatus;
use App\Enums\RoleName;
use App\Enums\SuratStatus;
use App\Models\Berita;
use App\Models\FasilitasDesa;
use App\Models\JenisSurat;
use App\Models\KategoriLaporan;
use App\Models\Laporan;
use App\Models\PotensiDesa;
use App\Models\Surat;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SigapAssistantService
{
    /**
     * Proses pertanyaan pengguna dengan batas peran ketat dan perlindungan data pribadi.
     *
     * @return array{
     *     answer: string,
     *     role_label: string,
     *     blocked: bool,
     *     actions: array<int, array{label: string, url: string, variant?: string}>,
     *     guide: array<string, mixed>|null
     * }
     */
    public function respond(User $user, string $rawMessage): array
    {
        $message = trim($rawMessage);
        $role = $this->resolvePrimaryRole($user);
        $roleLabel = $this->roleLabel($user, $role);

        // 1. Firewall Keamanan & Privasi Data Pribadi (berlaku untuk semua role)
        if ($privacyBlock = $this->checkPrivacyViolation($message, $role)) {
            return $this->finalize($privacyBlock, $roleLabel, true);
        }

        // 2. Cek batas lintas-role
        if ($boundaryBlock = $this->checkRoleBoundaryViolation($message, $role, $roleLabel)) {
            return $this->finalize($boundaryBlock, $roleLabel, true);
        }

        // 3. Bangun respons berbasis data resmi sesuai peran + panduan interaktif step-by-step
        $result = match ($role) {
            RoleName::MASYARAKAT->value => $this->handleMasyarakat($user, $message),
            RoleName::KETUA_RT->value => $this->handleKetuaRt($user, $message),
            RoleName::KEPALA_DESA->value => $this->handleKepalaDesa($message),
            RoleName::ADMIN->value => $this->handleAdmin($message),
            default => [
                'answer' => 'Akun Anda belum memiliki peran aktif yang terhubung. Hubungi Admin desa untuk pemeriksaan hak akses.',
                'actions' => [],
                'guide' => null,
            ],
        };

        // 4. Opsional: haluskan jawaban dengan LLM eksternal jika key dikonfigurasi,
        // hanya memakai konteks agregat bebas-PII yang sudah disaring.
        if (blank($result['guide']) && ! empty($result['llm_context'])) {
            $llmAnswer = $this->tryLlmPolish($message, $roleLabel, $result['llm_context'], $result['answer']);
            if (filled($llmAnswer)) {
                $result['answer'] = $llmAnswer;
            }
        }

        return $this->finalize($result, $roleLabel, false);
    }

    private function resolvePrimaryRole(User $user): string
    {
        foreach ([
            RoleName::ADMIN->value,
            RoleName::KEPALA_DESA->value,
            RoleName::KETUA_RT->value,
            RoleName::MASYARAKAT->value,
        ] as $roleName) {
            if ($user->hasRole($roleName)) {
                return $roleName;
            }
        }

        return RoleName::MASYARAKAT->value;
    }

    private function roleLabel(User $user, string $role): string
    {
        return match ($role) {
            RoleName::ADMIN->value => 'Administrator',
            RoleName::KEPALA_DESA->value => 'Kepala Desa',
            RoleName::KETUA_RT->value => 'Ketua ' . ($user->wilayah?->nama ?? 'RT'),
            RoleName::MASYARAKAT->value => 'Masyarakat',
            default => 'Pengguna',
        };
    }

    /**
     * @return array{answer: string, actions: array<int, array{label: string, url: string, variant?: string}>, guide: array<string, mixed>|null}|null
     */
    private function checkPrivacyViolation(string $message, string $role): ?array
    {
        $lower = Str::lower($message);

        // Blokir mutlak permintaan kata sandi / kredensial / hash / token untuk SEMUA role
        if (preg_match('/\b(password|kata sandi|sandi|passcode|hash|remember_token|api[_\s]?key|secret|fcm[_\s]?token|\.env|kredensial)\b/i', $lower)) {
            $actions = [];
            if ($this->mentionsSelf($lower)) {
                $profileUrl = $this->profileUrlForRole($role);
                $actions[] = [
                    'label' => 'Buka Keamanan Akun Saya',
                    'url' => $profileUrl,
                    'variant' => 'primary',
                ];

                return [
                    'answer' => "Demi keamanan akun, sistem tidak pernah menampilkan atau membagikan kata sandi siapa pun (termasuk kata sandi Anda sendiri).\n\nJika ingin mengganti kata sandi akun Anda, klik tombol di bawah untuk langsung menuju menu Keamanan.",
                    'actions' => $actions,
                    'guide' => null,
                ];
            }

            return [
                'answer' => 'Maaf, permintaan ditolak. Data kata sandi, token keamanan, maupun kredensial akun pengguna bersifat rahasia dan tidak dapat diakses atau dibagikan oleh Asisten SIGAP.',
                'actions' => [],
                'guide' => null,
            ];
        }

        // Blokir akses NIK / No KK / Kontak Pribadi orang lain (atau warga lewat chat)
        if (preg_match('/\b(nik|no[\.\s]?kk|nomor[\s]+kk|kartu keluarga|nomor induk|ktp|no[\.\s]?hp|telepon|whatsapp|email)\b/i', $lower)) {
            if ($this->mentionsSelf($lower) && $role === RoleName::MASYARAKAT->value) {
                return [
                    'answer' => "Untuk menjaga kerahasiaan data kependudukan, NIK tidak ditampilkan di jendela percakapan.\n\nAnda dapat melihat atau memperbarui NIK milik Anda sendiri langsung di halaman **Profil Saya**.",
                    'actions' => [
                        ['label' => 'Buka Profil Saya', 'url' => route('masyarakat.profil.index'), 'variant' => 'primary'],
                    ],
                    'guide' => null,
                ];
            }

            if ($role === RoleName::ADMIN->value) {
                return [
                    'answer' => 'Demi mencegah kebocoran data pribadi di riwayat obrolan, Asisten AI tidak menampilkan NIK, nomor KK, maupun kontak pribadi warga secara langsung di chat. Silakan kelola data kependudukan melalui menu resmi Admin yang tercatat pada log audit.',
                    'actions' => [
                        ['label' => 'Buka Data Warga (Admin)', 'url' => route('admin.masyarakat.warga.index'), 'variant' => 'primary'],
                    ],
                    'guide' => null,
                ];
            }

            return [
                'answer' => 'Maaf, permintaan ditolak. Asisten SIGAP melindungi privasi warga dan tidak diperbolehkan menampilkan NIK, nomor KK, nomor HP, atau email milik pengguna lain.',
                'actions' => [],
                'guide' => null,
            ];
        }

        return null;
    }

    /**
     * @return array{answer: string, actions: array<int, array{label: string, url: string, variant?: string}>, guide: array<string, mixed>|null}|null
     */
    private function checkRoleBoundaryViolation(string $message, string $role, string $roleLabel): ?array
    {
        $lower = Str::lower($message);

        if ($role === RoleName::MASYARAKAT->value) {
            if (preg_match('/\b(backup|restore|database|role matrix|hak akses|log aktivitas|pengaturan desa|daftar semua warga|data penduduk seluruh|laporan warga lain|semua pengguna)\b/i', $lower)) {
                return [
                    'answer' => "Maaf, akses Anda berada pada mode **{$roleLabel}**. Anda hanya dapat mengakses informasi umum desa, laporan milik Anda sendiri, serta pengajuan surat milik Anda sendiri.",
                    'actions' => [
                        ['label' => 'Laporan Saya', 'url' => route('masyarakat.laporan-saya.index'), 'variant' => 'outline'],
                        ['label' => 'Pengajuan Surat', 'url' => route('masyarakat.pengajuan.index'), 'variant' => 'outline'],
                    ],
                    'guide' => null,
                ];
            }
        }

        if ($role === RoleName::KETUA_RT->value) {
            if (preg_match('/\b(rt lain|rt sebelah|rt\s*0?[2-9]|seluruh desa|semua rt|backup database|role matrix|hapus user|pengaturan desa|terbitkan surat)\b/i', $lower)) {
                return [
                    'answer' => "Maaf, akses Anda dibatasi pada wewenang **{$roleLabel}**. Anda hanya dapat mengelola laporan, pengantar surat, dan data wilayah pada RT Anda sendiri, serta tidak dapat mengakses data RT lain maupun menu administrator.",
                    'actions' => [
                        ['label' => 'Dashboard RT Saya', 'url' => route('rt.dashboard'), 'variant' => 'primary'],
                    ],
                    'guide' => null,
                ];
            }
        }

        if ($role === RoleName::KEPALA_DESA->value) {
            if (preg_match('/\b(backup database|role matrix|ubah role|hapus akun|pengaturan sistem|tambah admin)\b/i', $lower)) {
                return [
                    'answer' => "Maaf, menu konfigurasi sistem, role matrix, dan backup database merupakan wewenang khusus **Administrator**, bukan menu **{$roleLabel}**.",
                    'actions' => [
                        ['label' => 'Dashboard Kepala Desa', 'url' => route('kades.dashboard'), 'variant' => 'primary'],
                    ],
                    'guide' => null,
                ];
            }
        }

        return null;
    }

    private function handleMasyarakat(User $user, string $message): array
    {
        $lower = Str::lower($message);

        // 1. Panduan step-by-step membuat laporan (diarahkan langsung ke form & sorotan per kolom)
        if (preg_match('/(buat|lapor|laporkan|kirim|cara).*(laporan|aduan|masalah|keluhan)|step.*laporan|pandu.*laporan/i', $lower)) {
            $kategoriNames = KategoriLaporan::query()->orderBy('nama')->pluck('nama')->take(6)->implode(', ');

            return [
                'answer' => "Saya siap memandu Anda membuat laporan masalah secara langsung langkah demi langkah:\n"
                    . "1. **Tulis Judul Singkat** (contoh: *Jalan berlubang depan Balai RT*)\n"
                    . "2. **Pilih Kategori Masalah** ({$kategoriNames})\n"
                    . "3. **Isi Deskripsi & Patokan** agar petugas RT cepat menemukan lokasi\n"
                    . "4. **Unggah Foto Bukti** dari Galeri atau Kamera\n"
                    . "5. **Tandai Lokasi Peta** (klik **GPS Saya** atau ketuk titik peta), pilih **RT Tujuan**, lalu **Kirim Laporan**\n\n"
                    . 'Klik tombol **Mulai Panduan di Formulir** di bawah agar saya arahkan langsung ke setiap bagian pada halaman pembuatan laporan.',
                'actions' => [
                    [
                        'label' => 'Mulai Panduan di Formulir',
                        'url' => route('masyarakat.laporan.create'),
                        'variant' => 'primary',
                    ],
                    [
                        'label' => 'Lihat Peta Laporan Desa',
                        'url' => route('masyarakat.peta.index'),
                        'variant' => 'outline',
                    ],
                ],
                'guide' => [
                    'key' => 'masyarakat-buat-laporan',
                    'title' => 'Panduan Buat Laporan Masalah',
                    'target_url' => route('masyarakat.laporan.create'),
                    'steps' => [
                        [
                            'selector' => '#judul',
                            'title' => '1. Tulis Judul Laporan',
                            'description' => 'Isi ringkasan singkat masalah di kolom Judul (maksimal 100 huruf).',
                        ],
                        [
                            'selector' => '#kategori_id',
                            'title' => '2. Pilih Kategori Masalah',
                            'description' => 'Pilih jenis kategori yang paling sesuai, misalnya Jalan Rusak, Lampu Jalan, atau Drainase.',
                        ],
                        [
                            'selector' => '#deskripsi',
                            'title' => '3. Jelaskan Kondisi Kejadian',
                            'description' => 'Ceritakan kondisi detail serta patokan sekitar agar petugas RT mudah memverifikasi.',
                        ],
                        [
                            'selector' => '#section-foto',
                            'title' => '4. Tambahkan Foto Bukti',
                            'description' => 'Unggah foto dari Galeri HP atau ambil langsung lewat tombol Kamera.',
                        ],
                        [
                            'selector' => '#sigap-btn-gps',
                            'title' => '5. Tandai Lokasi di Peta',
                            'description' => 'Tekan "GPS Saya" atau ketuk titik pada peta untuk menandai lokasi kejadian.',
                        ],
                        [
                            'selector' => '#submitBtn',
                            'title' => '6. Pilih RT & Kirim Laporan',
                            'description' => 'Pastikan Wilayah RT Tujuan benar, lalu tekan "Kirim Laporan".',
                        ],
                    ],
                ],
            ];
        }

        // 2. Panduan pengajuan surat & syarat surat
        if (preg_match('/\b(surat|sktm|domisili|usaha|pengantar|ajukan)\b/i', $lower)) {
            $jenisAktif = JenisSurat::query()->where('is_active', true)->orderBy('nama')->get(['nama', 'persyaratan']);
            $daftarSurat = $jenisAktif->take(6)->map(function (JenisSurat $jenis): string {
                $syaratCount = is_array($jenis->persyaratan) ? count($jenis->persyaratan) : 0;

                return "- **{$jenis->nama}**" . ($syaratCount > 0 ? " ({$syaratCount} syarat berkas)" : '');
            })->implode("\n");

            $suratSaya = Surat::query()->where('user_id', $user->id)->count();

            return [
                'answer' => "Layanan surat digital yang tersedia saat ini:\n" . ($daftarSurat ?: '- Hubungi admin desa untuk daftar jenis surat aktif.') . "\n\n"
                    . "Saat ini Anda memiliki **{$suratSaya} riwayat pengajuan surat**. Prosesnya: pilih jenis surat → lengkapi formulir & unggah syarat → verifikasi Ketua RT → persetujuan & TTD Kepala Desa → unduh PDF resmi.",
                'actions' => [
                    ['label' => 'Ajukan Surat Baru', 'url' => route('masyarakat.surat.index'), 'variant' => 'primary'],
                    ['label' => 'Pantau Pengajuan Saya', 'url' => route('masyarakat.pengajuan.index'), 'variant' => 'outline'],
                ],
                'guide' => [
                    'key' => 'masyarakat-ajukan-surat',
                    'title' => 'Panduan Ajukan Surat Warga',
                    'target_url' => route('masyarakat.surat.index'),
                    'steps' => [
                        [
                            'selector' => 'main',
                            'title' => '1. Pilih Jenis Surat',
                            'description' => 'Pilih jenis surat yang Anda butuhkan dari katalog layanan surat digital.',
                        ],
                    ],
                ],
            ];
        }

        // 3. Status laporan & aktivitas milik sendiri
        if (preg_match('/(status|progres|cek|lihat).*(saya|laporan|milikku)|laporan saya/i', $lower)) {
            $total = Laporan::query()->where('user_id', $user->id)->count();
            $selesai = Laporan::query()->where('user_id', $user->id)->whereIn('status', [LaporanStatus::SELESAI_RT->value, LaporanStatus::DIVALIDASI_KADES->value])->count();
            $proses = Laporan::query()->where('user_id', $user->id)->whereIn('status', [LaporanStatus::BARU->value, LaporanStatus::DIVERIFIKASI_RT->value, LaporanStatus::DALAM_PROSES->value, LaporanStatus::DIAJUKAN_KE_KADES->value, LaporanStatus::DIINSTRUKSIKAN->value])->count();

            return [
                'answer' => "Ringkasan laporan milik Anda saat ini:\n"
                    . "- Total laporan dikirim: **{$total}**\n"
                    . "- Sedang diproses/ditinjau: **{$proses}**\n"
                    . "- Selesai / divalidasi: **{$selesai}**\n\n"
                    . 'Klik tombol di bawah untuk membuka detail perkembangan setiap laporan Anda.',
                'actions' => [
                    ['label' => 'Buka Daftar Laporan Saya', 'url' => route('masyarakat.laporan-saya.index'), 'variant' => 'primary'],
                ],
                'guide' => null,
            ];
        }

        // 4. Pertanyaan seputar Data Desa (publik/resmi)
        return $this->villageOverviewResponse($message, [
            ['label' => 'Pandu Buat Laporan', 'url' => route('masyarakat.laporan.create'), 'variant' => 'primary'],
            ['label' => 'Layanan Surat', 'url' => route('masyarakat.surat.index'), 'variant' => 'outline'],
            ['label' => 'Peta Laporan Desa', 'url' => route('masyarakat.peta.index'), 'variant' => 'outline'],
        ]);
    }

    private function handleKetuaRt(User $user, string $message): array
    {
        $lower = Str::lower($message);
        $rtId = $user->rt_id;
        $rtNama = $user->wilayah?->nama ?? 'RT Anda';

        if (! $rtId) {
            return [
                'answer' => 'Akun Ketua RT Anda belum ditautkan ke wilayah RT tertentu. Silakan hubungi Administrator desa.',
                'actions' => [],
                'guide' => null,
            ];
        }

        // Panduan verifikasi laporan RT
        if (preg_match('/(cara|pandu|step|verifikasi|proses).*(laporan|aduan)/i', $lower)) {
            return [
                'answer' => "Berikut langkah verifikasi laporan warga untuk **{$rtNama}**:\n"
                    . "1. Buka daftar **Laporan Wilayah RT** dengan status *Baru*\n"
                    . "2. Klik **Proses** pada laporan yang ingin diperiksa\n"
                    . "3. Di halaman detail, pilih **Setujui** (lalu tentukan jalur *Tangani Mandiri RT* atau *Ajukan ke Kepala Desa* beserta foto lapangan) atau **Tolak** jika tidak valid.\n\n"
                    . 'Klik tombol di bawah agar saya arahkan ke daftar Laporan RT.',
                'actions' => [
                    ['label' => 'Buka Laporan RT', 'url' => route('rt.laporan.index'), 'variant' => 'primary'],
                ],
                'guide' => [
                    'key' => 'rt-verifikasi-laporan',
                    'title' => "Panduan Verifikasi Laporan {$rtNama}",
                    'target_url' => route('rt.laporan.index'),
                    'steps' => [
                        [
                            'selector' => 'select[aria-label="Pilih status laporan"]',
                            'title' => '1. Pilih Status Baru',
                            'description' => 'Filter status "Baru" untuk melihat aduan yang menunggu pemeriksaan awal RT.',
                        ],
                        [
                            'selector' => 'main',
                            'title' => '2. Buka Laporan & Putuskan',
                            'description' => 'Klik Proses / Detail pada laporan, cek titik peta lokasi, lalu pilih Setujui atau Tolak.',
                        ],
                    ],
                ],
            ];
        }

        // Panduan periksa pengantar surat RT
        if (preg_match('/(cara|pandu|periksa|setujui).*(surat|pengantar)/i', $lower)) {
            return [
                'answer' => "Cara memeriksa pengantar surat warga di **{$rtNama}**:\n"
                    . "1. Buka menu **Pengantar Surat Warga RT**\n"
                    . "2. Klik tombol **Periksa** pada pengajuan berstatus *Menunggu*\n"
                    . "3. Cek data pemohon, lampiran berkas, dan **Pratinjau PDF**\n"
                    . "4. Pilih **Setujui & Kirim ke Kepala Desa** atau **Tolak** jika syarat belum lengkap.",
                'actions' => [
                    ['label' => 'Buka Pengantar Surat RT', 'url' => route('rt.surat.index'), 'variant' => 'primary'],
                ],
                'guide' => [
                    'key' => 'rt-periksa-surat',
                    'title' => "Panduan Periksa Pengantar Surat {$rtNama}",
                    'target_url' => route('rt.surat.index'),
                    'steps' => [
                        [
                            'selector' => 'select[aria-label="Pilih status pengantar surat"]',
                            'title' => '1. Filter Pengajuan Menunggu',
                            'description' => 'Pastikan status menampilkan "Menunggu" lalu klik Periksa pada pengajuan warga.',
                        ],
                    ],
                ],
            ];
        }

        // Statistik khusus RT sendiri (agregat bebas-PII)
        if (preg_match('/(antrean|ringkasan|data|jumlah|laporan|surat|warga|penduduk|rt saya)/i', $lower)) {
            $baruCount = Laporan::where('rt_id', $rtId)->where('status', LaporanStatus::BARU->value)->count();
            $prosesCount = Laporan::where('rt_id', $rtId)->whereIn('status', [LaporanStatus::DIVERIFIKASI_RT->value, LaporanStatus::DALAM_PROSES->value, LaporanStatus::DIINSTRUKSIKAN->value])->count();
            $tinjauCount = Laporan::where('rt_id', $rtId)->where('status', LaporanStatus::DITINJAU_ULANG->value)->count();
            $suratPending = Surat::where('rt_id', $rtId)->where('status', SuratStatus::DIAJUKAN->value)->count();
            $wargaAktif = Warga::where('rt_id', $rtId)->where('status_kependudukan', 'aktif')->count();

            return [
                'answer' => "Ringkasan data **{$rtNama}** saat ini:\n"
                    . "- Laporan baru menunggu verifikasi: **{$baruCount}**\n"
                    . "- Laporan dalam proses RT: **{$prosesCount}**\n"
                    . "- Permohonan peninjauan ulang: **{$tinjauCount}**\n"
                    . "- Pengantar surat menunggu persetujuan RT: **{$suratPending}**\n"
                    . "- Total penduduk aktif di {$rtNama}: **{$wargaAktif} warga**\n\n"
                    . '*(Sesuai aturan privasi, data NIK & kontak pribadi tidak ditampilkan melalui asisten chat.)*',
                'actions' => [
                    ['label' => 'Laporan RT', 'url' => route('rt.laporan.index'), 'variant' => 'primary'],
                    ['label' => 'Pengantar Surat', 'url' => route('rt.surat.index'), 'variant' => 'outline'],
                    ['label' => 'Data Warga RT', 'url' => route('rt.warga.index'), 'variant' => 'outline'],
                ],
                'guide' => null,
            ];
        }

        return $this->villageOverviewResponse($message, [
            ['label' => 'Dashboard RT', 'url' => route('rt.dashboard'), 'variant' => 'primary'],
            ['label' => 'Verifikasi Laporan', 'url' => route('rt.laporan.index'), 'variant' => 'outline'],
            ['label' => 'Pengantar Surat', 'url' => route('rt.surat.index'), 'variant' => 'outline'],
        ]);
    }

    private function handleKepalaDesa(string $message): array
    {
        $lower = Str::lower($message);

        if (preg_match('/(cara|pandu|terbit|tanda tangan|ttd).*(surat|pdf)/i', $lower)) {
            return [
                'answer' => "Langkah menyetujui & menerbitkan surat resmi Kepala Desa:\n"
                    . "1. Pastikan spesimen TTD digital Anda sudah tersimpan di menu **Profil → Tanda Tangan**\n"
                    . "2. Buka menu **Persetujuan Surat**, pilih surat berstatus *Menunggu Kades*\n"
                    . "3. Cek **Pratinjau Dokumen PDF** di sisi kanan, lalu klik **Setujui Pengajuan Surat**\n"
                    . '4. Klik **Terbitkan Surat (PDF + TTD + QR)** untuk mengesahkan dokumen resmi.',
                'actions' => [
                    ['label' => 'Buka Persetujuan Surat', 'url' => route('kades.surat.index'), 'variant' => 'primary'],
                    ['label' => 'Cek TTD di Profil', 'url' => route('kades.profil.edit', ['tab' => 'ttd']), 'variant' => 'outline'],
                ],
                'guide' => [
                    'key' => 'kades-terbitkan-surat',
                    'title' => 'Panduan Persetujuan & Penerbitan Surat',
                    'target_url' => route('kades.surat.index'),
                    'steps' => [
                        [
                            'selector' => 'main',
                            'title' => '1. Pilih Surat Menunggu Persetujuan',
                            'description' => 'Klik tombol Detail pada pengajuan surat yang sudah disetujui Ketua RT.',
                        ],
                    ],
                ],
            ];
        }

        if (preg_match('/(ringkasan|antrean|data|statistik|penduduk|laporan|surat|desa)/i', $lower)) {
            $pendudukAktif = Warga::aktif()->count();
            $laki = Warga::aktif()->where('jenis_kelamin', 'L')->count();
            $perempuan = Warga::aktif()->where('jenis_kelamin', 'P')->count();
            $laporanKades = Laporan::where('status', LaporanStatus::DIAJUKAN_KE_KADES->value)->count();
            $laporanValidasi = Laporan::where('status', LaporanStatus::SELESAI_RT->value)->count();
            $suratMenunggu = Surat::where('status', SuratStatus::MENUNGGU_KADES->value)->count();
            $peninjauan = Laporan::where('status', LaporanStatus::DITINJAU_ULANG->value)->count();

            return [
                'answer' => 'Ringkasan data desa (**Mode Kepala Desa**):' . "\n"
                    . "- Penduduk aktif terdata: **{$pendudukAktif}** warga (*{$laki} Laki-laki, {$perempuan} Perempuan*)\n"
                    . "- Laporan menunggu instruksi Kades: **{$laporanKades}**\n"
                    . "- Laporan selesai RT menunggu validasi: **{$laporanValidasi}**\n"
                    . "- Pengajuan surat menunggu persetujuan Kades: **{$suratMenunggu}**\n"
                    . "- Permohonan peninjauan ulang: **{$peninjauan}**",
                'actions' => [
                    ['label' => 'Keputusan Laporan', 'url' => route('kades.laporan.index'), 'variant' => 'primary'],
                    ['label' => 'Persetujuan Surat', 'url' => route('kades.surat.index'), 'variant' => 'outline'],
                    ['label' => 'Statistik Desa', 'url' => route('kades.statistik.index'), 'variant' => 'outline'],
                ],
                'guide' => null,
            ];
        }

        return $this->villageOverviewResponse($message, [
            ['label' => 'Dashboard Kades', 'url' => route('kades.dashboard'), 'variant' => 'primary'],
            ['label' => 'Monitoring Laporan', 'url' => route('kades.laporan.index'), 'variant' => 'outline'],
            ['label' => 'Persetujuan Surat', 'url' => route('kades.surat.index'), 'variant' => 'outline'],
        ]);
    }

    private function handleAdmin(string $message): array
    {
        $lower = Str::lower($message);

        if (preg_match('/(pandu|cara|gambar|batas|gis|wilayah|peta)/i', $lower)) {
            return [
                'answer' => "Langkah mengelola batas wilayah GIS Desa/Dusun/RW/RT:\n"
                    . "1. Buka menu **Wilayah & GIS**\n"
                    . "2. Klik **Buka Studio Tambah Wilayah** atau klik bidang poligon di peta untuk menyunting\n"
                    . "3. Pilih tingkat wilayah (*Desa / Dusun / RW / RT*), gambar batas poligon di peta atau impor GeoJSON/Shapefile\n"
                    . '4. Simpan agar batas langsung tampil pada peta masyarakat, Ketua RT, Kepala Desa, dan publik.',
                'actions' => [
                    ['label' => 'Buka Wilayah & GIS', 'url' => route('admin.wilayah.index'), 'variant' => 'primary'],
                ],
                'guide' => [
                    'key' => 'admin-gis-wilayah',
                    'title' => 'Panduan Kelola Batas Wilayah GIS',
                    'target_url' => route('admin.wilayah.index'),
                    'steps' => [
                        [
                            'selector' => '#wilayah-overview-map',
                            'title' => '1. Pantau Cakupan Peta Wilayah',
                            'description' => 'Klik poligon pada peta untuk menyunting, atau gunakan tombol Studio Tambah Wilayah di kanan atas.',
                        ],
                    ],
                ],
            ];
        }

        if (preg_match('/(pandu|cara).*(surat|template|warga)/i', $lower)) {
            return [
                'answer' => "Pengelolaan administrasi desa oleh **Administrator**:\n"
                    . "- Gunakan **Jenis Surat** untuk mengatur template PDF, field form, dan checklist persyaratan.\n"
                    . "- Gunakan **Data Masyarakat** untuk menambah, memvalidasi, mengimpor Excel, atau mengelola mutasi penduduk.\n"
                    . '*(Catatan: data sensitif hanya dapat dilihat langsung melalui modul terotorisasi dengan pencatatan audit.)*',
                'actions' => [
                    ['label' => 'Kelola Jenis Surat', 'url' => route('admin.jenis-surat.index'), 'variant' => 'primary'],
                    ['label' => 'Data Masyarakat', 'url' => route('admin.masyarakat.warga.index'), 'variant' => 'outline'],
                ],
                'guide' => null,
            ];
        }

        $totalUser = User::count();
        $totalWarga = Warga::aktif()->count();
        $totalWilayah = Wilayah::count();
        $totalLaporan = Laporan::count();
        $totalSurat = Surat::count();

        if (preg_match('/(statistik|sistem|data|ringkasan|jumlah|desa|laporan|surat|user|pengguna)/i', $lower)) {
            return [
                'answer' => "Ringkasan sistem & data desa (**Administrator**):\n"
                    . "- Total akun terdaftar: **{$totalUser}** akun\n"
                    . "- Penduduk aktif: **{$totalWarga}** warga\n"
                    . "- Data wilayah (Desa/Dusun/RW/RT): **{$totalWilayah}** entitas\n"
                    . "- Total laporan warga: **{$totalLaporan}**\n"
                    . "- Total dokumen/pengajuan surat: **{$totalSurat}**",
                'actions' => [
                    ['label' => 'Pengguna & Akun', 'url' => route('admin.users.index'), 'variant' => 'primary'],
                    ['label' => 'Data Masyarakat', 'url' => route('admin.masyarakat.warga.index'), 'variant' => 'outline'],
                    ['label' => 'Wilayah & GIS', 'url' => route('admin.wilayah.index'), 'variant' => 'outline'],
                ],
                'guide' => null,
            ];
        }

        return $this->villageOverviewResponse($message, [
            ['label' => 'Dashboard Admin', 'url' => route('admin.dashboard'), 'variant' => 'primary'],
            ['label' => 'Wilayah & GIS', 'url' => route('admin.wilayah.index'), 'variant' => 'outline'],
            ['label' => 'Jenis Surat', 'url' => route('admin.jenis-surat.index'), 'variant' => 'outline'],
        ]);
    }

    /**
     * Informasi umum desa yang aman dan terpublikasi bagi semua role login.
     *
     * @param  array<int, array{label: string, url: string, variant?: string}>  $defaultActions
     * @return array<string, mixed>
     */
    private function villageOverviewResponse(string $message, array $defaultActions): array
    {
        $namaDesa = (string) pengaturan('nama_desa', 'Desa SIGAP');
        $alamat = (string) pengaturan('alamat_kantor', 'Kantor Desa');
        $jumlahDusun = Wilayah::where('tipe', 'dusun')->count();
        $jumlahRw = Wilayah::where('tipe', 'rw')->count();
        $jumlahRt = Wilayah::where('tipe', 'rt')->count();
        $fasilitas = FasilitasDesa::query()->orderBy('nama')->pluck('nama')->take(6)->implode(', ');
        $potensi = PotensiDesa::query()->orderBy('nama')->pluck('nama')->take(6)->implode(', ');
        $beritaTerbaru = Berita::query()->whereNotNull('published_at')->latest('published_at')->take(2)->pluck('judul')->implode(' | ');

        $summaryLines = [
            "Informasi resmi **{$namaDesa}** ({$alamat}):",
            "- Struktur wilayah tercatat: **{$jumlahDusun} Dusun**, **{$jumlahRw} RW**, dan **{$jumlahRt} RT**",
            '- Fasilitas desa: ' . ($fasilitas !== '' ? $fasilitas : 'Belum ada data fasilitas tercatat'),
            '- Potensi desa: ' . ($potensi !== '' ? $potensi : 'Belum ada data potensi tercatat'),
        ];

        if ($beritaTerbaru !== '') {
            $summaryLines[] = '- Informasi/berita terbaru: ' . $beritaTerbaru;
        }

        $summaryLines[] = "\nAnda juga dapat menanyakan cara membuat laporan step-by-step, layanan surat, atau antrean sesuai hak akses akun Anda.";

        return [
            'answer' => implode("\n", $summaryLines),
            'actions' => $defaultActions,
            'guide' => null,
            'llm_context' => implode("\n", $summaryLines),
        ];
    }

    private function mentionsSelf(string $lower): bool
    {
        return preg_match('/\b(saya|pribadi|sendiri|akun saya|milikku|punyaku)\b/i', $lower) === 1;
    }

    private function profileUrlForRole(string $role): string
    {
        return match ($role) {
            RoleName::ADMIN->value => route('admin.profil.edit'),
            RoleName::KEPALA_DESA->value => route('kades.profil.edit'),
            RoleName::KETUA_RT->value => route('rt.profil.edit'),
            default => route('masyarakat.profil.password'),
        };
    }

    private function tryLlmPolish(string $userMessage, string $roleLabel, string $safeContext, string $fallbackAnswer): ?string
    {
        $geminiKey = config('services.ai.gemini_key');
        if (blank($geminiKey)) {
            return null;
        }

        try {
            $model = (string) config('services.ai.gemini_model', 'gemini-2.0-flash');
            $systemInstruction = "Anda adalah Asisten SIGAP untuk peran {$roleLabel}. "
                . "Jawab HANYA dalam Bahasa Indonesia singkat dan jelas berdasarkan konteks terotorisasi berikut. "
                . "DILARANG menyebut NIK, nomor KK, password, email, atau nomor HP siapa pun. "
                . "KONTEKS:\n{$safeContext}";

            $response = Http::timeout(6)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$geminiKey}", [
                    'system_instruction' => [
                        'parts' => [['text' => $systemInstruction]],
                    ],
                    'contents' => [
                        ['role' => 'user', 'parts' => [['text' => $userMessage]]],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.3,
                        'maxOutputTokens' => 350,
                    ],
                ]);

            if (! $response->successful()) {
                return null;
            }

            $text = $response->json('candidates.0.content.parts.0.text');

            return is_string($text) && trim($text) !== '' ? trim($text) : $fallbackAnswer;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Sanitasi akhir agar deretan 16 digit (pola NIK) atau nilai sensitif tidak pernah bocor keluar.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function finalize(array $payload, string $roleLabel, bool $blocked): array
    {
        $answer = (string) ($payload['answer'] ?? '');
        $answer = preg_replace('/\b\d{16}\b/', '[NIK DIRAHASIAKAN]', $answer) ?? $answer;

        return [
            'answer' => $answer,
            'role_label' => $roleLabel,
            'blocked' => $blocked,
            'actions' => array_values($payload['actions'] ?? []),
            'guide' => $payload['guide'] ?? null,
        ];
    }
}
