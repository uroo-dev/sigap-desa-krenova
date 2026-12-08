# Panduan Presentasi Karya SIGAP (15 Menit · 3 Pembicara)

**Karya:** **SIGAP** — *Sistem Informasi Geografis dan Aspirasi Publik Desa Terpadu*  
**Format:** Presentasi Tim 3 Orang (Lomba Krenova / Sidang Tugas Akhir / Uji Juri & Dosen)  
**Durasi Total:** Tepat **15 Menit** (termasuk *Live Demo* terstruktur + transisi mulus)  
**Target Audiens:** Dewan Juri Inovasi Daerah (Krenova) & Dosen Penguji Teknis

---

## 1. Pembagian Peran & Manajemen Waktu (15:00 Pas)

| Segmen Waktu | Durasi | Pembicara | Fokus Materi & Aksi Panggung |
| :--- | :---: | :--- | :--- |
| **00:00 – 04:30** | 4m 30s | **Pembicara 1** *(Product, Masalah & UX)* | Hook masalah desa, celah sistem lama, konsep terpadu SIGAP, & *showcase* Portal Publik + Data Pokok Desa |
| **04:30 – 10:15** | 5m 45s | **Pembicara 2** *(AI Engine & Spasial GIS)* | **Inovasi Inti:** Demo Peta Interaktif (*hover* foto), AI Triase Foto & Lokasi, *Clustering* Radius & Poin Pelapor, + Asisten SIGAP |
| **10:15 – 14:15** | 4m 00s | **Pembicara 3** *(Governansi, Keamanan & Skala)* | Alur berjenjang RT → Kepala Desa, Surat QR Digital, enkripsi SIAK, arsitektur konkurensi tinggi, & hasil *testing* |
| **14:15 – 15:00** | 0m 45s | **Pembicara 1** *(Penutup Bersama)* | Dampak nyata bagi desa & penegasan kesiapan implementasi (*closing statement*) |

> **Aturan Emas 15 Menit:**  
> Jangan bacakan teks di slide kata per kata. Slide hanya menampilkan angka besar, diagram alur, dan demo aplikasi langsung. Pastikan setiap estafet antar-pembicara tidak berhenti canggung — langsung sambung dengan **kalimat estafet** yang sudah disiapkan di bawah.

---

## 2. Gaya Bahasa & Etika Penyampaian

- **Kekinian tapi tetap berbobot:** Gunakan istilah yang akrab dan presisi seperti *"single source of truth"*, *"deteksi duplikasi berbasis radius"*, *"privacy-by-design"*, atau *"satu kali tindak lanjut untuk semua pelapor"*.
- **Hindari bahasa asal/slang berlebihan:** Jangan pakai kata terlalu santai seperti *"gacor"*, *"mantap jiwa"*, atau *"pokoknya canggih"*. Ganti dengan kalimat aktif yang terbukti oleh fitur nyata: *"Ketika 3 warga melaporkan jalan rusak yang sama dengan judul berbeda, sistem menggabungkannya menjadi 1 tiket berpoin 3."*
- **Nada suara & tempo:** Tegas, antusias, dan terstruktur. Berikan jeda 1 detik setelah menyebutkan poin inovasi utama agar juri dan dosen sempat mencatat.

---

## 3. Rancangan Slide Deck (11 Slide Ringkas + Demo Langsung)

| Slide | Judul Visual | Penanggung Jawab |
| :---: | :--- | :--- |
| 1 | **Cover:** *SIGAP — Desa Terhubung, Masyarakat Terlayani* | Pembicara 1 |
| 2 | **Realita di Lapangan:** Kenapa Aduan & Layanan Desa Sering Mandek? | Pembicara 1 |
| 3 | **Solusi Terpadu:** Ekosistem 5 Peran dalam Satu Arsitektur | Pembicara 1 |
| 4 | **Live Showcase Portal Publik:** Transparansi Wilayah, Dusun/RW/RT & Jajaran | Pembicara 1 |
| 5 | **Inovasi #1 — GIS Interaktif:** Peta Batas GeoJSON & Pratinjau Foto Saat *Hover* | Pembicara 2 |
| 6 | **Inovasi #2 — AI Triase Multimodal:** Analisa Foto + GPS untuk Tingkat Urgensi | Pembicara 2 |
| 7 | **Inovasi #3 — Anti-Duplikat Spasial:** Radius Haversine + *Poin Pelapor* (3 Warga = 3 Poin) | Pembicara 2 |
| 8 | **Inovasi #4 — Asisten SIGAP:** AI Kontekstual Berbasis *Privacy Firewall* | Pembicara 2 |
| 9 | **Alur Birokrasi Digital & Surat QR:** Dari RT ke Kepala Desa Tanpa Tumpuk Kertas | Pembicara 3 |
| 10 | **Keamanan, Arsitektur & Skalabilitas:** SIAK Terenkripsi, Indeks DB, & 196 Automated Tests | Pembicara 3 |
| 11 | **Kesimpulan & Kesiapan Deploy:** Dari Prototipe Menuju Desa Mandiri Digital | Pembicara 1 |

