<?php

namespace Database\Seeders;

use App\Models\JenisSurat;
use Illuminate\Database\Seeder;

class JenisSuratSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'nama' => 'Surat Keterangan Domisili',
                'slug' => 'surat-keterangan-domisili',
                'kode_klasifikasi' => '470',
                'deskripsi' => 'Keterangan tempat tinggal resmi warga di wilayah desa.',
                'persyaratan' => ['Fotokopi KTP', 'Fotokopi Kartu Keluarga'],
                'template_isi' => 'Bahwa [[warga_nama]] benar berdomisili tetap di wilayah desa kami dan memerlukan surat ini untuk [[isian:keperluan]].',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan dengan sebenarnya bahwa:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[warga_nama]]</strong></td></tr><tr><td class="sigap-kv-label">NIK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nik]]</td></tr><tr><td class="sigap-kv-label">Tempat / Tanggal Lahir</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_ttl]]</td></tr><tr><td class="sigap-kv-label">Alamat</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_alamat]] ([[warga_rt]])</td></tr><tr><td class="sigap-kv-label">Lama Tinggal</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:lama_tinggal]]</td></tr><tr><td class="sigap-kv-label">Keperluan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:keperluan]]</td></tr></tbody></table><p>Orang tersebut di atas benar berdomisili di wilayah desa kami dan surat ini dibuat untuk dipergunakan sebagaimana mestinya.</p>',
                'form_fields' => [
                    [
                        'key' => 'lama_tinggal',
                        'label' => 'Lama Tinggal',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: 5 Tahun / Sejak Lahir',
                    ],
                    [
                        'key' => 'keperluan',
                        'label' => 'Keperluan / Tujuan Surat',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Pengurusan Rekening Bank / Administrasi Sekolah',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Keterangan Usaha',
                'slug' => 'surat-keterangan-usaha',
                'kode_klasifikasi' => '517',
                'deskripsi' => 'Keterangan kepemilikan usaha/UMKM warga untuk perbankan atau perizinan.',
                'persyaratan' => ['Fotokopi KTP', 'Surat Pengantar RT'],
                'template_isi' => 'Bahwa [[warga_nama]] benar memiliki usaha [[isian:nama_usaha]] bergerak di bidang [[isian:bidang_usaha]] untuk keperluan [[isian:keperluan]].',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan dengan sebenarnya bahwa warga kami:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[warga_nama]]</strong></td></tr><tr><td class="sigap-kv-label">NIK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nik]]</td></tr><tr><td class="sigap-kv-label">Alamat</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_alamat]] ([[warga_rt]])</td></tr><tr><td class="sigap-kv-label">Nama Usaha</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[isian:nama_usaha]]</strong></td></tr><tr><td class="sigap-kv-label">Bidang Usaha</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:bidang_usaha]]</td></tr><tr><td class="sigap-kv-label">Alamat Usaha</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:alamat_usaha]]</td></tr><tr><td class="sigap-kv-label">Keperluan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:keperluan]]</td></tr></tbody></table><p>Demikian surat keterangan usaha ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>',
                'form_fields' => [
                    [
                        'key' => 'nama_usaha',
                        'label' => 'Nama Usaha',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Warung Sembako Barokah',
                    ],
                    [
                        'key' => 'bidang_usaha',
                        'label' => 'Bidang / Jenis Usaha',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Perdagangan Sembako / Kuliner / Pertanian',
                    ],
                    [
                        'key' => 'alamat_usaha',
                        'label' => 'Alamat Lokasi Usaha',
                        'type' => 'textarea',
                        'required' => true,
                        'placeholder' => 'Tuliskan alamat lengkap tempat usaha',
                    ],
                    [
                        'key' => 'keperluan',
                        'label' => 'Keperluan / Tujuan Surat',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Pengajuan KUR BRI / Izin Usaha Mikro',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Pengantar SKCK',
                'slug' => 'surat-pengantar-skck',
                'kode_klasifikasi' => '331',
                'deskripsi' => 'Pengantar pengurusan Surat Keterangan Catatan Kepolisian.',
                'persyaratan' => ['Fotokopi KTP', 'Fotokopi KK', 'Pas Foto 4x6'],
                'template_isi' => 'Menerangkan bahwa [[warga_nama]] berkelakuan baik di lingkungan masyarakat dan mengajukan surat untuk [[isian:keperluan]].',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan bahwa:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[warga_nama]]</strong></td></tr><tr><td class="sigap-kv-label">NIK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nik]]</td></tr><tr><td class="sigap-kv-label">Tempat / Tanggal Lahir</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_ttl]]</td></tr><tr><td class="sigap-kv-label">Pekerjaan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_pekerjaan]]</td></tr><tr><td class="sigap-kv-label">Alamat</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_alamat]] ([[warga_rt]])</td></tr><tr><td class="sigap-kv-label">Keperluan SKCK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:keperluan]]</td></tr></tbody></table><p>Berdasarkan catatan kami, warga tersebut berkelakuan baik dan tidak pernah tersangkut perkara hukum. Surat pengantar ini diberikan untuk keperluan pengurusan SKCK.</p>',
                'form_fields' => [
                    [
                        'key' => 'keperluan',
                        'label' => 'Keperluan Pengurusan SKCK',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Melamar Pekerjaan / Pendaftaran CPNS',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Keterangan Tidak Mampu (SKTM)',
                'slug' => 'surat-keterangan-tidak-mampu',
                'kode_klasifikasi' => '401',
                'deskripsi' => 'Keterangan kondisi ekonomi keluarga kurang mampu untuk beasiswa, kesehatan, atau bantuan sosial.',
                'persyaratan' => ['Fotokopi KTP', 'Fotokopi Kartu Keluarga', 'Surat Pengantar RT'],
                'template_isi' => 'Bahwa [[warga_nama]] benar tergolong keluarga kurang mampu di wilayah desa kami dan mengajukan surat ini untuk [[isian:keperluan]].',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan dengan sebenarnya bahwa:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[warga_nama]]</strong></td></tr><tr><td class="sigap-kv-label">NIK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nik]]</td></tr><tr><td class="sigap-kv-label">Pekerjaan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_pekerjaan]]</td></tr><tr><td class="sigap-kv-label">Alamat</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_alamat]] ([[warga_rt]])</td></tr><tr><td class="sigap-kv-label">Jumlah Tanggungan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:jumlah_tanggungan]] orang</td></tr><tr><td class="sigap-kv-label">Keperluan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:keperluan]]</td></tr></tbody></table><p>Berdasarkan pengamatan di lingkungan setempat, keluarga tersebut benar berpenghasilan rendah/kurang mampu. Surat keterangan ini diberikan untuk dipergunakan sebagaimana mestinya.</p>',
                'form_fields' => [
                    [
                        'key' => 'jumlah_tanggungan',
                        'label' => 'Jumlah Tanggungan Keluarga',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: 3',
                    ],
                    [
                        'key' => 'keperluan',
                        'label' => 'Keperluan / Tujuan SKTM',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Pengajuan Beasiswa KIP Kuliah / Keringanan Biaya RS',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Keterangan Penghasilan',
                'slug' => 'surat-keterangan-penghasilan',
                'kode_klasifikasi' => '474',
                'deskripsi' => 'Keterangan rata-rata penghasilan bulanan bagi warga pekerja sektor informal.',
                'persyaratan' => ['Fotokopi KTP', 'Fotokopi Kartu Keluarga'],
                'template_isi' => 'Bahwa [[warga_nama]] bekerja sebagai [[warga_pekerjaan]] dengan penghasilan rata-rata Rp [[isian:nominal_penghasilan]] per bulan.',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan dengan sebenarnya bahwa:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[warga_nama]]</strong></td></tr><tr><td class="sigap-kv-label">NIK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nik]]</td></tr><tr><td class="sigap-kv-label">Pekerjaan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_pekerjaan]]</td></tr><tr><td class="sigap-kv-label">Alamat</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_alamat]] ([[warga_rt]])</td></tr><tr><td class="sigap-kv-label">Penghasilan / Bulan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">Rp [[isian:nominal_penghasilan]]</td></tr><tr><td class="sigap-kv-label">Keperluan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:keperluan]]</td></tr></tbody></table><p>Demikian surat keterangan penghasilan ini dibuat dengan sebenar-benarnya untuk dapat dipergunakan sesuai keperluan.</p>',
                'form_fields' => [
                    [
                        'key' => 'nominal_penghasilan',
                        'label' => 'Perkiraan Penghasilan per Bulan (Rp)',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: 2.500.000',
                    ],
                    [
                        'key' => 'keperluan',
                        'label' => 'Keperluan Surat',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Penentuan UKT Perguruan Tinggi / KPR Subsidi',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Keterangan Belum Menikah',
                'slug' => 'surat-keterangan-belum-menikah',
                'kode_klasifikasi' => '474.2',
                'deskripsi' => 'Keterangan status perkawinan belum pernah menikah untuk keperluan pernikahan, kerja, atau CPNS.',
                'persyaratan' => ['Fotokopi KTP', 'Fotokopi KK', 'Surat Pernyataan Bermaterai'],
                'template_isi' => 'Menerangkan bahwa [[warga_nama]] sampai surat ini diterbitkan benar berstatus belum pernah menikah untuk keperluan [[isian:keperluan]].',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan dengan sebenarnya bahwa:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[warga_nama]]</strong></td></tr><tr><td class="sigap-kv-label">NIK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nik]]</td></tr><tr><td class="sigap-kv-label">Tempat / Tanggal Lahir</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_ttl]]</td></tr><tr><td class="sigap-kv-label">Alamat</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_alamat]] ([[warga_rt]])</td></tr><tr><td class="sigap-kv-label">Status Perkawinan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>Belum Kawin</strong></td></tr><tr><td class="sigap-kv-label">Keperluan</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:keperluan]]</td></tr></tbody></table><p>Berdasarkan catatan kependudukan desa, warga yang bersangkutan sampai saat ini benar berstatus belum pernah menikah.</p>',
                'form_fields' => [
                    [
                        'key' => 'keperluan',
                        'label' => 'Keperluan / Tujuan Surat',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Administrasi Pernikahan di KUA / Melamar Kerja',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Keterangan Kelahiran',
                'slug' => 'surat-keterangan-kelahiran',
                'kode_klasifikasi' => '472.11',
                'deskripsi' => 'Surat keterangan kelahiran anak dari desa sebagai pengantar penerbitan akta kelahiran Dukcapil.',
                'persyaratan' => ['Surat Keterangan Lahir Bidan/RS', 'Fotokopi KK & KTP Orang Tua', 'Fotokopi Buku Nikah'],
                'template_isi' => 'Menerangkan telah lahir seorang anak bernama [[isian:nama_bayi]] pada [[isian:tanggal_lahir_bayi]] dari pemohon [[warga_nama]].',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan dengan sebenarnya bahwa telah lahir seorang anak dengan keterangan:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Anak</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[isian:nama_bayi]]</strong></td></tr><tr><td class="sigap-kv-label">Jenis Kelamin</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:jenis_kelamin_bayi]]</td></tr><tr><td class="sigap-kv-label">Hari / Tanggal Lahir</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:tanggal_lahir_bayi]]</td></tr><tr><td class="sigap-kv-label">Tempat Lahir</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:tempat_lahir_bayi]]</td></tr><tr><td class="sigap-kv-label">Nama Orang Tua / Pelapor</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nama]] ([[warga_rt]])</td></tr></tbody></table><p>Surat keterangan kelahiran ini diterbitkan sebagai pengantar pengurusan Akta Kelahiran pada Dinas Dukcapil setempat.</p>',
                'form_fields' => [
                    [
                        'key' => 'nama_bayi',
                        'label' => 'Nama Lengkap Bayi / Anak',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Muhammad Rizky Pratama',
                    ],
                    [
                        'key' => 'jenis_kelamin_bayi',
                        'label' => 'Jenis Kelamin Anak',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Laki-laki / Perempuan',
                    ],
                    [
                        'key' => 'tanggal_lahir_bayi',
                        'label' => 'Tanggal Lahir Anak',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: 01 Desember 2026',
                    ],
                    [
                        'key' => 'tempat_lahir_bayi',
                        'label' => 'Tempat Lahir',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: RSUD Kab. Semarang / Puskesmas',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Keterangan Kematian',
                'slug' => 'surat-keterangan-kematian',
                'kode_klasifikasi' => '472.12',
                'deskripsi' => 'Keterangan meninggal dunia warga sebagai pengantar akta kematian dan penghapusan data KK.',
                'persyaratan' => ['Surat Keterangan Medis/RS (jika ada)', 'KTP & KK Almarhum', 'KTP Pelapor'],
                'template_isi' => 'Menerangkan bahwa [[isian:nama_almarhum]] telah meninggal dunia pada [[isian:tanggal_wafat]] di [[isian:lokasi_wafat]].',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan dengan sebenarnya bahwa warga kami:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[isian:nama_almarhum]]</strong></td></tr><tr><td class="sigap-kv-label">Tanggal Meninggal</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:tanggal_wafat]]</td></tr><tr><td class="sigap-kv-label">Tempat Meninggal</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:lokasi_wafat]]</td></tr><tr><td class="sigap-kv-label">Penyebab Kematian</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:sebab_wafat]]</td></tr><tr><td class="sigap-kv-label">Pelapor / Keluarga</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nama]] ([[warga_rt]])</td></tr></tbody></table><p>Surat keterangan kematian ini dibuat untuk dipergunakan sebagai pengantar pengurusan Akta Kematian dan administrasi ahli waris.</p>',
                'form_fields' => [
                    [
                        'key' => 'nama_almarhum',
                        'label' => 'Nama Almarhum / Almarhumah',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Nama lengkap sesuai KTP',
                    ],
                    [
                        'key' => 'tanggal_wafat',
                        'label' => 'Hari & Tanggal Wafat',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Senin, 30 November 2026',
                    ],
                    [
                        'key' => 'lokasi_wafat',
                        'label' => 'Lokasi Wafat',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Rumah Kediaman / RSUD',
                    ],
                    [
                        'key' => 'sebab_wafat',
                        'label' => 'Penyebab Meninggal',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Sakit / Usia Lanjut',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Pengantar Pindah Domisili',
                'slug' => 'surat-pengantar-pindah-domisili',
                'kode_klasifikasi' => '475',
                'deskripsi' => 'Surat pengantar resmi desa untuk perpindahan alamat penduduk antar kelurahan/kecamatan/kabupaten.',
                'persyaratan' => ['KTP Asli', 'Kartu Keluarga Asli', 'Surat Pengantar RT'],
                'template_isi' => 'Menerangkan permohonan pindah domisili atas nama [[warga_nama]] menuju alamat baru [[isian:alamat_tujuan]].',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] memberikan pengantar permohonan pindah domisili bagi:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[warga_nama]]</strong></td></tr><tr><td class="sigap-kv-label">NIK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nik]]</td></tr><tr><td class="sigap-kv-label">Alamat Asal</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_alamat]] ([[warga_rt]])</td></tr><tr><td class="sigap-kv-label">Alamat Tujuan Pindah</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:alamat_tujuan]]</td></tr><tr><td class="sigap-kv-label">Alasan Pindah</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:alasan_pindah]]</td></tr></tbody></table><p>Demikian surat pengantar pindah domisili ini dibuat untuk proses penerbitan SKPWNI pada Dinas Kependudukan dan Pencatatan Sipil.</p>',
                'form_fields' => [
                    [
                        'key' => 'alamat_tujuan',
                        'label' => 'Alamat Tujuan Pindah',
                        'type' => 'textarea',
                        'required' => true,
                        'placeholder' => 'Tuliskan alamat lengkap tujuan (RT/RW, Desa/Kelurahan, Kecamatan, Kabupaten)',
                    ],
                    [
                        'key' => 'alasan_pindah',
                        'label' => 'Alasan Kepindahan',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Pekerjaan / Mengikuti Keluarga / Pendidikan',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
            [
                'nama' => 'Surat Keterangan Kehilangan',
                'slug' => 'surat-keterangan-kehilangan',
                'kode_klasifikasi' => '300',
                'deskripsi' => 'Surat pengantar laporan kehilangan KTP, KK, ATM, atau surat penting lainnya ke kepolisian.',
                'persyaratan' => ['Fotokopi Dokumen yang Hilang (jika ada)', 'KTP/KK Pemohon'],
                'template_isi' => 'Menerangkan bahwa [[warga_nama]] melaporkan kehilangan [[isian:barang_hilang]] di sekitar [[isian:lokasi_hilang]].',
                'template_html' => '<p>Yang bertanda tangan di bawah ini Kepala [[nama_desa]] menerangkan bahwa warga kami telah melapor:</p><table class="sigap-kv-table"><tbody><tr><td class="sigap-kv-label">Nama Lengkap</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[warga_nama]]</strong></td></tr><tr><td class="sigap-kv-label">NIK</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_nik]]</td></tr><tr><td class="sigap-kv-label">Alamat</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[warga_alamat]] ([[warga_rt]])</td></tr><tr><td class="sigap-kv-label">Dokumen / Barang Hilang</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val"><strong>[[isian:barang_hilang]]</strong></td></tr><tr><td class="sigap-kv-label">Perkiraan Waktu &amp; Lokasi</td><td class="sigap-kv-sep">:</td><td class="sigap-kv-val">[[isian:lokasi_hilang]]</td></tr></tbody></table><p>Surat pengantar ini diberikan sebagai bahan pelaporan ke pihak kepolisian untuk penerbitan Surat Tanda Penerimaan Laporan Kehilangan.</p>',
                'form_fields' => [
                    [
                        'key' => 'barang_hilang',
                        'label' => 'Jenis Dokumen / Barang Hilang',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: KTP Asli / Kartu ATM / STNK',
                    ],
                    [
                        'key' => 'lokasi_hilang',
                        'label' => 'Perkiraan Waktu & Lokasi Kejadian',
                        'type' => 'text',
                        'required' => true,
                        'placeholder' => 'Contoh: Sekitar Pasar Desa, Senin siang pukul 11.00 WIB',
                    ],
                ],
                'template_settings' => [
                    'use_kop_desa' => true,
                    'use_header_judul' => true,
                    'use_biodata_table' => false,
                    'use_ttd_kades' => true,
                    'paper_size' => 'a4',
                ],
                'aktif' => true,
            ],
        ];

        foreach ($items as $item) {
            $existing = JenisSurat::query()->where('slug', $item['slug'])->first();

            if (! $existing) {
                JenisSurat::query()->create($item);

                continue;
            }

            if (blank($existing->template_html)) {
                $existing->update([
                    'template_html' => $item['template_html'],
                    'form_fields' => $item['form_fields'],
                    'template_settings' => $item['template_settings'],
                ]);
            }
        }
    }
}
