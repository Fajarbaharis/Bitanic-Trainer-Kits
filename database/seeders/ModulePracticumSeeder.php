<?php

namespace Database\Seeders;

use App\Models\ModulePracticum;
use Illuminate\Database\Seeder;

class ModulePracticumSeeder extends Seeder
{
    /**
     * Seed 12 Vocational Practicum Modules aligned with Buku Worksheet BITANIC Trainer 2.0 SMK (2026).
     */
    public function run(): void
    {
        $standardSafetyChecklist = [
            'Tempat kerja rapi, jalur air terpisah dari listrik dan tidak ada kabel rusak.',
            'Instruksi guru dan manual perangkat sudah dibaca.',
            'Identitas sensor, satuan, waktu dan kondisi koneksi diperiksa.',
            'Bahan kimia/pupuk atau pompa hanya digunakan bila diizinkan dan aman.',
        ];

        $standardRubric = [
            [
                'id' => 'r1',
                'name' => 'Keselamatan dan ketaatan SOP',
                'weight' => 25,
                'criteria' => [
                    'score4' => 'Menerapkan seluruh prosedur K3 secara mandiri, tepat, dan aman tanpa pelanggaran (K3 wajib lulus).',
                    'score3' => 'Mematuhi SOP dan keselamatan kerja dengan baik dengan koreksi kecil dari guru.',
                    'score2' => 'Masih memerlukan bimbingan dalam menerapkan aturan K3 atau urutan SOP.',
                    'score1' => 'Belum memenuhi standar keselamatan kerja dan prosedur awal.',
                ],
            ],
            [
                'id' => 'r2',
                'name' => 'Akurasi pencatatan dan satuan',
                'weight' => 25,
                'criteria' => [
                    'score4' => 'Mencatat data secara lengkap dengan satuan, waktu, dan identitas alat/sampel yang tepat.',
                    'score3' => 'Pencatatan data baik dan akurat dengan koreksi minor pada satuan atau format.',
                    'score2' => 'Data tercatat namun satuan kurang konsisten atau memerlukan bimbingan.',
                    'score1' => 'Data tidak lengkap, tanpa satuan, atau tidak dapat ditelusuri sumbernya.',
                ],
            ],
            [
                'id' => 'r3',
                'name' => 'Penguasaan materi dan analisis',
                'weight' => 25,
                'criteria' => [
                    'score4' => 'Menganalisis hasil secara logis, membedakan data aktual vs simulasi, dan menjelaskan keterbatasan.',
                    'score3' => 'Memahami materi inti dan menjawab pertanyaan analisis dengan baik.',
                    'score2' => 'Pemahaman masih terbatas pada deskripsi dasar dan memerlukan bimbingan.',
                    'score1' => 'Belum mampu menghubungkan data pengamatan dengan konsep agronomi atau sistem.',
                ],
            ],
            [
                'id' => 'r4',
                'name' => 'Kelengkapan luaran dan kerja sama',
                'weight' => 25,
                'criteria' => [
                    'score4' => 'Seluruh luaran pertemuan lengkap, rapi, tepat waktu, dan pembagian peran kelompok berjalan baik.',
                    'score3' => 'Luaran lengkap dengan perbaikan minor dan koordinasi kelompok berjalan baik.',
                    'score2' => 'Sebagian luaran belum lengkap atau kerja sama tim kurang merata.',
                    'score1' => 'Luaran belum terkumpul dan tidak berpartisipasi aktif dalam kelompok.',
                ],
            ],
        ];

        $modules = [
            [
                'meeting_number' => 1,
                'title' => 'Dasar Pertanian Presisi: Konsep, Teori dan Alur Keputusan',
                'subtitle' => 'Peta konsep, tabel KPI, kuis awal, dan rancangan pertanyaan penelitian',
                'duration_minutes' => 135,
                'activity_mode' => 'Teori + diskusi + desain studi kasus',
                'badge' => 'Konsep Dasar',
                'capaian_pembelajaran' => 'Peserta didik mampu memahami konsep dasar pertanian presisi, menyusun alur data hingga evaluasi tindakan budidaya, dan merumuskan KPI efisiensi air, pupuk, serta pertumbuhan.',
                'tujuan_pembelajaran' => [
                    'Mendefinisikan pertanian presisi dan membedakannya dari budidaya berbasis kebiasaan.',
                    'Menyusun alur data sensor → validasi → analisis → keputusan → tindakan → evaluasi.',
                    'Mengidentifikasi minimal 3 KPI yang relevan untuk efisiensi air, pupuk, dan pertumbuhan.',
                ],
                'alat_bahan' => [
                    'Kertas A3 dan pena warna',
                    'Studi kasus cabai/selada dan contoh foto lahan',
                    'Kalkulator / laptop (trainer boleh dalam posisi mati)',
                ],
                'safety_checklist' => $standardSafetyChecklist,
                'theory_summary' => 'Pertanian presisi mengelola variasi antar lokasi dan antar waktu melalui pengukuran yang dapat ditelusuri; teknologi hanyalah alat bantu pengambilan keputusan. Sistem mencakup media/tanaman, sensor, perangkat akuisisi, komunikasi, antarmuka, keputusan manusia, dan tindakan budidaya. Penting membedakan input (air, pupuk, tenaga), output (log data, jadwal), outcome (efisiensi), dan dampak jangka panjang.',
                'wiring_pinout' => [],
                'steps' => [
                    ['stepNumber' => 1, 'title' => 'Identifikasi Masalah Budidaya', 'instruction' => 'Pilih masalah: air boros, aplikasi pupuk tidak terjadwal, atau data kondisi lahan tidak tersedia.'],
                    ['stepNumber' => 2, 'title' => 'Pemetaan Kondisi Awal & Aktor', 'instruction' => 'Tuliskan kondisi awal, aktor pengguna, keputusan yang ingin diperbaiki, dan data yang diperlukan.'],
                    ['stepNumber' => 3, 'title' => 'Diagram Masukan–Proses–Keluaran', 'instruction' => 'Gambar diagram masukan–proses–keluaran; tandai sensor yang relevan dan kapan tindakan manusia wajib.'],
                    ['stepNumber' => 4, 'title' => 'Penyusunan KPI & Baseline', 'instruction' => 'Susun tiga KPI (mis. volume air, jumlah pupuk, data valid %, pertumbuhan cm) dan cara mengukur baseline beserta satuan.'],
                    ['stepNumber' => 5, 'title' => 'Presentasi & Umpan Balik', 'instruction' => 'Presentasikan peta konsep (3 menit) dan berikan umpan balik antarkelompok.'],
                ],
                'rubric' => $standardRubric,
                'lks_questions' => [
                    ['id' => 'q1', 'question' => 'Mengapa tambahan sensor tidak otomatis meningkatkan hasil panen?'],
                    ['id' => 'q2', 'question' => 'Bagaimana membedakan hipotesis penelitian dengan klaim manfaat yang sudah terbukti?'],
                ],
            ],
            [
                'meeting_number' => 2,
                'title' => 'Orientasi Meja Trainer, Sensor, Touchscreen dan Web',
                'subtitle' => 'Checklist inventaris, inspeksi K3, skema koneksi, dan SOP satu halaman',
                'duration_minutes' => 135,
                'activity_mode' => 'Demonstrasi + praktik terawasi',
                'badge' => 'Hardware & K3',
                'capaian_pembelajaran' => 'Peserta didik mampu mengidentifikasi tujuh parameter sensor dan komponen sistem BITANIC Trainer 2.0, menjalankan startup/shutdown sesuai SOP, serta mencocokkan data panel dan web.',
                'tujuan_pembelajaran' => [
                    'Mengidentifikasi tujuh parameter (N, P, K, EC, pH, suhu tanah, kelembapan tanah) dan komponen sistem.',
                    'Menjalankan startup/shutdown dan inspeksi keselamatan sesuai SOP perangkat.',
                    'Membandingkan timestamp data panel dan antarmuka web atau mode simulasi.',
                ],
                'alat_bahan' => [
                    'Unit BITANIC Trainer 2.0 dan manual/pinout aktual',
                    'APD sesuai SOP, stopkontak berproteksi, dan kain kering',
                    'Laptop, jaringan Wi-Fi/LAN, label komponen, dan kamera',
                ],
                'safety_checklist' => $standardSafetyChecklist,
                'theory_summary' => 'Sensor 7-in-1 mengukur nitrogen (N), fosfor (P), kalium (K), electrical conductivity (EC), pH, suhu tanah, dan kelembapan tanah. Node IoT membaca sinyal sensor, melakukan pengolahan dasar, dan mengirim data ke layar touchscreen maupun web. Tanggal, waktu, identitas sensor, satuan, kualitas data, dan status online harus diperiksa jelas tanpa mengasumsikan fitur aktuator sebelum uji penerimaan alat.',
                'wiring_pinout' => [
                    ['pin' => 'VCC_EXT', 'port' => 'Terminal Block 1', 'component' => 'Catu Daya 12V DC', 'functionDesc' => 'Sumber daya utama probe terisolasi'],
                    ['pin' => 'RS485_A / B', 'port' => 'Terminal Block 2', 'component' => 'Modul MAX485', 'functionDesc' => 'Jalur diferensial transmisi Modbus RTU'],
                    ['pin' => 'HMI / TOUCH', 'port' => 'Interface Panel', 'component' => 'Touchscreen & MCU Node', 'functionDesc' => 'Tampilan lokal parameter, satuan, dan status'],
                ],
                'steps' => [
                    ['stepNumber' => 1, 'title' => 'Inspeksi Keselamatan Meja', 'instruction' => 'Lakukan inspeksi: meja stabil, catu aman, kabel utuh, konektor kering, dan zona air terpisah dari listrik.'],
                    ['stepNumber' => 2, 'title' => 'Pencatatan Identitas Perangkat', 'instruction' => 'Catat nama, model, serial/revisi sensor dan tegangan catu berdasarkan label atau manual aktual.'],
                    ['stepNumber' => 3, 'title' => 'Power-On & Identifikasi Panel', 'instruction' => 'Nyalakan perangkat dengan pendamping guru; identifikasi menu panel touchscreen dan satuan tiap parameter.'],
                    ['stepNumber' => 4, 'title' => 'Sinkronisasi ID & Timestamp Web', 'instruction' => 'Login aplikasi web dengan akun praktikum, cocokkan ID perangkat dan timestamp panel-web (atau mode simulasi bila offline).'],
                    ['stepNumber' => 5, 'title' => 'Dokumentasi & Shutdown Aman', 'instruction' => 'Dokumentasikan satu foto/sketsa berlabel, satu sampel pembacaan, prosedur shutdown, dan hasil pemeriksaan.'],
                ],
                'rubric' => $standardRubric,
                'lks_questions' => [
                    ['id' => 'q1', 'question' => 'Apa yang harus dilakukan jika panel tampil tetapi web offline?'],
                    ['id' => 'q2', 'question' => 'Mengapa catu 220 V tidak boleh bersentuhan dengan jalur air?'],
                ],
            ],
            [
                'meeting_number' => 3,
                'title' => 'Cuaca, Iklim Mikro dan Hubungan Tanah–Tanaman–Air',
                'subtitle' => 'Grafik cuaca, ringkasan data sumber, dan analisis hubungan cuaca dengan irigasi',
                'duration_minutes' => 135,
                'activity_mode' => 'Teori terapan + analisis dataset',
                'badge' => 'Iklim & Air',
                'capaian_pembelajaran' => 'Peserta didik mampu membedakan parameter cuaca atmosfer dan kondisi tanah, menghitung contoh evapotranspirasi tanaman (ETc = Kc × ETo), serta menyusun hipotesis kebutuhan irigasi.',
                'tujuan_pembelajaran' => [
                    'Membedakan suhu udara, suhu tanah, RH udara, dan kadar air tanah.',
                    'Menjelaskan pengaruh cuaca terhadap evapotranspirasi dan keputusan penyiraman.',
                    'Membaca dua set data cuaca dan menyusun hipotesis kebutuhan air.',
                ],
                'alat_bahan' => [
                    'Dataset cuaca minimal dua hari (sumber resmi/guru)',
                    'Kalkulator, laptop, dan kertas grafik kosong',
                    'Catatan komoditas dan fase pertumbuhan tanaman',
                ],
                'safety_checklist' => $standardSafetyChecklist,
                'theory_summary' => 'Cuaca menggambarkan kondisi atmosfer pada waktu tertentu, iklim adalah pola jangka panjang, sedangkan iklim mikro adalah kondisi lingkungan dekat tanaman. Suhu udara, RH, radiasi matahari, angin, dan hujan memengaruhi kehilangan air; suhu tanah dan moisture tidak menggantikan sensor cuaca. Evapotranspirasi tanaman dihitung dengan ETc = Kc × ETo dengan nilai Kc menyesuaikan komoditas dan fase.',
                'wiring_pinout' => [],
                'steps' => [
                    ['stepNumber' => 1, 'title' => 'Pengambilan Dataset Cuaca', 'instruction' => 'Ambil atau terima dataset cuaca minimal dua hari (suhu udara, RH, curah hujan, dan ETo jika tersedia).'],
                    ['stepNumber' => 2, 'title' => 'Pemisahan Sumber Data', 'instruction' => 'Pisahkan data yang diukur sensor tanah dan data cuaca yang berasal dari sumber eksternal.'],
                    ['stepNumber' => 3, 'title' => 'Grafik Tren Suhu & RH', 'instruction' => 'Susun grafik sederhana suhu dan RH; catat perubahan serta kemungkinan dampaknya pada kebutuhan air.'],
                    ['stepNumber' => 4, 'title' => 'Perhitungan Simulasi ETc', 'instruction' => 'Hitung contoh ETc dari ETo dan Kc yang diberikan guru, lalu tandai hasil perhitungan sebagai simulasi.'],
                    ['stepNumber' => 5, 'title' => 'Hipotesis Keputusan Irigasi', 'instruction' => 'Tuliskan keputusan irigasi sementara beserta data tambahan yang masih harus diperiksa.'],
                ],
                'rubric' => $standardRubric,
                'lks_questions' => [
                    ['id' => 'q1', 'question' => 'Mengapa kondisi RH tinggi tidak sama dengan tanah basah?'],
                    ['id' => 'q2', 'question' => 'Bagaimana curah hujan memengaruhi estimasi volume irigasi?'],
                ],
            ],
            [
                'meeting_number' => 4,
                'title' => 'Praktik 1 — Sampling dan Karakterisasi Media Tanam',
                'subtitle' => 'Log 3 sampel, foto berlabel, peta sampling, dan catatan risiko kesalahan',
                'duration_minutes' => 135,
                'activity_mode' => 'Praktikum agronomi',
                'badge' => 'Media Tanam',
                'capaian_pembelajaran' => 'Peserta didik mampu menyiapkan tiga perlakuan sampel media tanam (kering, lembap, basah) secara terkontrol, menerapkan prosedur sampling konsisten, dan mendokumentasikan sumber bias pengukuran.',
                'tujuan_pembelajaran' => [
                    'Membuat tiga sampel dengan identitas unik dan perlakuan berbeda (kering, lembap, basah).',
                    'Menerapkan prosedur sampling konsisten dan mendokumentasikan metadata lengkap.',
                    'Menjelaskan sumber bias akibat kedalaman probe, batu/kerikil, air, dan heterogenitas media.',
                ],
                'alat_bahan' => [
                    '3 pot/media tanah dan label tahan air (T01-K, T01-L, T01-B)',
                    'Spatula, sarung tangan, alat ukur kedalaman, gelas takar, dan nampan',
                    'Timbangan (bila ada) dan probe sensor',
                ],
                'safety_checklist' => $standardSafetyChecklist,
                'theory_summary' => 'Kualitas rekomendasi agronomi sangat ditentukan oleh kualitas sampel. Wajib mencatat sumber media, jenis media, ukuran pot, waktu, kedalaman probe, dan kondisi air. Tekstur tanah dapat diduga secara sederhana dari rasa/penampakan dengan pengawasan guru, namun bukan pengganti analisis laboratorium. Sampel terlalu jenuh, kerikil, atau posisi probe tidak stabil dapat menimbulkan bias pembacaan.',
                'wiring_pinout' => [],
                'steps' => [
                    ['stepNumber' => 1, 'title' => 'Identifikasi Asal & Kondisi Media', 'instruction' => 'Identifikasi asal dan jenis media tanam, lalu catat ukuran pot serta kondisi awal media.'],
                    ['stepNumber' => 2, 'title' => 'Pembuatan Tiga Perlakuan Terkontrol', 'instruction' => 'Buat perlakuan kering (T01-K), lembap (T01-L), dan basah (T01-B); catat takaran air yang ditambahkan.'],
                    ['stepNumber' => 3, 'title' => 'Pelabelan & Dokumentasi Posisi', 'instruction' => 'Pasang label tahan air pada setiap sampel dan dokumentasikan foto posisi probe.'],
                    ['stepNumber' => 4, 'title' => 'Pengukuran Seragam & Replikasi', 'instruction' => 'Ukur pada kedalaman seragam sesuai manual sensor dan lakukan minimal tiga replikasi per perlakuan.'],
                    ['stepNumber' => 5, 'title' => 'Pembersihan Probe & Penyimpanan Log', 'instruction' => 'Bersihkan probe sesuai manual, tandai pengukuran yang gagal jika ada, dan simpan log pengamatan.'],
                ],
                'rubric' => $standardRubric,
                'lks_questions' => [
                    ['id' => 'q1', 'question' => 'Mengapa tiga pengukuran lebih bermakna daripada satu angka?'],
                    ['id' => 'q2', 'question' => 'Apa yang menyebabkan sampel lembap menunjukkan nilai berbeda walau berasal dari pot sama?'],
                ],
            ],
            [
                'meeting_number' => 5,
                'title' => 'Praktik 2 — Sensor Tanah 7-in-1 dan Mutu Data',
                'subtitle' => 'Minimal 9 baris data sensor lengkap, ringkasan statistik, dan keputusan validasi',
                'duration_minutes' => 135,
                'activity_mode' => 'Praktikum pengukuran + statistik sederhana',
                'badge' => 'Sensor 7-in-1',
                'capaian_pembelajaran' => 'Peserta didik mampu mencatat tujuh parameter sensor tanah beserta satuan aktualnya pada minimal sembilan pembacaan, menghitung statistik dasar, serta mengevaluasi mutu dan keterbatasan data.',
                'tujuan_pembelajaran' => [
                    'Mencatat tujuh parameter (N, P, K, pH, EC, suhu, moisture) dan satuannya pada minimal sembilan pembacaan.',
                    'Menghitung rerata, rentang, dan selisih relatif terhadap alat pembanding bila tersedia.',
                    'Membedakan data valid, data yang perlu diulang, dan data yang memerlukan verifikasi laboratorium.',
                ],
                'alat_bahan' => [
                    'Unit BITANIC Trainer aktif dan 3 sampel media dari sesi 4',
                    'Stopwatch, pH/EC meter pembanding (jika ada), dan kalkulator',
                    'Logbook dan alat pembersih probe sesuai manual',
                ],
                'safety_checklist' => $standardSafetyChecklist,
                'theory_summary' => 'pH menunjukkan tingkat keasaman, EC mengindikasikan konduktivitas larutan, suhu tanah dinyatakan dalam °C, dan moisture mengikuti satuan/indeks firmware. Nilai N/P/K yang tampil merupakan estimasi berbasis kalibrasi perangkat, bukan pengganti analisis laboratorium kimia tanah. Wajib mencatat timestamp, identitas sensor, keadaan sampel, satuan persis dari firmware, dan status anomali (gunakan NA untuk data hilang, bukan nol).',
                'wiring_pinout' => [],
                'steps' => [
                    ['stepNumber' => 1, 'title' => 'Verifikasi Label Unit & Waktu', 'instruction' => 'Verifikasi label unit, firmware, serta waktu perangkat, lalu siapkan sampel K, L, dan B.'],
                    ['stepNumber' => 2, 'title' => 'Pencatatan Minimal 9 Pembacaan', 'instruction' => 'Catat minimal tiga pembacaan untuk masing-masing sampel (K, L, B) setelah angka stabil sesuai manual.'],
                    ['stepNumber' => 3, 'title' => 'Transkripsi 7 Parameter & Satuan', 'instruction' => 'Tuliskan tujuh parameter lengkap dengan satuannya secara persis; jangan mengisi data hilang dengan angka nol.'],
                    ['stepNumber' => 4, 'title' => 'Perhitungan Rerata, Rentang & Outlier', 'instruction' => 'Hitung rerata (jumlah/n) dan rentang (maks–min) dari parameter pilihan serta tandai kemungkinan outlier.'],
                    ['stepNumber' => 5, 'title' => 'Perbandingan Rujukan & Evaluasi NPK', 'instruction' => 'Bandingkan pH/EC ke alat pembanding jika tersedia dan simpulkan keterbatasan hasil estimasi NPK.'],
                ],
                'rubric' => $standardRubric,
                'lks_questions' => [
                    ['id' => 'q1', 'question' => 'Jika NPK melonjak ketika sampel dibasahi, apa hipotesis alternatif selain peningkatan unsur hara?'],
                    ['id' => 'q2', 'question' => 'Mengapa tabel tanpa satuan tidak layak dijadikan dasar rekomendasi?'],
                ],
            ],
            [
                'meeting_number' => 6,
                'title' => 'Praktik 3 — Unsur Hara dan Kebutuhan Nutrisi Tanaman',
                'subtitle' => 'Matriks diagnostik agronomi, sumber rujukan, dan batas keyakinan',
                'duration_minutes' => 135,
                'activity_mode' => 'Praktikum interpretasi agronomi',
                'badge' => 'Nutrisi & Hara',
                'capaian_pembelajaran' => 'Peserta didik mampu menjelaskan peran unsur hara makro/mikro dan faktor ketersediaannya, serta menyusun matriks diagnostik agronomi berbasis data sensor secara hati-hati.',
                'tujuan_pembelajaran' => [
                    'Menjelaskan fungsi N, P, K, unsur sekunder (Ca, Mg, S), dan unsur mikro.',
                    'Membuat tabel hubungan fase tanaman, kebutuhan hara, dan gejala yang mungkin muncul.',
                    'Menyusun interpretasi pH, EC, dan NPK tanpa membuat diagnosis berlebihan.',
                ],
                'alat_bahan' => [
                    'Foto contoh gejala tanaman dan daun sampel sehat/tidak sehat (bila aman)',
                    'Tabel fase tanaman dan literatur/referensi agronomi',
                    'Data pembacaan sensor dari sesi 5',
                ],
                'safety_checklist' => $standardSafetyChecklist,
                'theory_summary' => 'Nitrogen (N) mendukung pertumbuhan vegetatif dan protein, Fosfor (P) berperan dalam transfer energi dan perakaran, Kalium (K) mengatur osmotik dan fisiologi tanaman, sementara unsur sekunder dan mikro tetap esensial. Ketersediaan hara sangat dipengaruhi oleh pH, kelembapan, tekstur, bahan organik, dan EC. Data sensor hanya memberi indikasi awal—rekomendasi pupuk tetap harus mengacu pada kondisi tanaman, uji tanah tervalidasi, label produk, dan agronom.',
                'wiring_pinout' => [],
                'steps' => [
                    ['stepNumber' => 1, 'title' => 'Penentuan Komoditas & Fase', 'instruction' => 'Pilih satu komoditas sekolah dan tentukan fasenya (bibit, vegetatif, atau generatif).'],
                    ['stepNumber' => 2, 'title' => 'Pemetaan Peran Unsur Hara', 'instruction' => 'Identifikasi peran N/P/K serta unsur tambahan dan kemungkinan gejala kekurangan atau kelebihan.'],
                    ['stepNumber' => 3, 'title' => 'Korelasi pH/EC/Moisture Sesi 5', 'instruction' => 'Hubungkan data pH/EC/moisture dari sesi 5 dengan faktor ketersediaan hara tanpa langsung mengonversi ke dosis pupuk.'],
                    ['stepNumber' => 4, 'title' => 'Daftar Hipotesis Penyebab', 'instruction' => 'Susun tiga kemungkinan penyebab gejala dan pemeriksaan lanjutan yang diperlukan.'],
                    ['stepNumber' => 5, 'title' => 'Penyusunan Matriks Rekomendasi', 'instruction' => 'Bangun matriks rekomendasi: tindakan monitor, pemeriksaan ulang, uji lab, atau konsultasi agronom.'],
                ],
                'rubric' => $standardRubric,
                'lks_questions' => [
                    ['id' => 'q1', 'question' => 'Mengapa daun menguning bukan selalu bukti kekurangan nitrogen?'],
                    ['id' => 'q2', 'question' => 'Apa peran pH media terhadap ketersediaan unsur hara?'],
                ],
            ],
            [
                'meeting_number' => 7,
                'title' => 'Praktik 4 — Perhitungan dan Kalender Pemupukan',
                'subtitle' => 'Worksheet perhitungan dan kalender pemupukan berlabel simulasi/aktual',
                'duration_minutes' => 135,
                'activity_mode' => 'Latihan numerik + perencanaan',
                'badge' => 'Pemupukan 4R',
                'capaian_pembelajaran' => 'Peserta didik mampu menerapkan prinsip 4R dalam pemupukan, menghitung kebutuhan pupuk berdasarkan dosis rujukan dan luas/jumlah pot, serta menyusun kalender aplikasi dengan mekanisme persetujuan guru.',
                'tujuan_pembelajaran' => [
                    'Memahami prinsip 4R: right source, right rate, right time, dan right place.',
                    'Menghitung kebutuhan bahan berdasarkan dosis rujukan, luas lahan (m²), atau jumlah pot.',
                    'Membuat jadwal pemupukan lengkap dengan proses persetujuan sebelum aplikasi nyata.',
                ],
                'alat_bahan' => [
                    'Lembar dosis latihan/rujukan dari guru dan label kemasan pupuk',
                    'Kalkulator, timbangan, APD, dan wadah kering',
                    'Pupuk nyata (hanya digunakan jika disetujui dan diawasi guru)',
                ],
                'safety_checklist' => $standardSafetyChecklist,
                'theory_summary' => 'Pemupukan tidak ditentukan langsung dari satu angka NPK sensor, melainkan mengacu pada rekomendasi agronom atau dosis latihan tervalidasi. Kebutuhan pupuk (g) = dosis (g/m²) × luas (m²), atau dikalikan jumlah pot untuk dosis g/pot. Pembagian fraksi termin harus mempertahankan total dosis kecuali ada alasan teknis yang dicatat bersama jenis pupuk, kandungan kemasan, fase tanaman, dan otorisasi guru.',
                'wiring_pinout' => [],
                'steps' => [
                    ['stepNumber' => 1, 'title' => 'Pemilihan Skenario Percobaan', 'instruction' => 'Pilih skenario komoditas dan tentukan luas percobaan atau jumlah pot yang digunakan.'],
                    ['stepNumber' => 2, 'title' => 'Pencatatan Dosis & Status Simulasi', 'instruction' => 'Terima dosis latihan/rujukan dari guru, tulis sumber rujukan serta tandai apakah masih berupa simulasi.'],
                    ['stepNumber' => 3, 'title' => 'Perhitungan Kebutuhan & Termin', 'instruction' => 'Hitung total kebutuhan pupuk (g) dan bagi ke dalam 2–3 termin aplikasi secara konsisten.'],
                    ['stepNumber' => 4, 'title' => 'Penyusunan Kalender Pemupukan', 'instruction' => 'Susun tabel kalender berisi tanggal, fase tanaman, metode, takaran, dan status persetujuan guru.'],
                    ['stepNumber' => 5, 'title' => 'Review Silang & Otorisasi', 'instruction' => 'Lakukan review silang perhitungan antarteman; aplikasi pupuk nyata hanya dengan izin guru dan rekomendasi valid.'],
                ],
                'rubric' => $standardRubric,
                'lks_questions' => [
                    ['id' => 'q1', 'question' => 'Mengapa dosis contoh matematika tidak dapat langsung dipakai semua komoditas?'],
                    ['id' => 'q2', 'question' => 'Apa yang berubah jika satuan dosis diberikan dalam kg/ha?'],
                ],
            ],
            [
                'meeting_number' => 8,
                'title' => 'Praktik 5 — Neraca Air dan Kalender Penyiraman',
                'subtitle' => 'Neraca air, hasil uji debit, dan dua jadwal penyiraman disertai alasan',
                'duration_minutes' => 135,
                'activity_mode' => 'Pengukuran debit + perhitungan',
                'badge' => 'Irigasi & Neraca Air',
                'capaian_pembelajaran' => 'Peserta didik mampu menghitung kebutuhan air tanaman netto dan bruto (ETc), mengukur debit aktual penyiraman, mengonversi volume menjadi durasi, dan menyusun dua skenario jadwal penyiraman.',
                'tujuan_pembelajaran' => [
                    'Menghitung ETc serta kebutuhan air netto dan bruto pada kasus simulasi.',
                    'Mengukur debit air (L/menit) dan mengonversi volume target menjadi lama penyiraman.',
                    'Menguji aturan penyiraman berbasis kelembapan menggunakan ambang simulasi.',
                ],
                'alat_bahan' => [
                    'Gelas ukur / ember, stopwatch, air, dan alat ukur volume',
                    'Data cuaca/ETo, kalkulator, dan unit trainer',
                    'Pompa/katup irigasi (hanya jika tersedia dan lolos inspeksi)',
                ],
                'safety_checklist' => $standardSafetyChecklist,
                'theory_summary' => 'ETc (mm/hari) = ETo × Kc; pada luasan 1 m², kedalaman air 1 mm setara 1 liter. Kebutuhan bruto = kebutuhan netto / efisiensi aplikasi, dengan tetap memperhitungkan hujan efektif dan kapasitas simpan air media. Debit (L/menit) = volume / waktu, sehingga durasi penyiraman = volume target / debit. Ambang kelembapan harus diturunkan dari karakterisasi media, bukan angka seragam untuk semua tanaman.',
                'wiring_pinout' => [],
                'steps' => [
                    ['stepNumber' => 1, 'title' => 'Telaah Parameter Kasus Simulasi', 'instruction' => 'Tinjau parameter latihan (mis. ETo 4 mm/hari, Kc 0,8, luas 2 m², efisiensi 80%, hujan efektif nol).'],
                    ['stepNumber' => 2, 'title' => 'Perhitungan ETc, Netto & Bruto', 'instruction' => 'Hitung nilai ETc (mm/hari), kebutuhan air netto (L/hari), dan kebutuhan bruto (L/hari).'],
                    ['stepNumber' => 3, 'title' => 'Pengukuran Debit Aktual', 'instruction' => 'Ukur debit air manual menggunakan volume dan stopwatch, atau gunakan dataset debit yang disiapkan guru.'],
                    ['stepNumber' => 4, 'title' => 'Penyusunan Dua Jadwal Penyiraman', 'instruction' => 'Susun Jadwal A (tetap) dan Jadwal B (berbasis kelembapan simulasi dan inspeksi) untuk 3 hari pengamatan.'],
                    ['stepNumber' => 5, 'title' => 'Evaluasi Volume & Risiko', 'instruction' => 'Bandingkan total volume air, risiko kekurangan/kelebihan air, dan data yang masih harus diuji.'],
                ],
                'rubric' => $standardRubric,
                'lks_questions' => [
                    ['id' => 'q1', 'question' => 'Bagaimana nilai efisiensi 80% memengaruhi perhitungan bruto?'],
                    ['id' => 'q2', 'question' => 'Mengapa pemicu kelembapan tanpa validasi dapat menyebabkan irigasi berlebihan?'],
                ],
            ],
            [
                'meeting_number' => 9,
                'title' => 'Praktik 6 — Dashboard Touchscreen dan Web Monitoring',
                'subtitle' => 'Wireframe/dashboard mini, lembar uji antarmuka, screenshot atau sketsa, dan log anomali',
                'duration_minutes' => 135,
                'activity_mode' => 'Praktikum antarmuka + audit data',
                'badge' => 'Dashboard & Data',
                'capaian_pembelajaran' => 'Peserta didik mampu menelusuri alur data dari sensor ke touchscreen dan web monitoring, membaca grafik histori serta log anomali, dan mengaudit kejujuran label status data live vs demo/simulasi.',
                'tujuan_pembelajaran' => [
                    'Mendokumentasikan alur data dari sensor sampai panel touchscreen dan aplikasi web.',
                    'Membaca grafik histori, kehilangan data (gap), alarm, dan status koneksi.',
                    'Mengevaluasi kebutuhan antarmuka aplikasi web monitoring pertanian presisi.',
                ],
                'alat_bahan' => [
                    'Panel touchscreen unit trainer dan laptop/browser',
                    'Dataset CSV praktik, koneksi Wi-Fi (bila tersedia)',
                    'Kertas wireframe dan template kebutuhan aplikasi',
                ],
                'safety_checklist' => $standardSafetyChecklist,
                'theory_summary' => 'Dashboard monitoring yang baik wajib menampilkan 7 parameter lengkap dengan satuan, timestamp, status kualitas data, dan sumber data secara transparan. Antarmuka harus memisahkan tegas antara data live, data simulasi/DEMO, data hilang (missing), invalid, dan delayed—tidak boleh menampilkan dummy seolah data sensor aktual. Fitur inti meliputi kontrol akses peran, daftar perangkat, detail sensor, histori, catatan tindakan, ekspor, dan audit aktivitas.',
                'wiring_pinout' => [],
                'steps' => [
                    ['stepNumber' => 1, 'title' => 'Inspeksi Panel & Identitas Data', 'instruction' => 'Catat 7 parameter dan satuannya dari panel, lalu periksa kebenaran waktu dan identitas perangkat.'],
                    ['stepNumber' => 2, 'title' => 'Uji Halaman Web / Prototipe', 'instruction' => 'Uji halaman web monitoring aktual jika tersedia; bila belum, buat sketsa halaman berlabel mode DEMO.'],
                    ['stepNumber' => 3, 'title' => 'Pembuatan Grafik & Penandaan Gap', 'instruction' => 'Buat satu grafik perubahan terhadap waktu dan tandai minimal dua anomali atau gap data.'],
                    ['stepNumber' => 4, 'title' => 'Audit Daftar Kebutuhan UI', 'instruction' => 'Susun daftar kebutuhan antarmuka: login, dashboard, detail perangkat, histori, alarm, jadwal, dan log praktik.'],
                    ['stepNumber' => 5, 'title' => 'Uji Keterbacaan Antarkelompok', 'instruction' => 'Minta anggota kelompok lain menguji keterbacaan antarmuka dan catat rekomendasi perbaikannya.'],
                ],
                'rubric' => $standardRubric,
                'lks_questions' => [
                    ['id' => 'q1', 'question' => 'Apa risiko jika aplikasi menampilkan waktu pengukuran yang salah?'],
                    ['id' => 'q2', 'question' => 'Fitur mana yang perlu hak guru/operator, bukan siswa?'],
                ],
            ],
            [
                'meeting_number' => 10,
                'title' => 'Praktik 7 — Otomasi Irigasi, Aturan Aman dan Uji Gangguan',
                'subtitle' => 'Flowchart state machine, daftar test case, log hasil, dan tindakan korektif',
                'duration_minutes' => 135,
                'activity_mode' => 'Simulasi logika + pengujian',
                'badge' => 'Otomasi & Fail-Safe',
                'capaian_pembelajaran' => 'Peserta didik mampu merancang logika aturan irigasi berbasis validasi sensor dan otorisasi operator, menyusun minimal lima skenario uji gangguan, serta memastikan perilaku fail-safe sistem.',
                'tujuan_pembelajaran' => [
                    'Mendesain aturan pembacaan–validasi–keputusan–aksi–audit.',
                    'Menulis minimal lima test case termasuk sensor error, jaringan putus, dan tangki kosong.',
                    'Menunjukkan mekanisme fail-safe, kontrol manual, dan pencatatan tindakan.',
                ],
                'alat_bahan' => [
                    'Lembar flowchart dan dataset simulasi',
                    'Laptop dan status dummy tank level',
                    'Kontrol manual aktual (hanya jika tersedia dan diawasi guru)',
                ],
                'safety_checklist' => $standardSafetyChecklist,
                'theory_summary' => 'Otomasi hanya boleh berjalan ketika sensor valid, kondisi alat aman, dan operator memiliki otorisasi. Pada aturan latihan, jika moisture di bawah batas yang dikalibrasi DAN tangki cukup DAN perangkat normal, sistem mengusulkan irigasi. Untuk aktuator nyata wajib dilengkapi interlock, batas waktu maksimum, stop manual, dan proteksi dry-run; saat jaringan/sensor putus, sistem harus berhenti aman (fail-safe), bukan menyiram terus-menerus.',
                'wiring_pinout' => [],
                'steps' => [
                    ['stepNumber' => 1, 'title' => 'Perancangan State Machine', 'instruction' => 'Gambar diagram alur state machine: idle → read → validate → decide → action/hold → log.'],
                    ['stepNumber' => 2, 'title' => 'Penetapan Ambang Simulasi', 'instruction' => 'Tetapkan batas ambang hanya sebagai contoh simulasi berdasarkan data karakterisasi media.'],
                    ['stepNumber' => 3, 'title' => 'Penyusunan 5 Test Case Gangguan', 'instruction' => 'Tulis lima skenario uji: kondisi normal, tanah basah, data kosong, koneksi putus, dan tangki kosong.'],
                    ['stepNumber' => 4, 'title' => 'Eksekusi Uji & Pencatatan Hasil', 'instruction' => 'Jalankan data uji dummy dan catat expected vs actual (mode pompa nyata hanya dengan proteksi dan izin guru).'],
                    ['stepNumber' => 5, 'title' => 'Revisi Kondisi Berbahaya', 'instruction' => 'Revisi alur logika bila masih ditemukan kondisi yang berpotensi membuat pompa berjalan terus tanpa batas.'],
                ],
                'rubric' => $standardRubric,
                'lks_questions' => [
                    ['id' => 'q1', 'question' => 'Mengapa sensor invalid harus menghentikan keputusan otomatis?'],
                    ['id' => 'q2', 'question' => 'Apa perbedaan alarm, rekomendasi, dan perintah aktuator?'],
                ],
            ],
            [
                'meeting_number' => 11,
                'title' => 'Praktik 8 — Mini Project Pertanian Presisi Terintegrasi',
                'subtitle' => 'Laporan 3–5 halaman, dataset, demonstrasi, slide presentasi, dan evaluasi keberlanjutan',
                'duration_minutes' => 135,
                'activity_mode' => 'Proyek kelompok + presentasi',
                'badge' => 'Mini Project',
                'capaian_pembelajaran' => 'Peserta didik mampu merancang percobaan perbandingan dua perlakuan dengan variabel kontrol yang adil, mengintegrasikan data sensor, cuaca, serta jadwal air/hara, dan mempresentasikan hasilnya secara jujur.',
                'tujuan_pembelajaran' => [
                    'Merancang percobaan dua perlakuan (A dan B) yang dapat dibandingkan secara adil.',
                    'Mengintegrasikan data sensor, data cuaca, jadwal air/hara, dan log tindakan.',
                    'Menyajikan hasil, keterbatasan, rencana tindak lanjut, serta demonstrasi produk.',
                ],
                'alat_bahan' => [
                    'Unit trainer, pot bibit, dan log pembacaan sensor 7-in-1',
                    'Aplikasi web atau mockup, sumber data cuaca, dan lembar pengamatan',
                    'Kalkulator dan bahan presentasi',
                ],
                'safety_checklist' => $standardSafetyChecklist,
                'theory_summary' => 'Dua kelompok perlakuan wajib memiliki kesetaraan komoditas, media, ukuran pot, umur bibit, pencahayaan, dan masa pengamatan. Pilih satu variabel utama (misal cara penjadwalan air) agar dampak perlakuan dapat diamati jelas. Data 1–2 minggu digunakan untuk mengevaluasi proses dan tren awal dengan menjunjung tinggi kualitas data, keterulangan, keselamatan, dan kejujuran dalam pelaporan keterbatasan.',
                'wiring_pinout' => [],
                'steps' => [
                    ['stepNumber' => 1, 'title' => 'Perumusan Studi & Variabel Kontrol', 'instruction' => 'Rumuskan pertanyaan studi, definisikan perlakuan A dan B, serta tetapkan variabel kontrol yang seragam.'],
                    ['stepNumber' => 2, 'title' => 'Rencana Pengukuran & Peran Tim', 'instruction' => 'Susun rencana pengukuran berkala, jadwal pengairan, aktivitas harian, dan penanggung jawab tiap peran.'],
                    ['stepNumber' => 3, 'title' => 'Integrasi Data & Validasi Guru', 'instruction' => 'Integrasikan log data sensor 7-in-1 dan cuaca untuk menyusun rekomendasi yang divalidasi guru.'],
                    ['stepNumber' => 4, 'title' => 'Kompilasi Grafik & Ringkasan Biaya', 'instruction' => 'Sajikan grafik perkembangan beserta ringkasan pemakaian air/pupuk, biaya, anomali, dan catatan risiko.'],
                    ['stepNumber' => 5, 'title' => 'Demonstrasi & Laporan Teknis', 'instruction' => 'Lakukan demonstrasi 5 menit dan kumpulkan laporan teknis 3–5 halaman beserta rencana evaluasi lanjutan.'],
                ],
                'rubric' => $standardRubric,
                'lks_questions' => [
                    ['id' => 'q1', 'question' => 'Mengapa selisih satu hari pengamatan tidak cukup untuk menyatakan satu sistem lebih produktif?'],
                    ['id' => 'q2', 'question' => 'Bagaimana menguji reprodusibilitas proyek di kelas lain?'],
                ],
            ],
            [
                'meeting_number' => 12,
                'title' => 'Agribisnis, Model Usaha dan Kelayakan Ekonomi',
                'subtitle' => 'Mini BMC, anggaran sederhana, analisis sensitivitas, pitch, dan refleksi etika bisnis',
                'duration_minutes' => 135,
                'activity_mode' => 'Studi kasus bisnis + pitch',
                'badge' => 'Agribisnis & BMC',
                'capaian_pembelajaran' => 'Peserta didik mampu merumuskan nilai tambah pertanian presisi ke dalam model bisnis (Mini BMC), menghitung indikator kelayakan finansial (HPP, margin kotor, BEP, ROI), dan menguji sensitivitas risiko usaha.',
                'tujuan_pembelajaran' => [
                    'Mengidentifikasi segmen pelanggan, masalah, solusi, dan nilai tambah pertanian presisi.',
                    'Menghitung omzet, biaya, HPP, margin kotor, BEP unit, dan ROI sederhana.',
                    'Menyusun mini business model canvas serta pitch 3 menit yang jujur terhadap asumsi dan risiko.',
                ],
                'alat_bahan' => [
                    'Template Business Model Canvas (BMC) sederhana dan kalkulator',
                    'Daftar harga latihan dari guru dan laptop',
                    'Data penggunaan air/pupuk dari mini project sesi 11',
                ],
                'safety_checklist' => $standardSafetyChecklist,
                'theory_summary' => 'Model usaha pertanian presisi mencakup produksi sayuran/hortikultura bernilai tambah, jasa sewa monitoring, layanan dashboard, hingga paket pelatihan. Rumus inti: Omzet = jumlah penjualan × harga; Laba kotor = omzet – HPP; Margin kotor = (laba kotor / omzet) × 100%; BEP unit = biaya tetap / (harga jual/unit – biaya variabel/unit); ROI = (manfaat bersih / investasi) × 100%. Perhitungan harus memisahkan asumsi simulasi dari transaksi aktual dan memasukkan biaya penyusutan alat, listrik, konektivitas, serta risiko gagal panen.',
                'wiring_pinout' => [],
                'steps' => [
                    ['stepNumber' => 1, 'title' => 'Penentuan Produk & Segmen Pelanggan', 'instruction' => 'Pilih produk atau jasa pertanian presisi beserta segmen pelanggannya (petani, sekolah, atau kelompok tani).'],
                    ['stepNumber' => 2, 'title' => 'Penyusunan Proposisi Nilai & Alur Layanan', 'instruction' => 'Susun proposisi nilai pada template BMC serta alur layanan mulai dari akuisisi hingga purna jual.'],
                    ['stepNumber' => 3, 'title' => 'Perhitungan HPP, Margin, BEP & ROI', 'instruction' => 'Hitung biaya tetap, biaya variabel, harga jual, unit terjual, margin kotor, BEP unit, dan ROI sederhana.'],
                    ['stepNumber' => 4, 'title' => 'Uji Sensitivitas Dua Skenario', 'instruction' => 'Simulasikan dua skenario risiko: omzet turun 20% dan biaya variabel naik 15%.'],
                    ['stepNumber' => 5, 'title' => 'Pitching 3 Menit & Etika Bisnis', 'instruction' => 'Sampaikan pitch selama 3 menit dengan memaparkan asumsi, batas data, serta risiko usaha secara transparan.'],
                ],
                'rubric' => $standardRubric,
                'lks_questions' => [
                    ['id' => 'q1', 'question' => 'Mengapa keuntungan di laporan tidak selalu berarti kas tersedia?'],
                    ['id' => 'q2', 'question' => 'Kondisi apa yang membuat bisnis digital farming tidak layak walaupun prototipe berfungsi?'],
                ],
            ],
        ];

        foreach ($modules as $mod) {
            $mod['school_id'] = null;
            $mod['is_global'] = true;
            ModulePracticum::updateOrCreate(
                ['meeting_number' => $mod['meeting_number'], 'school_id' => null],
                $mod
            );
        }
    }
}