---

## 4. Naskah Lengkap & Koreografi Demo (Menit demi Menit)

### BAGIAN 1 — PEMBICARA 1 (`00:00 – 04:30`)

#### Slide 1 · Cover & Opening Hook (`00:00 – 01:00`)
* **Visual:** Logo resmi SIGAP, judul besar *"Desa Terhubung, Masyarakat Terlayani"*, dan subjudul Krenova/Instansi.
* **Naskah:**
  > "Selamat pagi/siang Bapak/Ibu Dewan Juri dan Dosen Penguji. Bayangkan di satu desa, hujan deras membuat jalan utama berlubang parah. Dalam dua jam, lima warga yang berbeda mengirim foto ke grup WhatsApp RT dengan judul yang beda-beda — ada yang menulis *'aspal amblas'*, ada yang menulis *'jalan bahaya depan pos'*. Akibatnya apa? Laporan menumpuk, pemerintah bingung membedakan mana yang paling darurat, dan progres perbaikannya sulit dilacak warga."
  >
  > "Dari masalah nyata itulah kami membangun **SIGAP** — *Sistem Informasi Geografis dan Aspirasi Publik Desa Terpadu*."

#### Slide 2 · Akar Masalah & Celah Solusi Konvensional (`01:00 – 02:15`)
* **Visual:** Perbandingan 2 kolom: *Cara Konvensional (Chat Grup + Formulir Terpisah + Surat Kertas)* vs *Kebutuhan Riil Desa*.
* **Naskah:**
  > "Dari observasi kami, ada tiga sumbatan utama di tata kelola desa digital saat ini:
  > 1. **Aduan tidak punya konteks spasial dan prioritas.** Semua laporan masuk terlihat sama — padahal tiang listrik roboh jauh lebih mendesak daripada usulan pengecatan gapura.
  > 2. **Duplikasi aduan yang membingungkan perangkat.** Satu lokasi rusak bisa memunculkan puluhan tiket terpisah karena warga memakai kata kunci berbeda.
  > 3. **Layanan surat dan kependudukan terfragmentasi.** Warga harus bolak-balik ke balai desa sekadar meminta pengantar RT dan tanda tangan Kepala Desa, sementara data NIK sangat rentan bocor bila tidak dikelola hati-hati."

#### Slide 3 · Arsitektur Ekosistem 5 Peran (`02:15 – 03:20`)
* **Visual:** Diagram 5 aktor: **Publik**, **Masyarakat**, **Ketua RT**, **Kepala Desa**, dan **Admin Sistem** (ditambah Role & Permission Matrix dinamis).
* **Naskah:**
  > "SIGAP menyatukan seluruh alur tersebut ke dalam satu platform web dengan lima lapis hak akses yang terisolasi ketat — mulai dari **Portal Publik** untuk transparansi, **Panel Warga** untuk melapor dan mengurus surat, **Panel Ketua RT** sebagai verifikator garis depan wilayahnya, **Panel Kepala Desa** untuk disposisi instruksi dan validasi akhir, hingga **Admin Sistem** yang bisa mengatur batas wilayah *Shapefile/GeoJSON* dan matriks izin secara dinamis."

#### Slide 4 · Live Preview Portal Beranda & Data Pokok Desa (`03:20 – 04:30`)
* **Aksi Demo:** Tampilkan tab browser **Halaman Beranda SIGAP (`/`)** — gulir perlahan dari *Hero Stat Bar* → *Peta Wilayah* → *Bento Data Pokok* → *Jajaran Pemerintah*.
* **Naskah:**
  > "Ini tampilan langsung portal publik SIGAP. Tanpa login, masyarakat maupun juri bisa langsung melihat **data pokok desa secara real-time** — mulai dari jumlah jiwa dan Kepala Keluarga, sebaran jumlah Dusun, RW, dan RT, fasilitas umum, potensi lokal, hingga **Jajaran Pemerintah Desa** dari Kepala Desa sampai Ketua RT yang aktif."
  >
  > **Estafet ke Pembicara 2:**  
  > "Nah, bagaimana SIGAP memetakan masalah warga di lapangan dan membiarkan AI ikut membantu menyaring aduannya? Penjelasan teknis sekaligus *live demo* fitur spasial dan AI akan dilanjutkan oleh rekan saya, **[Nama Pembicara 2]**."

