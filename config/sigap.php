<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pengaturan Triase AI Laporan Warga
    |--------------------------------------------------------------------------
    | Secara default dimatikan agar laporan warga langsung diteruskan ke RT
    | dan pengelola desa tanpa menunggu analisa AI.
    */
    'ai_triage_enabled' => filter_var(env('SIGAP_AI_TRIAGE_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Identitas Desa Default
    |--------------------------------------------------------------------------
    | Nilai default pengaturan desa sebelum disimpan ke database pada tahap lanjut.
    */
    'identitas' => [
        'nama_desa' => env('SIGAP_NAMA_DESA', 'Desa Sigap'),
        'kecamatan' => env('SIGAP_KECAMATAN', ''),
        'kabupaten' => env('SIGAP_KABUPATEN', ''),
        'provinsi' => env('SIGAP_PROVINSI', ''),
        'kode_pos' => env('SIGAP_KODE_POS', ''),
        'email_desa' => env('SIGAP_EMAIL_DESA', ''),
        'telepon_desa' => env('SIGAP_TELEPON_DESA', ''),
        'alamat_kantor' => env('SIGAP_ALAMAT_KANTOR', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Informasi Tim Developer
    |--------------------------------------------------------------------------
    | Profil tim pengembang aplikasi SIGAP yang ditampilkan pada popup footer.
    */
    'developer' => [
        'team_name' => env('SIGAP_DEV_TEAM', 'SehariJadi'),
        'role' => env('SIGAP_DEV_ROLE', 'Tim Pengembang Web & Desain SIGAP'),
        'tagline' => 'Sistem Informasi Geografis & Aspirasi Publik (SIGAP)',
        'stack' => env('SIGAP_DEV_STACK', ''),
        'email' => env('SIGAP_DEV_EMAIL', ''),
        'team_photo' => env('SIGAP_DEV_PHOTO', 'images/developer/seharijadi.jpg'),
        'members' => [
            [
                'name' => env('SIGAP_DEV_NAME', 'Tim SehariJadi'),
                'role' => 'Tim Pengembang Web & Desain SIGAP',
                'stack' => env('SIGAP_DEV_STACK', ''),
                'email' => env('SIGAP_DEV_EMAIL', ''),
                'foto' => env('SIGAP_DEV_PHOTO', 'images/developer/seharijadi.jpg'),
            ],
        ],
    ],
];
