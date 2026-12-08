<?php

namespace Database\Seeders;

use App\Models\Berita;
use App\Models\User;
use Illuminate\Database\Seeder;

class BeritaSeeder extends Seeder
{
    public function run(): void
    {
        $authorId = User::query()->value('id');

        $items = [
            [
                'judul' => 'Peluncuran Layanan Publik Digital SIGAP Desa Contoh',
                'slug' => 'peluncuran-layanan-digital-sigap',
                'tipe' => 'berita',
                'ringkasan' => 'Pemerintah desa menghadirkan portal layanan pengaduan spasial dan persuratan daring.',
                'isi' => '<p>Melalui platform SIGAP, masyarakat dapat melaporkan kondisi infrastruktur dilengkapi titik peta dan mengakses administrasi surat digital secara transparan tanpa perlu antre lama di balai desa.</p><p>Sistem ini juga dibekali verifikasi QR resmi Kepala Desa dan pelacakan progres laporan secara real-time.</p>',
                'published_at' => now()->subDays(1),
                'user_id' => $authorId,
            ],
            [
                'judul' => 'Jadwal Musyawarah Perencanaan Pembangunan Desa (Musrenbangdes)',
                'slug' => 'jadwal-musrenbangdes-tahunan',
                'tipe' => 'agenda',
                'ringkasan' => 'Undangan perwakilan RT/RW dalam penyusunan prioritas pembangunan desa tahun anggaran mendatang.',
                'isi' => '<p>Kegiatan Musrenbangdes akan dilaksanakan di Pendopo Balai Desa mulai pukul 09.00 WIB hingga selesai. Setiap Ketua RT diminta membawa rekap usulan prioritas warga hasil rembug RT.</p>',
                'published_at' => now()->subDays(2),
                'user_id' => $authorId,
            ],
            [
                'judul' => 'Realisasi Pengaspalan Jalan Lingkungan Dusun Krajan Sepanjang 650 Meter',
                'slug' => 'realisasi-pengaspalan-jalan-krajan',
                'tipe' => 'berita',
                'ringkasan' => 'Proyek peningkatan akses jalan penghubung RT 01 hingga RT 03 rampung lebih cepat dari jadwal.',
                'isi' => '<p>Pemerintah desa bersama tim pelaksana kegiatan masyarakat merampungkan pengaspalan hotmix jalan lingkungan Dusun Krajan. Jalur ini memperlancar distribusi hasil tani dan akses anak sekolah.</p>',
                'published_at' => now()->subDays(3),
                'user_id' => $authorId,
            ],
            [
                'judul' => 'Pemberitahuan Layanan Administrasi Surat Online 24 Jam via SIGAP',
                'slug' => 'pemberitahuan-layanan-surat-online-24-jam',
                'tipe' => 'pengumuman',
                'ringkasan' => 'Warga kini dapat mengajukan 10 jenis surat keterangan langsung dari ponsel kapan saja.',
                'isi' => '<p>Pengajuan surat domisili, SKTM, SKU, hingga pengantar SKCK kini diproses berjenjang mulai dari verifikasi Ketua RT hingga tanda tangan elektronik Kepala Desa beserta QR verifikasi keaslian.</p>',
                'published_at' => now()->subDays(4),
                'user_id' => $authorId,
            ],
            [
                'judul' => 'Posyandu Balita & Lansia Serentak Bulan Desember di 3 Dusun',
                'slug' => 'posyandu-balita-lansia-serentak-desember',
                'tipe' => 'agenda',
                'ringkasan' => 'Pemeriksaan kesehatan berkala, penimbangan balita, dan pemberian makanan tambahan bergizi.',
                'isi' => '<p>Kader kesehatan desa mengimbau orang tua balita serta keluarga lansia untuk hadir sesuai jadwal masing-masing posyandu mulai pukul 08.00 WIB dengan membawa buku KIA.</p>',
                'published_at' => now()->subDays(5),
                'user_id' => $authorId,
            ],
            [
                'judul' => 'Pelatihan Digital Marketing untuk 25 Pelaku UMKM & Pengrajin Lokal',
                'slug' => 'pelatihan-digital-marketing-umkm-desa',
                'tipe' => 'berita',
                'ringkasan' => 'BUMDes Karya Makmur menggandeng praktisi marketplace guna memperluas pasar produk unggulan desa.',
                'isi' => '<p>Sebanyak 25 pelaku UMKM kuliner, batik, dan kerajinan bambu mengikuti praktik foto produk, penyusunan katalog online, serta pembukuan usaha berbasis aplikasi.</p>',
                'published_at' => now()->subDays(6),
                'user_id' => $authorId,
            ],
            [
                'judul' => 'Gerakan Kerja Bakti Normalisasi Drainase Antisipasi Puncak Musim Hujan',
                'slug' => 'kerja-bakti-normalisasi-drainase-musim-hujan',
                'tipe' => 'agenda',
                'ringkasan' => 'Seluruh RT berkolaborasi membersihkan saluran air utama dan memangkas ranting rawan tumbang.',
                'isi' => '<p>Menindaklanjuti sejumlah laporan warga di peta SIGAP, kerja bakti serentak dilaksanakan Minggu pagi pukul 06.30 WIB di seluruh wilayah RW 01 sampai RW 04.</p>',
                'published_at' => now()->subDays(7),
                'user_id' => $authorId,
            ],
            [
                'judul' => 'Pengumuman Penyaluran Bantuan Pangan & Verifikasi Data DTSEN Warga',
                'slug' => 'pengumuman-penyaluran-bantuan-pangan-warga',
                'tipe' => 'pengumuman',
                'ringkasan' => 'Pemutakhiran daftar penerima manfaat dilakukan terbuka melalui koordinasi Ketua RT dan perangkat desa.',
                'isi' => '<p>Keluarga penerima manfaat dimohon membawa KTP asli dan Kartu Keluarga saat pengambilan sesuai jadwal undangan per RT di Balai Desa agar tertib dan tepat sasaran.</p>',
                'published_at' => now()->subDays(8),
                'user_id' => $authorId,
            ],
            [
                'judul' => 'Pemasangan 18 Titik Lampu Penerangan Jalan Umum Tenaga Surya',
                'slug' => 'pemasangan-lampu-pju-tenaga-surya',
                'tipe' => 'berita',
                'ringkasan' => 'Titik rawan gelap di jalan pertanian dan perbatasan dusun kini lebih terang dan aman di malam hari.',
                'isi' => '<p>Pengadaan PJU hemat energi merupakan tindak lanjut aspirasi prioritas warga yang masuk melalui sistem pelaporan wilayah desa.</p>',
                'published_at' => now()->subDays(9),
                'user_id' => $authorId,
            ],
            [
                'judul' => 'Lomba Kebersihan Lingkungan & Bank Sampah Antar-RT Memperingati Hari Desa',
                'slug' => 'lomba-kebersihan-antar-rt-hari-desa',
                'tipe' => 'agenda',
                'ringkasan' => 'Penilaian meliputi pengelolaan sampah terpilah, penghijauan pekarangan, dan kebersihan drainase.',
                'isi' => '<p>Tim juri independen akan meninjau RT 01 hingga RT 10 sepanjang bulan ini. Tiga RT terbaik berhak atas dana pembinaan lingkungan dan piagam penghargaan Kepala Desa.</p>',
                'published_at' => now()->subDays(10),
                'user_id' => $authorId,
            ],
        ];

        foreach ($items as $item) {
            Berita::query()->firstOrCreate(['slug' => $item['slug']], $item);
        }
    }
}