---

### BAGIAN 2 — PEMBICARA 2 (`04:30 – 10:15`)

#### Slide 5 · Inovasi #1: GIS Batas Wilayah & Hover Pratinjau Foto (`04:30 – 05:45`)
* **Aksi Demo:** Buka halaman **Peta Desa (`/peta-desa`)** lalu arahkan kursor (*hover*) tepat ke atas pin masalah laporan sehingga kartu pratinjau foto muncul otomatis.
* **Naskah:**
  > "Terima kasih **[Nama Pembicara 1]**. Masuk ke inti inovasi pertama SIGAP, yaitu **Pemetaan Spasial Interaktif** berbasis Leaflet.js dan poligon batas wilayah GeoJSON per Dusun, RW, hingga RT."
  >
  > "Di sini pimpinan desa tidak lagi membaca teks mentah. Ketika kursor diarahkan ke titik laporan bermasalah, sistem langsung menampilkan **kartu pratinjau foto lapangan, status penanganan, kategori, serta jumlah poin pelapornya** — baik di peta publik, peta masyarakat, mini-map Ketua RT, maupun peta monitoring Kepala Desa. Data identitas pribadi pelapor tetap disamarkan demi privasi."

#### Slide 6 · Inovasi #2: AI Triase Foto, Lokasi & Urgensi (`05:45 – 07:15`)
* **Visual / Aksi Demo:** Tampilkan alur singkat formulir `/masyarakat/laporan/create` (atau contoh hasil triase AI di detail laporan RT/Kades).
* **Naskah:**
  > "Inovasi kedua menjawab pertanyaan klasik: *bagaimana pemerintah tahu laporan mana yang benar-benar gawat dan fotonya valid?* Di modul `LaporanAiTriageService`, setiap kali warga mengirim laporan beserta foto bukti dan titik GPS, AI melakukan **triase multimodal** — mengecek relevansi visual foto, deskripsi, dan koordinat lokasi."
  >
  > "AI kemudian memberi status verifikasi visual, **skor urgensi 0 sampai 100**, tingkat bahaya (`Rendah`, `Sedang`, `Tinggi`, atau `Darurat`), serta ringkasan singkat untuk Ketua RT dan Kepala Desa. Dan penting secara teknis: apabila API AI eksternal sedang *down* atau tanpa koneksi internet, sistem tidak macet — langsung berpindah ke *deterministic heuristic fallback*."

#### Slide 7 · Inovasi #3: Radius Clustering & Sistem "Poin Pelapor" (`07:15 – 08:55`)
* **Visual / Aksi Demo:** Tunjukkan badge **`3 Poin Pelapor`** pada daftar laporan & buka detail laporan (`rt/laporan/show` atau `kades/laporan/show`) untuk memperlihatkan daftar pelapor serupa yang tergabung.
* **Naskah:**
  > "Inovasi ketiga adalah solusi agar pemerintah tidak pusing dengan laporan ganda. Saat ada aduan baru masuk, sistem menghitung jarak geografis menggunakan **formula Haversine** dalam radius **150 meter** terhadap laporan yang masih aktif."
  >
  > "Apabila AI mendeteksi topiknya sama — **meskipun judul dan kalimat pelapor kedua dan ketiga berbeda total** — sistem tidak membuat tiket laporan baru. Pengaduan langsung digabung ke tiket induk sebagai **`laporan_pendukung`** dan menaikkan **`Poin Laporan`**."
  >
  > "Jadi kalau 3 warga melaporkan lubang jalan yang sama, pemerintah hanya melihat **1 titik dengan label 3 Poin Pelapor** beserta seluruh foto buktinya. Sebaliknya, jika di jarak 20 meter ada masalah yang berbeda seperti lampu PJU mati, AI tetap memisahkannya sebagai laporan baru. Dan ketika RT atau Kepala Desa menyelesaikan satu tiket ini, **ketiga pelapor otomatis tersinkron statusnya dan menerima notifikasi secara bersamaan.** Tidak ada pekerjaan berulang."

#### Slide 8 · Inovasi #4: Asisten SIGAP Berbasis Privacy Firewall (`08:55 – 10:15`)
* **Aksi Demo:** Buka halaman mandiri **Tanya SIGAP (`/tanya-sigap`)** atau widget AI; ajukan 1 pertanyaan publik yang aman (misal: *"Ada berapa jumlah Dusun dan RW?"*) dan 1 pertanyaan sensitif/personal (misal: *"Berapa NIK warga atas nama X?"*) untuk membuktikan pemblokiran otomatisnya.
* **Naskah:**
  > "Terakhir di sisi kecerdasan buatan, kami menghadirkan **Asisten SIGAP** yang terhubung langsung ke API LLM nyata (*OpenRouter/Gemini/OpenAI/Groq*), bukan sekadar *chatbot* berbasis skrip statis. Asisten ini bisa dibuka sebagai widget mengambang maupun diperbesar menjadi halaman mandiri penuh."
  >
  > "Yang membedakannya secara akademik adalah **Firewall Privasi & Batas Peran**. Untuk pertanyaan informasi desa di beranda publik seperti jumlah dusun atau nama Kepala Desa, AI menjawab singkat dengan data riil database dan bahkan memandu langkah demi langkah di layar. Namun begitu ada pertanyaan yang meminta data personal seperti NIK, nomor KK, atau mencoba melompati batas peran, sistem otomatis memblokir sebelum menyentuh model AI."
  >
  > **Estafet ke Pembicara 3:**  
  > "Setelah laporan teranalisa AI dan terkumpul poinnya, bagaimana proses birokrasi berjenjang, penerbitan surat digital, serta ketahanan database SIGAP saat diakses ribuan pengguna bersamaan? Rekan saya **[Nama Pembicara 3]** akan memaparkannya."

---

### BAGIAN 3 — PEMBICARA 3 (`10:15 – 14:15`)

#### Slide 9 · Alur Birokrasi Berjenjang & Surat Digital QR (`10:15 – 11:45`)
* **Visual:** Alur status laporan (`Baru` → `Diverifikasi RT` → jalur mandiri / `Diajukan ke Kades` → `Diinstruksikan` → `Selesai RT` → `Divalidasi Kades`) + Tampilan Surat PDF ber-QR code & halaman `/verifikasi/{token}`.
* **Naskah:**
  > "Terima kasih **[Nama Pembicara 2]**. Di sisi tata kelola pemerintahan, SIGAP menerapkan alur akuntabilitas yang transparan namun ringkas."
  >
  > "Saat login, setiap pengguna langsung diarahkan otomatis ke dashboard perannya masing-masing via pola `return match`. Laporan warga diperiksa Ketua RT — bila berskala ringan bisa langsung ditangani mandiri dengan **bukti foto sebelum dan sesudah**, sedangkan masalah berat diteruskan ke Kepala Desa lengkap dengan rekomendasi dan tingkat urgensinya. Jika laporan terhubung ke 3 pelapor, satu kali validasi penyelesaian otomatis menutup dan mengabari ketiganya."
  >
  > "Pola berjenjang yang sama berlaku di **Layanan Surat Digital**. Warga mengajukan surat dari rumah, RT memberi pengantar, Kepala Desa membubuhkan tanda tangan spesimen digital atau verifikasi, dan sistem mencetak PDF otomatis dengan **QR Code** yang keasliannya bisa dipindai langsung di tautan publik `/verifikasi/{token}`."

#### Slide 10 · Keamanan Data SIAK, Arsitektur & Skala Ribuan Koneksi (`11:45 – 13:45`)
* **Visual:** Infografis spesifikasi teknis terverifikasi: *Enkripsi NIK/KK + SHA-256 Hash*, *Composite DB Indexes & Retry Lock*, *HTTP Timeout Strict (4s/15s)*, dan badge **`196 Automated Tests Passed (1.832 Assertions)`**.
* **Naskah:**
  > "Bapak/Ibu Juri dan Dosen, sebuah aplikasi publik bukan hanya soal tampilan bagus, tapi harus **aman dan tahan banting di lingkungan produksi**. Ada empat lapisan rekayasa yang kami terapkan:
  > 1. **Perlindungan Data Pribadi (UU PDP):** Data sensitif SIAK seperti NIK dan Nomor KK dienkripsi di database dan dicari menggunakan **hash SHA-256** (`nik_hash`, `no_kk_hash`), dilengkapi *audit trail* lewat Spatie Activitylog serta sanitasi HTML melawan XSS.
  > 2. **Kesiapan Ribuan Koneksi Konkuren:** Kami membangun **35 berkas migrasi** lengkap dengan *composite index* di kolom filter aktif (`status`, `rt_id`, koordinat `latitude/longitude`, `user_id`), membatasi query berat beranda ke agregat ringan (`≤ 25 query` per muat), serta menerapkan mekanisme transaksi + `lockForUpdate` berulang agar nomor tiket laporan tidak pernah bentrok saat ratusan warga mengirim aduan bersamaan.
  > 3. **Ketahanan API & Keamanan HTTP:** Seluruh panggilan API eksternal (AI, WhatsApp, FCM) dikunci dengan batas `connectTimeout` 4 detik dan `timeout` ketat supaya pekerja server tidak menggantung, ditambah *security headers middleware*, halaman error kustom (401–503) tanpa ketergantungan database, dan *rate limiting* di rute krusial.
  > 4. **Kualitas Teruji:** Sebelum dipresentasikan hari ini, seluruh modul telah melewati **`php artisan route:cache`**, build aset Vite, dan **196 pengujian otomatis (*feature & unit tests*) dengan 1.832 asersi — semuanya lulus 100% tanpa error**."

#### Slide 10B · Penutup & Impact Statement (`13:45 – 15:00` · Disampaikan Pembicara 1)
* **Estafet Pembicara 3 → 1:**  
  > "Demikian pemaparan arsitektur keamanan dan kesiapan produksi SIGAP. Untuk rangkuman akhir, saya kembalikan kepada **[Nama Pembicara 1]**."
* **Naskah Penutup (Pembicara 1):**
  > "Kesimpulannya Bapak/Ibu Dewan Juri dan Dosen Penguji: **SIGAP** membuktikan bahwa digitalisasi desa tidak harus rumit atau boros sumber daya. Dengan memadukan **GIS batas wilayah**, **AI triase foto dan penggabungan poin anti-duplikat**, **surat digital terverifikasi QR**, serta **keamanan produksi yang teruji penuh**, kami siap membawa tata kelola desa menjadi lebih cepat, transparan, dan akurat."
  >
  > "Terima kasih atas perhatian Bapak/Ibu. Kami persilakan apabila ada pertanyaan atau saran masukan. **SIGAP: Desa Terhubung, Masyarakat Terlayani.**"

---

## 5. Rencana Cadangan Live Demo (Anti-Panik di Panggung)

Siapkan **4 tab browser yang sudah login lokal sebelum giliran naik** agar tidak menghabiskan waktu mengetik password di panggung:

1. **Tab 1 — Publik (Guest):** Halaman Beranda (`/`) & Peta Desa (`/peta-desa`) + Halaman SIGAP (`/tanya-sigap`).
2. **Tab 2 — Warga (Incognito/Profil Browser 2):** Dashboard Warga / Laporan Saya (memperlihatkan contoh tiket berpoin `3 Poin Pelapor` yang statusnya tersinkron).
3. **Tab 3 — Ketua RT (Profil Browser 3):** Detail Laporan RT (memperlihatkan badge `AI Urgensi`, ringkasan analisa foto AI, dan daftar pelapor serupa yang tergabung).
4. **Tab 4 — Kepala Desa (Profil Browser 4):** Peta Monitoring Kades (`?view=map`) dan daftar surat siap terbit.

> **Plan B jika Wi-Fi/internet ruang sidang putus:**  
> Jalankan aplikasi lokal (`php artisan serve`), karena seluruh fitur inti termasuk deteksi kemiripan laporan radius, penentuan poin, PDF QR surat, dan fallback AI tetap berjalan offline 100%. Siapkan juga 3 gambar laporan lokal di folder desktop untuk uji unggah cepat bila diminta demo langsung oleh juri.

---

## 6. Bank Pertanyaan Juri & Dosen (Plus Cara Menjawab Tajam)

1. **Juri:** *"Kalau AI pakai OpenRouter/Gemini API eksternal, nanti kalau kuota API habis atau internet desa mati, aplikasinya error dong?"*  
   **Jawaban (Pembicara 2):** *"Tidak, Pak/Bu. Di `LaporanAiTriageService` dan `SigapAssistantService`, kami merancang arsitektur hybrid dengan batas koneksi 4 detik. Jika API AI tidak merespons atau tidak terkonfigurasi, sistem otomatis beralih ke mesin heuristik dan token semantik lokal tanpa menghasilkan error 500 sedikit pun bagi warga."*

2. **Dosen:** *"Bagaimana cara mencegah laporan yang sebenarnya berbeda kejadian, tapi lokasinya sama-sama di depan balai desa, ikut tergabung?"*  
   **Jawaban (Pembicara 2):** *"Penggabungan tidak hanya memakai jarak Haversine 150 meter, melainkan memakai kombinasi dua syarat: kedekatan spasial DAN kesamaan kategori/topik masalah oleh AI maupun analisis kemiripan kata kunci yang sudah dinormalisasi sinonimnya. Jadi kasus 'jalan berlubang' dan 'lampu PJU mati' di titik yang sama akan tetap dipisah menjadi dua laporan berbeda."*

3. **Dosen:** *"Kalau 3 orang melaporkan masalah yang sama dan digabung menjadi 1 tiket, bagaimana memastikan 2 pelapor lainnya tidak merasa laporannya hilang?"*  
   **Jawaban (Pembicara 3):** *"Kami menyimpan setiap aduan tambahan ke tabel relasi `laporan_pendukung` dan memperluas scope kueri `forReporter()` serta `LaporanPolicy`. Alhasil, ketiga pelapor tetap melihat tiket yang sama di menu **Laporan Saya**, menerima pembaruan progres, serta mendapat notifikasi otomatis bersamaan lewat method `allReporterUserIds()` saat RT atau Kepala Desa menyelesaikan laporan tersebut."*

4. **Juri:** *"Bagaimana keamanan data kependudukan seperti NIK dan KK kalau ini dibuka ke publik lewat internet?"*  
   **Jawaban (Pembicara 3):** *"Di halaman publik dan daftar laporan umum, relasi `user` sama sekali tidak dimuat oleh controller — identitas pelapor disamarkan sebagai Pelapor Anonim. Sementara di tabel `warga` dan `keluarga`, pencarian dilakukan lewat hash SHA-256, akses NIK dibatasi granular permission khusus admin berizin, dan asisten AI publik dilengkapi firewall yang memblokir pertanyaan personal sebelum dikirim ke LLM."*

5. **Dosen:** *"Apakah ini tahan jika diakses bersamaan saat ada pengumuman atau pembukaan layanan massal?"*  
   **Jawaban (Pembicara 3):** *"Sudah kami siapkan untuk beban tinggi: seluruh kolom filter dan join penting dilengkapi composite index database, query beranda dibatasi lewat kolom pilihan dan agregasi tunggal (maksimal 25 query ringan per permintaan), pembuatan nomor tiket memakai transaksi + `lockForUpdate` dengan retry otomatis, dan fitur vital diproteksi rate limiter serta dukungan Redis cache/session."*

6. **Juri:** *"Apa keunggulan SIGAP dibanding sistem informasi desa (SID) atau lapor warga biasa yang sudah ada?"*  
   **Jawaban (Pembicara 1):** *"Aplikasi desa konvensional umumnya hanya papan formulir teks atau sistem surat terpisah. Keunggulan SIGAP ada pada penggabungan langsung tiga hal yang benar-benar terasa di lapangan: **peta batas RT presisi dengan pratinjau foto saat hover**, **AI triase urgensi otomatis + clustering poin anti-laporan ganda**, dan **ekosistem terpadu dari tingkat RT sampai surat ber-QR Kades dalam satu aplikasi ringan bebas framework admin berat.**"*

---

## 7. Checklist H-30 Menit Sebelum Tampil

- [ ] Laptop dalam kondisi baterai terisi penuh & *do not disturb* aktif (tidak ada pop-up chat saat *share screen*).
- [ ] Aset frontend ter-build bersih (`npm run build`), database sudah ter-migrate & ter-seed rapi (`php artisan migrate --seed`).
- [ ] Contoh minimal 1 laporan sudah berpoin `3 Poin Pelapor` beserta foto lapangan agar visual peta *hover* dan badge langsung terlihat menarik saat demo.
- [ ] Cek ukuran zoom browser (`110%` biasanya paling pas dibaca dari jarak proyektor ruang sidang).
- [ ] Timer HP diletakkan di meja pembicara dengan milestone: **04:30** (estafet ke Pembicara 2), **10:15** (estafet ke Pembicara 3), **14:15** (kesimpulan penutup).
