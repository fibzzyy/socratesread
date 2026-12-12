<?php

namespace Database\Seeders\Data;

class DemoDocumentQuestions
{
    /**
     * Kurasi soal Tantangan Socrates (5 Esai Sokratik + 10 Kuis Pilihan Ganda) untuk 8 materi demo.
     * Fokus pada konsep dasar/inti materi (pengertian, fungsi, contoh langsung) serta
     * pemahaman & penerapan konsep (sebab-akibat, perbandingan, studi kasus/hitungan sederhana),
     * tanpa soal hafalan kalimat literal atau rujukan nomor paragraf.
     *
     * @return array<string, array{
     *     questions: array<int, array{sequence: int, skill: string, prompt: string, context: string, hint: string, difficulty: string}>,
     *     quiz_questions: array<int, array{sequence: int, question: string, options: array<int, array{key: string, text: string}>, correct_answer: string, explanation: string}>
     * }>
     */
    public static function all(): array
    {
        return [
            'mtk_pola' => self::mtkPola(),
            'mtk_eksponen' => self::mtkEksponen(),
            'inggris_bias' => self::inggrisBias(),
            'inggris_argument' => self::inggrisArgument(),
            'ipa_ekosistem' => self::ipaEkosistem(),
            'ipa_energi' => self::ipaEnergi(),
            'ips_rempah' => self::ipsRempah(),
            'indo_argumentasi' => self::indoArgumentasi(),
        ];
    }

    private static function mtkPola(): array
    {
        return [
            'questions' => [
                [
                    'sequence' => 1,
                    'skill' => 'Konsep Inti',
                    'difficulty' => 'easy',
                    'prompt' => 'Apa perbedaan mendasar antara aturan pembentukan suku berikutnya pada barisan aritmetika dan barisan geometri?',
                    'context' => 'Jelaskan cara mengenali perubahan nilai antarsuku pada kedua jenis barisan tersebut.',
                    'hint' => 'Barisan aritmetika memiliki selisih (beda) yang tetap dengan penjumlahan atau pengurangan antarsuku, sedangkan barisan geometri memiliki rasio pengali yang tetap antarsuku.',
                ],
                [
                    'sequence' => 2,
                    'skill' => 'Logika Deduktif & Abstraksi',
                    'difficulty' => 'easy',
                    'prompt' => 'Bagaimana proses abstraksi matematis membantu kita mengubah pengamatan pola bilangan menjadi rumus suku ke-n?',
                    'context' => 'Fokuskan pada peralihan dari contoh angka konkret menuju aturan umum.',
                    'hint' => 'Abstraksi matematis mengambil keteraturan tetap dari beberapa suku awal yang diamati, lalu merumuskannya ke dalam pola umum sehingga suku ke-n berapa pun bisa dihitung tanpa mendaftar semua angka.',
                ],
                [
                    'sequence' => 3,
                    'skill' => 'Analisis Pemilihan Model',
                    'difficulty' => 'medium',
                    'prompt' => 'Mengapa menentukan apakah suatu data memiliki selisih tetap atau rasio tetap wajib dilakukan sebelum memilih rumus perhitungan?',
                    'context' => 'Bandingkan risiko kesalahan hasil jika dua model ini tertukar.',
                    'hint' => 'Kesalahan memilih model antara selisih tetap dan rasio tetap menghasilkan prediksi suku yang meleset jauh karena pertumbuhan berbasis perkalian melonjak jauh lebih cepat dibanding penjumlahan tetap.',
                ],
                [
                    'sequence' => 4,
                    'skill' => 'Penerapan Kasus Nyata',
                    'difficulty' => 'medium',
                    'prompt' => 'Berikan satu contoh masalah perencanaan keuangan atau tabungan yang lebih cocok dimodelkan dengan barisan aritmetika dibandingkan geometri, lalu jelaskan alasannya!',
                    'context' => 'Hubungkan dengan sifat penambahan nominal tetap tiap periode.',
                    'hint' => 'Menabung nominal tetap sebesar Rp50.000 setiap minggu cocok dengan barisan aritmetika karena saldo bertambah dengan selisih konstan setiap periode tanpa faktor pengali persen.',
                ],
                [
                    'sequence' => 5,
                    'skill' => 'Evaluasi Penalaran Deduktif',
                    'difficulty' => 'hard',
                    'prompt' => 'Selain membantu menghitung angka, bagaimana pembiasaan logika deduktif dari pola bilangan melatih kualitas pengambilan keputusan siswa dalam menganalisis data?',
                    'context' => 'Tinjau manfaat cara berpikir runtut dan berbasis aturan.',
                    'hint' => 'Logika deduktif membiasakan siswa memeriksa keteraturan dan premis dasar terlebih dahulu sebelum menarik kesimpulan, sehingga proyeksi data lebih objektif dan tidak berdasarkan tebakan.',
                ],
            ],
            'quiz_questions' => [
                [
                    'sequence' => 1,
                    'question' => 'Tujuan utama mempelajari pola bilangan dalam matematika adalah untuk…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Melatih berpikir runtut dalam mengenali keteraturan dan menyusun aturan umum'],
                        ['key' => 'B', 'text' => 'Menghafalkan ribuan deret angka acak tanpa rumus'],
                        ['key' => 'C', 'text' => 'Mengganti seluruh operasi hitung dengan perkiraan bebas'],
                        ['key' => 'D', 'text' => 'Membatasi perhitungan hanya pada bilangan bulat positif kecil'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Pola bilangan melatih penalaran logika deduktif agar siswa mengenali keteraturan angka dan merumuskan aturan umumnya.',
                ],
                [
                    'sequence' => 2,
                    'question' => 'Ciri khas yang menandai suatu barisan termasuk barisan aritmetika adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Rasio pembagian antarsuku selalu sama'],
                        ['key' => 'B', 'text' => 'Selisih atau beda antarsuku berurutan selalu tetap'],
                        ['key' => 'C', 'text' => 'Setiap suku merupakan hasil kuadrat suku sebelumnya'],
                        ['key' => 'D', 'text' => 'Nilai sukunya selalu berubah secara acak setiap langkah'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Barisan aritmetika didefinisikan oleh selisih (beda) yang tetap antara dua suku yang berurutan.',
                ],
                [
                    'sequence' => 3,
                    'question' => 'Manakah barisan bilangan di bawah ini yang merupakan contoh barisan geometri?',
                    'options' => [
                        ['key' => 'A', 'text' => '4, 7, 10, 13, 16'],
                        ['key' => 'B', 'text' => '20, 17, 14, 11, 8'],
                        ['key' => 'C', 'text' => '3, 6, 12, 24, 48'],
                        ['key' => 'D', 'text' => '1, 2, 4, 7, 11'],
                    ],
                    'correct_answer' => 'C',
                    'explanation' => 'Barisan 3, 6, 12, 24, 48 memiliki rasio pengali tetap sebesar 2 dari setiap suku ke suku berikutnya.',
                ],
                [
                    'sequence' => 4,
                    'question' => 'Pada proses abstraksi matematis barisan aritmetika, apa manfaat menarik aturan umum suku ke-n dari contoh khusus?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Menghapus kebutuhan akan suku pertama dan nilai beda'],
                        ['key' => 'B', 'text' => 'Memungkinkan penentuan suku urutan besar secara langsung tanpa mendaftar satu per satu'],
                        ['key' => 'C', 'text' => 'Mengubah barisan aritmetika menjadi data statistik acak'],
                        ['key' => 'D', 'text' => 'Membuat pola hanya berlaku untuk tiga suku pertama saja'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Dengan rumus umum suku ke-n, nilai suku ke-100 atau ke-1000 dapat dihitung cepat tanpa menulis seluruh deret.',
                ],
                [
                    'sequence' => 5,
                    'question' => 'Dalam sebuah gedung pertunjukan, baris pertama memiliki 12 kursi, baris kedua 16 kursi, dan baris ketiga 20 kursi. Berapakah jumlah kursi pada baris ke-6 jika pola tetap berlanjut?',
                    'options' => [
                        ['key' => 'A', 'text' => '24 kursi'],
                        ['key' => 'B', 'text' => '28 kursi'],
                        ['key' => 'C', 'text' => '30 kursi'],
                        ['key' => 'D', 'text' => '32 kursi'],
                    ],
                    'correct_answer' => 'D',
                    'explanation' => 'Ini adalah barisan aritmetika dengan a = 12 dan beda b = 4, sehingga U6 = 12 + (6 - 1) × 4 = 32 kursi.',
                ],
                [
                    'sequence' => 6,
                    'question' => 'Suatu kultur bakteri berjumlah 5 sel pada awal pengamatan dan berlipat dua setiap 1 jam. Mengapa situasi ini harus dimodelkan dengan barisan geometri?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Pertambahannya menggunakan rasio pengali tetap sebesar 2 tiap jam'],
                        ['key' => 'B', 'text' => 'Jumlah sel selalu bertambah tetap sebanyak 5 sel per jam'],
                        ['key' => 'C', 'text' => 'Populasi bakteri menurun secara linear tiap satuan waktu'],
                        ['key' => 'D', 'text' => 'Nilai awal bakteri tidak berpengaruh terhadap jam berikutnya'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Pelipatan dua kali tiap jam menunjukkan faktor pengali (rasio) yang konstan, ciri utama barisan geometri.',
                ],
                [
                    'sequence' => 7,
                    'question' => 'Jika seorang siswa menyisihkan uang saku sebesar Rp10.000 pada minggu pertama, lalu menambah setorannya Rp2.000 lebih banyak setiap minggu (Rp12.000, Rp14.000, dst.), model pola apa yang terjadi?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Barisan geometri dengan rasio 2'],
                        ['key' => 'B', 'text' => 'Barisan aritmetika dengan beda +Rp2.000'],
                        ['key' => 'C', 'text' => 'Pola acak yang tidak dapat dirumuskan'],
                        ['key' => 'D', 'text' => 'Peluruhan eksponensial dengan basis 0,5'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Penambahan nominal yang konstan sebesar Rp2.000 per minggu membentuk barisan aritmetika.',
                ],
                [
                    'sequence' => 8,
                    'question' => 'Apa dampak langsung jika seseorang keliru memakai model aritmetika untuk memprediksi data yang sebenarnya tumbuh secara geometri?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Hasil prediksi tetap persis sama untuk seluruh suku'],
                        ['key' => 'B', 'text' => 'Model menjadi jauh lebih akurat untuk jangka panjang'],
                        ['key' => 'C', 'text' => 'Perkiraan untuk periode mendatang akan jauh lebih rendah dari kenyataan'],
                        ['key' => 'D', 'text' => 'Suku pertama otomatis berubah menjadi nol'],
                    ],
                    'correct_answer' => 'C',
                    'explanation' => 'Pertumbuhan geometri melipatgandakan nilai dengan rasio, sehingga pertumbuhan nyatanya jauh lebih cepat daripada penjumlahan konstan.',
                ],
                [
                    'sequence' => 9,
                    'question' => 'Langkah pertama yang paling tepat dilakukan sebelum menghitung suku ke-20 dari deret 5, 15, 45, 135, … adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Langsung menjumlahkan semua angka dengan selisih 10'],
                        ['key' => 'B', 'text' => 'Menguji apakah antar sukunya memiliki selisih tetap atau rasio pengali tetap'],
                        ['key' => 'C', 'text' => 'Mengubah semua angka menjadi bilangan genap terlebih dahulu'],
                        ['key' => 'D', 'text' => 'Menghilangkan suku pertama agar perhitungannya lebih pendek'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Mengidentifikasi pola (apakah beda tetap atau rasio tetap) menentukan pemilihan rumus yang tepat (rasio r = 3).',
                ],
                [
                    'sequence' => 10,
                    'question' => 'Bagaimana penalaran deduktif diterapkan saat siswa menganalisis tren data statistik berkala?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Menarik simpulan umum berdasar asumsi tanpa memeriksa data historis'],
                        ['key' => 'B', 'text' => 'Menguji keteraturan pola yang ditemukan untuk memproyeksikan nilai periode berikutnya secara logis'],
                        ['key' => 'C', 'text' => 'Mengabaikan data yang tidak sesuai dengan tebakan awal'],
                        ['key' => 'D', 'text' => 'Memilih rumus terpanjang tanpa memperhatikan sifat pertumbuhannya'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Penalaran deduktif memakai aturan pola yang telah teridentifikasi untuk menurunkan prediksi periode berikutnya secara runtut.',
                ],
            ],
        ];
    }

    private static function mtkEksponen(): array
    {
        return [
            'questions' => [
                [
                    'sequence' => 1,
                    'skill' => 'Konsep Fungsi Eksponen',
                    'difficulty' => 'easy',
                    'prompt' => 'Pada persamaan f(x) = a · b^x, jelaskan peran masing-masing komponen a dan b dalam menggambarkan perubahan suatu data!',
                    'context' => 'Fokuskan pada arti nilai awal serta pengaruh besar kecilnya basis.',
                    'hint' => 'Nilai a menunjukkan besaran awal data saat x = 0, sedangkan basis b menentukan faktor pengali perubahan tiap langkah—apakah data mengalami pertumbuhan (b > 1) atau peluruhan (0 < b < 1).',
                ],
                [
                    'sequence' => 2,
                    'skill' => 'Perbandingan Pertumbuhan',
                    'difficulty' => 'easy',
                    'prompt' => 'Apa perbedaan utama antara pertumbuhan linear dan pertumbuhan eksponensial jika keduanya diamati dari waktu ke waktu?',
                    'context' => 'Bandingkan laju pertambahannya pada setiap interval waktu.',
                    'hint' => 'Pertumbuhan linear bertambah dengan jumlah konstan tiap interval waktu, sedangkan pertumbuhan eksponensial bertambah sebanding dengan nilai saat itu melalui faktor pengali sehingga kurvanya menanjak makin curam.',
                ],
                [
                    'sequence' => 3,
                    'skill' => 'Analisis Peluruhan',
                    'difficulty' => 'medium',
                    'prompt' => 'Mengapa saat nilai basis memenuhi 0 < b < 1, fungsi f(x) = a · b^x tidak pernah menghasilkan nilai nol meskipun terus mengalami penurunan?',
                    'context' => 'Hubungkan dengan sifat perkalian berulang bilangan pecahan positif.',
                    'hint' => 'Mengalikan bilangan positif berulang kali dengan pecahan positif antara 0 dan 1 akan terus memperkecil nilainya mendekati nol, tetapi tidak pernah mencapai nol atau menjadi negatif.',
                ],
                [
                    'sequence' => 4,
                    'skill' => 'Penerapan Kasus Nyata',
                    'difficulty' => 'medium',
                    'prompt' => 'Mengapa fenomena bunga majemuk perbankan dan penyebaran informasi viral di media sosial sama-sama termasuk contoh pertumbuhan eksponensial?',
                    'context' => 'Analisis kesamaan mekanisme penggandaan pada kedua contoh tersebut.',
                    'hint' => 'Keduanya mengalami pertambahan yang bergantung pada jumlah saat ini—bunga dihitung dari saldo berjalan yang terus membesar, dan jumlah pembagi konten berlipat mengikuti banyaknya pengguna yang sudah menerimanya.',
                ],
                [
                    'sequence' => 5,
                    'skill' => 'Literasi Data Kritis',
                    'difficulty' => 'hard',
                    'prompt' => 'Mengapa keliru menganggap tren eksponensial sebagai tren linear atau tertipu grafik berskala tidak merata bisa berakibat fatal dalam perencanaan keuangan maupun publik?',
                    'context' => 'Evaluasi dampaknya terhadap ketepatan antisipasi dan pengambilan keputusan.',
                    'hint' => 'Kesalahan menafsirkan pertumbuhan eksponensial sebagai linear membuat seseorang meremehkan lonjakan utang berbunga majemuk atau kecepatan penyebaran krisis di periode akhir, sehingga langkah mitigasi terlambat.',
                ],
            ],
            'quiz_questions' => [
                [
                    'sequence' => 1,
                    'question' => 'Ciri utama yang membedakan fungsi eksponen dari fungsi linear adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Laju perubahan besarannya sebanding dengan nilai saat itu melalui faktor pengali tetap'],
                        ['key' => 'B', 'text' => 'Nilainya selalu bertambah dalam nominal yang sama setiap satuan waktu'],
                        ['key' => 'C', 'text' => 'Variabel x berada pada koefisien pengali, bukan sebagai pangkat'],
                        ['key' => 'D', 'text' => 'Grafiknya selalu berbentuk garis lurus mendatar'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Pada fungsi eksponen, perubahan nilai menggandakan besaran yang ada saat itu dengan faktor basis tetap.',
                ],
                [
                    'sequence' => 2,
                    'question' => 'Dalam rumus umum fungsi eksponen f(x) = a · b^x, huruf a melambangkan…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Batas maksimum kurva saat x tak hingga'],
                        ['key' => 'B', 'text' => 'Nilai awal besaran pada saat x = 0'],
                        ['key' => 'C', 'text' => 'Lama waktu peluruhan terjadi'],
                        ['key' => 'D', 'text' => 'Selisih pengurangan konstan tiap tahap'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Saat x = 0, b^0 = 1 sehingga f(0) = a, yang merupakan titik awal data.',
                ],
                [
                    'sequence' => 3,
                    'question' => 'Manakah nilai basis b pada fungsi f(x) = 100 · b^x yang menggambarkan pertumbuhan paling cepat?',
                    'options' => [
                        ['key' => 'A', 'text' => 'b = 0,25'],
                        ['key' => 'B', 'text' => 'b = 0,8'],
                        ['key' => 'C', 'text' => 'b = 1,2'],
                        ['key' => 'D', 'text' => 'b = 3'],
                    ],
                    'correct_answer' => 'D',
                    'explanation' => 'Pertumbuhan terjadi jika b > 1, dan semakin besar nilai b semakin curam pula lonjakan pertumbuhannya.',
                ],
                [
                    'sequence' => 4,
                    'question' => 'Jika massa zat radioaktif mula-mula adalah 80 gram dan meluruh setengahnya setiap 1 hari (f(x) = 80 · (0,5)^x), berapa gram sisa zat setelah 3 hari?',
                    'options' => [
                        ['key' => 'A', 'text' => '40 gram'],
                        ['key' => 'B', 'text' => '20 gram'],
                        ['key' => 'C', 'text' => '10 gram'],
                        ['key' => 'D', 'text' => '5 gram'],
                    ],
                    'correct_answer' => 'C',
                    'explanation' => 'Untuk x = 3, f(3) = 80 × (0,5)^3 = 80 × 0,125 = 10 gram.',
                ],
                [
                    'sequence' => 5,
                    'question' => 'Contoh fenomena nyata di bidang keuangan yang mengikuti pola pertumbuhan eksponensial adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Cicilan pokok pinjaman tanpa bunga'],
                        ['key' => 'B', 'text' => 'Bunga majemuk pada tabungan atau investasi jangka panjang'],
                        ['key' => 'C', 'text' => 'Gaji bulanan tetap tanpa bonus tahunan'],
                        ['key' => 'D', 'text' => 'Pemotongan biaya administrasi rekening dengan nominal konstan'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Bunga majemuk menghitung bunga dari total saldo pokok plus bunga sebelumnya, sehingga nilainya tumbuh eksponensial.',
                ],
                [
                    'sequence' => 6,
                    'question' => 'Suatu fungsi memiliki persamaan f(x) = 500 · (0,8)^x. Bentuk perubahan data yang ditunjukkan oleh fungsi tersebut adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Peluruhan nilai sebesar 20% di setiap kenaikan 1 satuan x'],
                        ['key' => 'B', 'text' => 'Pertumbuhan nilai sebesar 80% di setiap satuan x'],
                        ['key' => 'C', 'text' => 'Penurunan konstan sebesar 80 satuan tiap langkah'],
                        ['key' => 'D', 'text' => 'Nilai konstan sebesar 500 untuk semua nilai x'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Basis 0,8 berada di rentang 0 < b < 1, artinya hanya 80% nilai yang tersisa tiap langkah (meluruh 20%).',
                ],
                [
                    'sequence' => 7,
                    'question' => 'Mengapa pada fase awal pertumbuhan eksponensial dan linear terlihat hampir mirip, tetapi berbeda jauh setelah beberapa periode?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Karena fungsi linear berhenti bertambah setelah periode kelima'],
                        ['key' => 'B', 'text' => 'Karena efek penggandaan berulang pada eksponen membuat pertambahannya makin lama makin besar'],
                        ['key' => 'C', 'text' => 'Karena nilai awal fungsi eksponen selalu lebih besar'],
                        ['key' => 'D', 'text' => 'Karena grafik linear tidak dapat digambarkan pada koordinat Kartesius'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Efek pengganda (compounding) menyebabkan selisih kenaikan tiap langkah terus membesar seiring membesarnya nilai total.',
                ],
                [
                    'sequence' => 8,
                    'question' => 'Sebuah aplikasi mencatat 100 pengguna aktif pada bulan awal dan jumlahnya bertambah menjadi 2 kali lipat setiap bulan. Berapa pengguna aktif pada bulan ke-4 (setelah 4 kali penggandaan)?',
                    'options' => [
                        ['key' => 'A', 'text' => '400 pengguna'],
                        ['key' => 'B', 'text' => '800 pengguna'],
                        ['key' => 'C', 'text' => '1.600 pengguna'],
                        ['key' => 'D', 'text' => '3.200 pengguna'],
                    ],
                    'correct_answer' => 'C',
                    'explanation' => 'Setelah 4 kali penggandaan: f(4) = 100 × 2^4 = 100 × 16 = 1.600 pengguna.',
                ],
                [
                    'sequence' => 9,
                    'question' => 'Sikap kritis yang perlu dilakukan ketika membaca grafik pertumbuhan data di berita atau laporan media adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Hanya melihat kemiringan garis sekilas tanpa memeriksa angka sumbu'],
                        ['key' => 'B', 'text' => 'Memeriksa konsistensi skala sumbu dan nilai basis pertumbuhannya'],
                        ['key' => 'C', 'text' => 'Menganggap semua kurva naik pasti berbentuk linear'],
                        ['key' => 'D', 'text' => 'Mengabaikan titik awal data pada grafik'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Skala sumbu yang tidak merata bisa menyamarkan lonjakan eksponensial atau melebih-lebihkan tren kecil.',
                ],
                [
                    'sequence' => 10,
                    'question' => 'Dampak negatif jika sebuah perusahaan memproyeksikan biaya infrastruktur server secara linear padahal pertumbuhan penggunanya bersifat eksponensial adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Anggaran dan kapasitas sistem berisiko kewalahan karena lonjakan kebutuhan jauh melampaui perkiraan'],
                        ['key' => 'B', 'text' => 'Biaya infrastruktur akan turun menjadi nol secara otomatis'],
                        ['key' => 'C', 'text' => 'Jumlah pengguna akan berhenti bertambah mengikuti perkiraan linear'],
                        ['key' => 'D', 'text' => 'Tidak ada perbedaan antara kedua proyeksi tersebut'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Proyeksi linear meremehkan lonjakan kebutuhan dari pertumbuhan eksponensial sehingga kapasitas dan anggaran mudah meleset.',
                ],
            ],
        ];
    }

    private static function inggrisBias(): array
    {
        return [
            'questions' => [
                [
                    'sequence' => 1,
                    'skill' => 'Core Concept',
                    'difficulty' => 'easy',
                    'prompt' => 'What is the core difference between passive literal translation and active critical reading when analyzing an English article?',
                    'context' => 'Compare what each reading approach focuses on.',
                    'hint' => 'Literal translation only converts vocabulary word-for-word, whereas critical reading questions the author’s purpose, tone, word choice, and underlying evidence.',
                ],
                [
                    'sequence' => 2,
                    'skill' => 'Fact vs Opinion',
                    'difficulty' => 'easy',
                    'prompt' => 'How do word connotations and tone reveal whether a writer is stating an objective fact or expressing a subjective opinion?',
                    'context' => 'Give a brief example of neutral versus emotionally loaded wording.',
                    'hint' => 'Objective facts use neutral, verifiable language, while subjective opinions often rely on emotionally charged adjectives or value-laden phrasing that nudges the reader toward a stance.',
                ],
                [
                    'sequence' => 3,
                    'skill' => 'Detecting Selective Bias',
                    'difficulty' => 'medium',
                    'prompt' => 'Why can an article still be biased even when all the statistics it cites are factually accurate?',
                    'context' => 'Consider the concept of selective evidence and omitted counterarguments.',
                    'hint' => 'An author can cherry-pick real statistics that support only one viewpoint while omitting counterevidence or alternative perspectives, creating a misleading impression of balance.',
                ],
                [
                    'sequence' => 4,
                    'skill' => 'Practical Evaluation',
                    'difficulty' => 'medium',
                    'prompt' => 'When comparing two international news reports on the same economic policy, what concrete checks should a student run to decide which report is more balanced?',
                    'context' => 'Apply multiple-viewpoint checking and source inspection.',
                    'hint' => 'Check whether each article quotes both proponents and critics, uses neutral attribution rather than loaded verbs, and provides full context behind cited numbers.',
                ],
                [
                    'sequence' => 5,
                    'skill' => 'Academic Writing Transfer',
                    'difficulty' => 'hard',
                    'prompt' => 'How does practicing critical reading directly improve a student’s own paraphrasing skills and evidence-based argumentation in essays and debates?',
                    'context' => 'Connect analytical reading habits with stronger writing.',
                    'hint' => 'Readers trained to spot author intent and evidence quality understand ideas deeply enough to restate them accurately in their own words and back their own claims with balanced proof.',
                ],
            ],
            'quiz_questions' => [
                [
                    'sequence' => 1,
                    'question' => 'What does critical reading primarily require a reader to do while reading an English text?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Actively question why the author selected specific words, claims, and evidence'],
                        ['key' => 'B', 'text' => 'Translate every sentence literally into Indonesian without checking context'],
                        ['key' => 'C', 'text' => 'Memorize every proper noun mentioned in the article'],
                        ['key' => 'D', 'text' => 'Accept the author’s conclusion as soon as it appears in print'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Critical reading involves actively evaluating the writer’s choices, purpose, and evidence rather than passive translation.',
                ],
                [
                    'sequence' => 2,
                    'question' => 'Which clue most reliably helps readers distinguish a subjective opinion from a verified fact?',
                    'options' => [
                        ['key' => 'A', 'text' => 'The total word count of the article'],
                        ['key' => 'B', 'text' => 'Word connotations, author tone, and whether claims can be independently verified'],
                        ['key' => 'C', 'text' => 'Whether the article contains bold subheadings'],
                        ['key' => 'D', 'text' => 'The nationality of the publisher alone'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Analyzing connotation, tone, and verifiability exposes personal judgment versus objective fact.',
                ],
                [
                    'sequence' => 3,
                    'question' => 'What does "selective evidence" mean in the context of author bias?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Presenting data from multiple opposing viewpoints equally'],
                        ['key' => 'B', 'text' => 'Using only peer-reviewed scholarly journals'],
                        ['key' => 'C', 'text' => 'Highlighting facts that favor one side while leaving out counterarguments'],
                        ['key' => 'D', 'text' => 'Removing all statistics to keep an article brief'],
                    ],
                    'correct_answer' => 'C',
                    'explanation' => 'Selective evidence (cherry-picking) hides opposing data to steer readers toward a predetermined stance.',
                ],
                [
                    'sequence' => 4,
                    'question' => 'Compare these two headlines about a new school rule: (1) "District Updates Attendance Policy" vs. (2) "District Imposes Harsh Crackdown on Students." Which rhetorical element signals bias in Headline 2?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Neutral administrative terminology'],
                        ['key' => 'B', 'text' => 'Loaded word connotations such as "imposes" and "harsh crackdown"'],
                        ['key' => 'C', 'text' => 'Direct statistical evidence from school records'],
                        ['key' => 'D', 'text' => 'Balanced representation of parents and teachers'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Words like "harsh crackdown" carry strong emotional connotation designed to frame the policy negatively.',
                ],
                [
                    'sequence' => 5,
                    'question' => 'Why should a reader check if multiple viewpoints are represented in a news report?',
                    'options' => [
                        ['key' => 'A', 'text' => 'To measure how balanced and objective the reporting really is'],
                        ['key' => 'B', 'text' => 'To prove that every issue has only one valid answer'],
                        ['key' => 'C', 'text' => 'To avoid reading any supporting statistics'],
                        ['key' => 'D', 'text' => 'To replace critical analysis with literal translation'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Evaluating whether counterarguments and diverse voices appear reveals how fair and complete a piece is.',
                ],
                [
                    'sequence' => 6,
                    'question' => 'An editorial cites one positive survey about remote work but ignores three studies showing collaboration challenges. What weakness does this show?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Strong paraphrasing technique'],
                        ['key' => 'B', 'text' => 'Neutral academic tone'],
                        ['key' => 'C', 'text' => 'One-sided bias through omitted counterevidence'],
                        ['key' => 'D', 'text' => 'Literal translation error'],
                    ],
                    'correct_answer' => 'C',
                    'explanation' => 'Omitting credible counterevidence skews the reader’s understanding toward a single viewpoint.',
                ],
                [
                    'sequence' => 7,
                    'question' => 'Which habit directly strengthens a student’s ability to paraphrase English sources accurately?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Swapping only one or two synonyms while keeping the exact sentence structure'],
                        ['key' => 'B', 'text' => 'Understanding the core argument and evidence first before restating it in fresh words'],
                        ['key' => 'C', 'text' => 'Copying full sentences without quotation marks'],
                        ['key' => 'D', 'text' => 'Skipping the author’s main claim to save time'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'True paraphrasing comes from grasping the underlying idea through critical questioning and expressing it independently.',
                ],
                [
                    'sequence' => 8,
                    'question' => 'Which sentence below is a verifiable fact rather than a subjective opinion?',
                    'options' => [
                        ['key' => 'A', 'text' => 'The city’s new library is the most inspiring building ever constructed.'],
                        ['key' => 'B', 'text' => 'According to municipal records, public library visits rose by 18% in 2025.'],
                        ['key' => 'C', 'text' => 'Students clearly dislike reading long essays during morning classes.'],
                        ['key' => 'D', 'text' => 'Modern journalism has completely lost its sense of responsibility.'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'An 18% increase recorded in municipal data can be checked objectively, unlike value judgments such as "most inspiring."',
                ],
                [
                    'sequence' => 9,
                    'question' => 'In spoken debates, how does critical reading training give a speaker an advantage?',
                    'options' => [
                        ['key' => 'A', 'text' => 'It helps the speaker form evidence-based claims and spot weak assumptions in opponents’ sources'],
                        ['key' => 'B', 'text' => 'It teaches the speaker to speak faster without citing any sources'],
                        ['key' => 'C', 'text' => 'It eliminates the need to respond to counterarguments'],
                        ['key' => 'D', 'text' => 'It relies on emotional tone instead of logical support'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Critical questioning sharpens both evidence evaluation and rebuttals against biased claims.',
                ],
                [
                    'sequence' => 10,
                    'question' => 'What is the main risk of reading scholarly or international news only through literal word-by-word translation?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Readers gain too much awareness of subtle rhetorical tone'],
                        ['key' => 'B', 'text' => 'Readers may miss implied bias, nuance, and unsupported claims beneath fluent wording'],
                        ['key' => 'C', 'text' => 'Every source automatically becomes completely objective'],
                        ['key' => 'D', 'text' => 'Statistics become easier to verify without checking sources'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Word-by-word translation grasps surface vocabulary but misses tone, connotation, and selective framing.',
                ],
            ],
        ];
    }

    private static function inggrisArgument(): array
    {
        return [
            'questions' => [
                [
                    'sequence' => 1,
                    'skill' => 'Essay Structure',
                    'difficulty' => 'easy',
                    'prompt' => 'What are the essential building blocks that make an argumentative essay persuasive and credible?',
                    'context' => 'Include the thesis, supporting evidence, and counterarguments.',
                    'hint' => 'A strong argumentative essay combines a clear thesis statement, credible reasoning with verifiable evidence, and a fair response to counterarguments.',
                ],
                [
                    'sequence' => 2,
                    'skill' => 'Concept Comparison',
                    'difficulty' => 'easy',
                    'prompt' => 'Why do logical fallacies often sound convincing on the surface even though their reasoning fails under closer inspection?',
                    'context' => 'Consider emotional appeal or simplified distortion.',
                    'hint' => 'Fallacies disguise weak logic using dramatic generalizations, distorted opponent stances, or personal attacks that appeal to quick reactions instead of valid evidence.',
                ],
                [
                    'sequence' => 3,
                    'skill' => 'Distinguishing Fallacies',
                    'difficulty' => 'medium',
                    'prompt' => 'Compare a strawman fallacy with a fair rebuttal of a counterargument. How can readers tell the two apart?',
                    'context' => 'Focus on whether the opposing view is represented accurately.',
                    'hint' => 'A fair rebuttal represents the opponent’s strongest, real position before answering it with evidence, whereas a strawman exaggerates or distorts that position into an easy target.',
                ],
                [
                    'sequence' => 4,
                    'skill' => 'Case Analysis',
                    'difficulty' => 'medium',
                    'prompt' => 'Suppose a writer argues: "Two students in my class forgot their homework while using tablets, so digital devices ruin academic discipline everywhere." Which fallacy is this, and how should the claim be corrected?',
                    'context' => 'Identify the flawed leap in sample size and suggest evidence-based phrasing.',
                    'hint' => 'This is a hasty generalization because a broad rule is drawn from two isolated cases; a valid claim requires broader study data and careful qualification.',
                ],
                [
                    'sequence' => 5,
                    'skill' => 'Media Literacy Impact',
                    'difficulty' => 'hard',
                    'prompt' => 'How does recognizing ad hominem attacks and hasty generalizations help citizens engage more constructively in public media discussions?',
                    'context' => 'Evaluate effects on both media consumption and personal writing.',
                    'hint' => 'Spotting these fallacies shifts attention back from personal insults or anecdotal outrage toward verifiable evidence, improving both media judgment and civic debate quality.',
                ],
            ],
            'quiz_questions' => [
                [
                    'sequence' => 1,
                    'question' => 'What is the main role of a thesis statement in an argumentative essay?',
                    'options' => [
                        ['key' => 'A', 'text' => 'To state the writer’s central claim clearly so supporting arguments stay focused'],
                        ['key' => 'B', 'text' => 'To list personal insults against people who disagree'],
                        ['key' => 'C', 'text' => 'To replace all verifiable evidence with brief anecdotes'],
                        ['key' => 'D', 'text' => 'To keep the writer’s opinion hidden until the final page'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'A clear thesis anchors the entire essay by defining the position that reasoning and evidence must support.',
                ],
                [
                    'sequence' => 2,
                    'question' => 'Why do strong argumentative writers address counterarguments respectfully?',
                    'options' => [
                        ['key' => 'A', 'text' => 'To weaken their own thesis deliberately'],
                        ['key' => 'B', 'text' => 'To demonstrate depth of understanding and strengthen credibility'],
                        ['key' => 'C', 'text' => 'To avoid giving any credible reasoning'],
                        ['key' => 'D', 'text' => 'To make the essay read like a personal attack'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Engaging counterarguments fairly shows that the writer has examined the issue from multiple angles.',
                ],
                [
                    'sequence' => 3,
                    'question' => 'Which definition accurately describes a hasty generalization?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Using peer-reviewed studies from a large population'],
                        ['key' => 'B', 'text' => 'Drawing a sweeping broad conclusion from only one or two isolated cases'],
                        ['key' => 'C', 'text' => 'Summarizing an opponent’s point accurately before answering it'],
                        ['key' => 'D', 'text' => 'Citing verified statistical averages across ten years'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Hasty generalization leaps from insufficient, tiny examples to an overly broad rule.',
                ],
                [
                    'sequence' => 4,
                    'question' => 'What happens in a strawman fallacy?',
                    'options' => [
                        ['key' => 'A', 'text' => 'A writer supports a claim using reliable historical records'],
                        ['key' => 'B', 'text' => 'A writer shifts focus to an opponent’s appearance instead of their idea'],
                        ['key' => 'C', 'text' => 'A writer distorts an opponent’s stance into an extreme version that is easier to attack'],
                        ['key' => 'D', 'text' => 'A writer agrees completely with every opposing viewpoint'],
                    ],
                    'correct_answer' => 'C',
                    'explanation' => 'A strawman misrepresents the other side’s actual claim to knock down an exaggerated caricature.',
                ],
                [
                    'sequence' => 5,
                    'question' => 'Read this statement: "We cannot trust Maya’s proposal on urban transit because she failed her driving test once." What logical fallacy is being used?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Ad hominem attack'],
                        ['key' => 'B', 'text' => 'Hasty generalization'],
                        ['key' => 'C', 'text' => 'Verifiable counterargument'],
                        ['key' => 'D', 'text' => 'Empirical citation'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Attacking Maya personally instead of evaluating the merits of her transit proposal is an ad hominem fallacy.',
                ],
                [
                    'sequence' => 6,
                    'question' => 'Read this claim: "My neighbor’s electric bike broke down last month, proving all electric vehicles are unreliable." Which flaw weakens this reasoning?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Strawman distortion'],
                        ['key' => 'B', 'text' => 'Hasty generalization from a single isolated example'],
                        ['key' => 'C', 'text' => 'Overuse of counterarguments'],
                        ['key' => 'D', 'text' => 'Excessive academic citations'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Concluding that all electric vehicles are unreliable based on one neighbor’s bike is a hasty generalization.',
                ],
                [
                    'sequence' => 7,
                    'question' => 'Person A proposes extending library hours on weekends. Person B replies: "So you want librarians to work nonstop with zero days off?" Which fallacy does Person B commit?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Strawman fallacy'],
                        ['key' => 'B', 'text' => 'Valid thesis defense'],
                        ['key' => 'C', 'text' => 'Ad hominem praise'],
                        ['key' => 'D', 'text' => 'Statistical verification'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Person B twists a reasonable request (weekend library hours) into an extreme, absurd claim (zero days off).',
                ],
                [
                    'sequence' => 8,
                    'question' => 'Which element turns a simple opinion into a sound academic argument?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Strong emotional adjectives without data'],
                        ['key' => 'B', 'text' => 'Credible reasoning backed by verifiable evidence and logical links'],
                        ['key' => 'C', 'text' => 'Dismissing every alternative perspective as silly'],
                        ['key' => 'D', 'text' => 'Repeating the same claim three times in different fonts'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Sound argumentation relies on logic and checkable evidence connecting reasons to the thesis.',
                ],
                [
                    'sequence' => 9,
                    'question' => 'How does learning to detect logical fallacies benefit a student in everyday life outside essay tests?',
                    'options' => [
                        ['key' => 'A', 'text' => 'It stops the student from ever reading news online'],
                        ['key' => 'B', 'text' => 'It helps evaluate persuasive ads, social media posts, and debates critically'],
                        ['key' => 'C', 'text' => 'It guarantees every personal opinion needs zero evidence'],
                        ['key' => 'D', 'text' => 'It replaces factual research with quick emotional reactions'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Fallacy awareness acts as a filter against misleading persuasion in media and everyday debate.',
                ],
                [
                    'sequence' => 10,
                    'question' => 'If a peer-reviewed draft relies on an ad hominem remark in paragraph 3, what is the best revision?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Add another personal criticism to sound bolder'],
                        ['key' => 'B', 'text' => 'Remove the personal attack and critique the opposing claim using data and logic'],
                        ['key' => 'C', 'text' => 'Delete the thesis statement completely'],
                        ['key' => 'D', 'text' => 'Replace the paragraph with an unrelated personal story'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Replacing personal attacks with evidence-based critique restores logical credibility.',
                ],
            ],
        ];
    }

    private static function ipaEkosistem(): array
    {
        return [
            'questions' => [
                [
                    'sequence' => 1,
                    'skill' => 'Komponen Ekosistem',
                    'difficulty' => 'easy',
                    'prompt' => 'Bagaimana interaksi antara komponen biotik dan abiotik memungkinkan sebuah ekosistem bertahan dan berfungsi?',
                    'context' => 'Berikan contoh hubungan timbal balik keduanya di alam.',
                    'hint' => 'Komponen abiotik seperti cahaya matahari, air, dan nutrien tanah menopang kehidupan produsen dan organisme lain (biotik), sementara aktivitas makhluk hidup ikut memengaruhi kualitas tanah, udara, dan air.',
                ],
                [
                    'sequence' => 2,
                    'skill' => 'Aliran Energi',
                    'difficulty' => 'easy',
                    'prompt' => 'Mengapa energi yang mengalir dari produsen menuju konsumen puncak semakin berkurang di setiap tingkat trofik?',
                    'context' => 'Jelaskan ke mana sebagian besar energi tersebut digunakan atau dilepaskan.',
                    'hint' => 'Sebagian besar energi pada tiap tingkat trofik dipakai untuk proses metabolisme, gerak, dan pertumbuhan makhluk hidup serta dilepaskan ke lingkungan sebagai panas, sehingga hanya sebagian kecil yang tersimpan untuk tingkat berikutnya.',
                ],
                [
                    'sequence' => 3,
                    'skill' => 'Peran Dekomposer',
                    'difficulty' => 'medium',
                    'prompt' => 'Apa yang akan terjadi pada kesuburan tanah dan kelangsungan produsen apabila seluruh dekomposer (bakteri dan jamur) di suatu hutan tiba-tiba musnah?',
                    'context' => 'Analisis terputusnya siklus daur ulang materi organik.',
                    'hint' => 'Sisa daun dan bangkai makhluk hidup akan menumpuk tanpa terurai, sehingga nutrien mineral tidak kembali ke tanah dan tumbuhan (produsen) akan kekurangan unsur hara untuk tumbuh.',
                ],
                [
                    'sequence' => 4,
                    'skill' => 'Perbandingan Jaring Makanan',
                    'difficulty' => 'medium',
                    'prompt' => 'Mengapa jaring makanan yang kompleks umumnya membuat ekosistem lebih tahan terhadap gangguan dibandingkan rantai makanan tunggal yang sederhana?',
                    'context' => 'Hubungkan dengan ketersediaan alternatif sumber makanan.',
                    'hint' => 'Dalam jaring makanan kompleks, suatu konsumen memiliki lebih dari satu sumber makanan alternatif sehingga jika satu populasi menurun, ekosistem tidak langsung runtuh seketika.',
                ],
                [
                    'sequence' => 5,
                    'skill' => 'Dampak Spesies Kunci',
                    'difficulty' => 'hard',
                    'prompt' => 'Analisis mengapa hilangnya satu spesies kunci (misalnya predator alami hama atau penyerbuk utama) dapat memicu dampak berantai di luar spesies tersebut saja!',
                    'context' => 'Jelaskan efek berantai (ketidakseimbangan trofik) terhadap populasi lain.',
                    'hint' => 'Hilangnya predator kunci dapat memicu ledakan populasi mangsa (hama) yang menghabiskan produsen secara drastis, atau hilangnya penyerbuk mengganggu reproduksi tumbuhan sehingga konsumen lain ikut langka.',
                ],
            ],
            'quiz_questions' => [
                [
                    'sequence' => 1,
                    'question' => 'Manakah kelompok faktor berikut yang seluruhnya termasuk komponen abiotik dalam ekosistem?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Tumbuhan hijau, serangga, dan jamur'],
                        ['key' => 'B', 'text' => 'Cahaya matahari, air, tanah, dan suhu'],
                        ['key' => 'C', 'text' => 'Bakteri pengurai, rusa, dan elang'],
                        ['key' => 'D', 'text' => 'Fitoplankton, ikan kecil, dan udara'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Komponen abiotik terdiri atas unsur fisik dan kimia tak hidup seperti cahaya matahari, air, tanah, dan suhu.',
                ],
                [
                    'sequence' => 2,
                    'question' => 'Peran utama organisme autotrof (produsen) dalam jaring makanan adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Memangsa konsumen tingkat puncak agar populasinya terkendali'],
                        ['key' => 'B', 'text' => 'Mengubah energi cahaya matahari menjadi energi kimia melalui fotosintesis'],
                        ['key' => 'C', 'text' => 'Menguraikan bangkai hewan menjadi gas rumah kaca'],
                        ['key' => 'D', 'text' => 'Menghentikan perpindahan energi ke tingkat trofik lain'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Produsen autotrof menghasilkan makanan sendiri melalui fotosintesis sebagai pintu masuk energi di ekosistem.',
                ],
                [
                    'sequence' => 3,
                    'question' => 'Mengapa jumlah energi yang diterima konsumen puncak jauh lebih kecil dibandingkan energi yang dimiliki produsen?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Karena sebagian besar energi dipakai organisme untuk metabolisme dan dilepaskan sebagai panas di tiap tingkat'],
                        ['key' => 'B', 'text' => 'Karena konsumen puncak tidak membutuhkan energi dari makanan'],
                        ['key' => 'C', 'text' => 'Karena produsen menyimpan semua energinya di akar agar tidak dimakan'],
                        ['key' => 'D', 'text' => 'Karena energi matahari hanya masuk pada malam hari'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Di setiap tingkat trofik, energi terpakai untuk aktivitas metabolisme serta hilang sebagai panas sehingga tidak seluruhnya berpindah.',
                ],
                [
                    'sequence' => 4,
                    'question' => 'Contoh organisme yang berperan sebagai dekomposer (pengurai) dalam ekosistem darat adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Padi dan jagung'],
                        ['key' => 'B', 'text' => 'Belalang dan ulat daun'],
                        ['key' => 'C', 'text' => 'Bakteri dan jamur'],
                        ['key' => 'D', 'text' => 'Burung elang dan harimau'],
                    ],
                    'correct_answer' => 'C',
                    'explanation' => 'Bakteri dan jamur menguraikan sisa materi organik mati menjadi mineral/nutrien tanah.',
                ],
                [
                    'sequence' => 5,
                    'question' => 'Hubungan timbal balik paling tepat antara pengurai dan produsen dalam siklus materi adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Pengurai bersaing langsung memakan daun segar milik produsen'],
                        ['key' => 'B', 'text' => 'Pengurai mengembalikan nutrien dari sisa organisme ke tanah untuk diserap kembali oleh produsen'],
                        ['key' => 'C', 'text' => 'Produsen memangsa bakteri pengurai setiap musim hujan'],
                        ['key' => 'D', 'text' => 'Keduanya tidak saling berhubungan sama sekali'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Dekomposer mendaur ulang materi organik menjadi hara tanah yang esensial bagi pertumbuhan produsen.',
                ],
                [
                    'sequence' => 6,
                    'question' => 'Di suatu sawah terdapat rantai makanan: Padi → Tikus → Ular → Elang. Jika populasi ular menurun drastis akibat perburuan, dampak awal yang paling mungkin terjadi adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Populasi tikus melonjak dan mengancam hasil panen padi'],
                        ['key' => 'B', 'text' => 'Populasi padi meningkat dua kali lipat tanpa gangguan hama'],
                        ['key' => 'C', 'text' => 'Populasi elang bertambah sangat cepat'],
                        ['key' => 'D', 'text' => 'Cahaya matahari di sawah berhenti menyinari padi'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Berkurangnya ular sebagai predator tikus membuat populasi hama tikus berkembang cepat dan merusak padi.',
                ],
                [
                    'sequence' => 7,
                    'question' => 'Apa dampak lanjutan dari perburuan spesies kunci di hutan terhadap keseimbangan trofik?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Ekosistem menjadi semakin stabil secara permanen'],
                        ['key' => 'B', 'text' => 'Muncul efek berantai berupa ledakan hama maupun kelangkaan spesies lain'],
                        ['key' => 'C', 'text' => 'Hanya spesies tersebut yang berkurang tanpa memengaruhi makhluk lain'],
                        ['key' => 'D', 'text' => 'Komponen abiotik berubah menjadi komponen biotik'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Karena tiap spesies terhubung dalam jaring makanan, hilangnya spesies kunci memicu gangguan trofik berantai.',
                ],
                [
                    'sequence' => 8,
                    'question' => 'Mengapa rantai makanan jarang memiliki lebih dari lima atau enam tingkat trofik?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Karena produsen hanya bisa tumbuh di daerah kutub'],
                        ['key' => 'B', 'text' => 'Karena energi yang tersisa pada tingkat sangat tinggi tidak lagi mencukupi menopang populasi besar'],
                        ['key' => 'C', 'text' => 'Karena dekomposer hanya bekerja pada tingkat trofik pertama'],
                        ['key' => 'D', 'text' => 'Karena predator puncak selalu memakan tumbuhan'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Penyusutan energi di tiap perpindahan trofik membatasi panjang rantai makanan yang dapat ditopang ekosistem.',
                ],
                [
                    'sequence' => 9,
                    'question' => 'Bandingkan ekosistem kebun monokultur (satu jenis tanaman) dengan hutan alami yang beragam. Mengapa kebun monokultur lebih rentan terhadap serangan hama?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Karena di kebun monokultur tidak ada komponen abiotik sama sekali'],
                        ['key' => 'B', 'text' => 'Karena jaring makanannya sederhana dengan sedikit predator alami dan keanekaragaman hayati rendah'],
                        ['key' => 'C', 'text' => 'Karena kebun monokultur memiliki terlalu banyak pengurai'],
                        ['key' => 'D', 'text' => 'Karena tanaman monokultur tidak berfotosintesis'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Keanekaragaman yang rendah mempersempit jaring makanan dan mengurangi pengendali hama alami.',
                ],
                [
                    'sequence' => 10,
                    'question' => 'Upaya konservasi jangka panjang yang paling efektif menjaga keseimbangan jaring makanan di daerah aliran sungai adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Melindungi keutuhan habitat alami dan mengendalikan perburuan spesies kunci'],
                        ['key' => 'B', 'text' => 'Membasmi seluruh bakteri dan jamur di tanah agar bersih'],
                        ['key' => 'C', 'text' => 'Menangkap seluruh predator puncak agar ikan kecil tidak dimangsa'],
                        ['key' => 'D', 'text' => 'Mengganti semua tumbuhan tepi sungai dengan beton'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Menjaga habitat sekaligus mencegah hilangnya spesies kunci menjaga aliran energi dan kestabilan seluruh tingkat trofik.',
                ],
            ],
        ];
    }

    private static function ipaEnergi(): array
    {
        return [
            'questions' => [
                [
                    'sequence' => 1,
                    'skill' => 'Konsep Transisi Energi',
                    'difficulty' => 'easy',
                    'prompt' => 'Mengapa transisi dari bahan bakar fosil menuju energi terbarukan penting dilakukan secara bersamaan untuk iklim maupun ketahanan energi jangka panjang?',
                    'context' => 'Tinjau isu emisi gas rumah kaca dan ketersediaan sumber daya.',
                    'hint' => 'Bahan bakar fosil menghasilkan emisi gas rumah kaca penyebab pemanasan global serta jumlahnya terbatas, sedangkan energi terbarukan (surya, angin, panas bumi) rendah emisi dan terus tersedia berkelanjutan.',
                ],
                [
                    'sequence' => 2,
                    'skill' => 'Prinsip Konversi Energi',
                    'difficulty' => 'easy',
                    'prompt' => 'Jelaskan perbedaan mendasar mekanisme pembangkitan listrik antara panel surya fotovoltaik dan turbin angin!',
                    'context' => 'Fokuskan pada sumber energi awal dan alat konversinya.',
                    'hint' => 'Panel fotovoltaik mengubah energi cahaya (foton) matahari langsung menjadi listrik DC lewat efek fotovoltaik pada semikonduktor silikon, sedangkan turbin angin mengubah energi kinetik udara menjadi gerak putar generator.',
                ],
                [
                    'sequence' => 3,
                    'skill' => 'Keunggulan Geografis',
                    'difficulty' => 'medium',
                    'prompt' => 'Mengapa energi panas bumi (geotermal) menjadi aset strategis bagi Indonesia dibandingkan pembangkit surya atau angin saja?',
                    'context' => 'Hubungkan dengan posisi geologis Indonesia dan kestabilan pasokan daya.',
                    'hint' => 'Letak Indonesia di cincin api vulkanik menyediakan potensi panas bumi melimpah yang mampu memasok listrik stabil sepanjang hari (baseload) tanpa bergantung pada cuaca maupun waktu siang-malam.',
                ],
                [
                    'sequence' => 4,
                    'skill' => 'Tantangan Intermiten',
                    'difficulty' => 'medium',
                    'prompt' => 'Apa masalah teknis yang timbul di jaringan listrik perkotaan apabila pembangkit surya dan angin dipasang besar-besaran tanpa dukungan baterai penyimpan?',
                    'context' => 'Analisis sifat produksi listrik yang berubah mengikuti cuaca.',
                    'hint' => 'Karena sifat intermiten, pasokan listrik bisa anjlok tiba-tiba saat mendung atau angin reda (terutama beban puncak malam hari), sehingga jaringan rentan mengalami pemadaman atau ketidakstabilan tegangan.',
                ],
                [
                    'sequence' => 5,
                    'skill' => 'Evaluasi Sistem Terpadu',
                    'difficulty' => 'hard',
                    'prompt' => 'Bagaimana kombinasi teknologi baterai penyimpan dan jaringan listrik pintar (smart grid) menyelesaikan tantangan keandalan energi terbarukan di era modern?',
                    'context' => 'Jelaskan peran keduanya saat produksi berlebih maupun saat pasokan turun.',
                    'hint' => 'Baterai menyimpan kelebihan listrik saat cuaca cerah atau angin kencang untuk dipakai saat pasokan turun, sementara smart grid mengatur distribusi, beban puncak, dan perpindahan antar-sumber secara otomatis agar pasokan tetap stabil.',
                ],
            ],
            'quiz_questions' => [
                [
                    'sequence' => 1,
                    'question' => 'Tujuan utama transisi energi global dari bahan bakar fosil menuju energi terbarukan adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Meningkatkan konsumsi batu bara agar lebih cepat habis'],
                        ['key' => 'B', 'text' => 'Menekan emisi gas rumah kaca sekaligus menjaga ketahanan energi berkelanjutan'],
                        ['key' => 'C', 'text' => 'Menghapus penggunaan listrik pada sektor industri dan rumah tangga'],
                        ['key' => 'D', 'text' => 'Menghentikan pemanfaatan teknologi jaringan pintar'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Energi terbarukan menurunkan emisi karbon sekaligus tidak akan habis dalam pemanfaatan jangka panjang.',
                ],
                [
                    'sequence' => 2,
                    'question' => 'Panel surya fotovoltaik menghasilkan listrik arus searah (DC) dengan memanfaatkan…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Tekanan uap dari pembakaran minyak bumi'],
                        ['key' => 'B', 'text' => 'Efek fotovoltaik dari foton cahaya matahari pada semikonduktor silikon'],
                        ['key' => 'C', 'text' => 'Putaran bilah kincir oleh aliran angin kencang'],
                        ['key' => 'D', 'text' => 'Reaksi pembelahan inti uranium di reaktor'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Sel fotovoltaik berbahan semikonduktor silikon mengubah foton cahaya langsung menjadi energi listrik tanpa turbin.',
                ],
                [
                    'sequence' => 3,
                    'question' => 'Bentuk energi awal yang menggerakkan bilah turbin angin untuk memutar generator adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Energi kimia bahan bakar'],
                        ['key' => 'B', 'text' => 'Energi kinetik pergerakan udara'],
                        ['key' => 'C', 'text' => 'Energi potensial nuklir'],
                        ['key' => 'D', 'text' => 'Energi panas inti logam'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Aliran udara yang bergerak memiliki energi kinetik yang memutar rotor turbin lalu diubah menjadi listrik oleh generator.',
                ],
                [
                    'sequence' => 4,
                    'question' => 'Mengapa kondisi geografis Indonesia di wilayah cincin api vulkanik sangat menguntungkan untuk pembangkit listrik panas bumi?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Membuat wilayah Indonesia tidak pernah mengalami musim hujan'],
                        ['key' => 'B', 'text' => 'Menyediakan sumber reservoir panas bawah tanah melimpah yang aktif berkelanjutan'],
                        ['key' => 'C', 'text' => 'Menjadikan panel surya tidak membutuhkan semikonduktor'],
                        ['key' => 'D', 'text' => 'Menghapus kebutuhan kabel transmisi ke rumah warga'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Aktivitas vulkanik di cincin api menghasilkan cadangan panas bumi tinggi yang bisa dimanfaatkan membangkitkan listrik.',
                ],
                [
                    'sequence' => 5,
                    'question' => 'Yang dimaksud dengan sifat "intermiten" pada pembangkit listrik tenaga surya dan angin adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Listrik hanya bisa dipakai untuk lampu jalan'],
                        ['key' => 'B', 'text' => 'Produksi listriknya berubah-ubah mengikuti kondisi cuaca dan waktu'],
                        ['key' => 'C', 'text' => 'Pembangkitnya mengeluarkan asap karbon dalam jumlah besar'],
                        ['key' => 'D', 'text' => 'Daya yang dihasilkan selalu tetap konstan 24 jam penuh tanpa alat bantu'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Output listrik surya turun saat mendung/malam dan output angin turun saat udara tenang, inilah sifat intermiten.',
                ],
                [
                    'sequence' => 6,
                    'question' => 'Perbedaan paling menonjol antara listrik panas bumi dan panel surya dari sisi ketersediaan pasokan harian adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Panas bumi hanya aktif di siang hari, sedangkan panel surya 24 jam'],
                        ['key' => 'B', 'text' => 'Panas bumi mampu memasok listrik stabil sepanjang hari tanpa bergantung cuaca'],
                        ['key' => 'C', 'text' => 'Panel surya memanfaatkan uap panas bawah tanah'],
                        ['key' => 'D', 'text' => 'Keduanya sama-sama mati total setiap malam hari'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Energi panas bumi tidak terpengaruh cuaca maupun siang-malam sehingga mampu menjadi pemasok daya dasar yang stabil.',
                ],
                [
                    'sequence' => 7,
                    'question' => 'Sebuah pulau terpencil mengandalkan 100% panel surya. Agar warga tetap mendapat listrik stabil pada malam hari atau saat musim mendung, komponen apa yang wajib ditambahkan?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Sistem baterai penyimpan energi (energy storage)'],
                        ['key' => 'B', 'text' => 'Penghapusan seluruh meteran listrik rumah'],
                        ['key' => 'C', 'text' => 'Pengurangan jumlah kabel distribusi'],
                        ['key' => 'D', 'text' => 'Penggantian semikonduktor dengan kaca biasa'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Baterai menyimpan kelebihan daya pada siang hari cerah untuk disalurkan ketika matahari tidak bersinar.',
                ],
                [
                    'sequence' => 8,
                    'question' => 'Peran jaringan listrik pintar (smart grid) dalam ekosistem energi bersih modern adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Mengelola penyeimbangan suplai-permintaan secara dinamis dan mengintegrasikan berbagai sumber energi terbarukan'],
                        ['key' => 'B', 'text' => 'Mematikan pembangkit surya setiap siang hari secara paksa'],
                        ['key' => 'C', 'text' => 'Meningkatkan kebocoran daya pada kabel transmisi'],
                        ['key' => 'D', 'text' => 'Mengubah listrik terbarukan kembali menjadi batu bara'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Smart grid memantau beban dan pasokan real-time agar listrik dari sumber yang fluktuatif tetap tersalur aman.',
                ],
                [
                    'sequence' => 9,
                    'question' => 'Jika sebuah kawasan industri memiliki kecepatan angin lemah sepanjang tahun tetapi memiliki aktivitas geotermal kuat di pegunungan sekitar, strategi pembangkit mana yang paling rasional dipilih sebagai tulang punggung?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Pembangkit listrik tenaga angin lepas pantai'],
                        ['key' => 'B', 'text' => 'Pembangkit listrik panas bumi karena pasokannya stabil sesuai potensi alam setempat'],
                        ['key' => 'C', 'text' => 'Pembangkit diesel berbahan bakar fosil sebagai satu-satunya opsi'],
                        ['key' => 'D', 'text' => 'Mengandalkan turbin angin kecil tanpa generator'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Pemilihan pembangkit bersih harus disesuaikan dengan potensi sumber daya lokal yang stabil dan efisien.',
                ],
                [
                    'sequence' => 10,
                    'question' => 'Mengapa keberhasilan transisi listrik bersih tidak cukup hanya mengandalkan pemasangan panel surya tanpa pembenahan sistem penyimpanan dan jaringan?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Karena tanpa baterai dan smart grid, kelebihan daya siang hari terbuang dan kekurangan saat puncak malam memicu gangguan pasokan'],
                        ['key' => 'B', 'text' => 'Karena panel surya justru menghasilkan emisi karbon tertinggi dibanding pembangkit lain'],
                        ['key' => 'C', 'text' => 'Karena panel surya bekerja lebih baik di dalam ruangan tertutup'],
                        ['key' => 'D', 'text' => 'Karena listrik dari energi terbarukan tidak bisa masuk ke gedung sekolah'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Kesesuaian waktu antara puncak produksi surya dan puncak pemakaian menuntut dukungan penyimpanan dan pengelolaan grid.',
                ],
            ],
        ];
    }

    private static function ipsRempah(): array
    {
        return [
            'questions' => [
                [
                    'sequence' => 1,
                    'skill' => 'Konsep Jalur Rempah',
                    'difficulty' => 'easy',
                    'prompt' => 'Komoditas rempah apa saja yang menjadi daya tarik utama Nusantara dalam perdagangan maritim kuno, dan kawasan mana saja yang terlibat dalam jejaring tersebut?',
                    'context' => 'Sebutkan komoditas khas beserta daerah asal dan tujuan perdagangannya.',
                    'hint' => 'Komoditas utamanya antara lain cengkih dari Maluku, pala dari Banda, serta lada dari Sumatra dan Jawa, yang diburu pedagang dari Asia Timur, India, Timur Tengah, hingga akhirnya Eropa.',
                ],
                [
                    'sequence' => 2,
                    'skill' => 'Faktor Alam & Maritim',
                    'difficulty' => 'easy',
                    'prompt' => 'Bagaimana siklus angin muson yang berganti arah setiap enam bulan sekali membentuk pertumbuhan kota-kota pelabuhan di Nusantara?',
                    'context' => 'Jelaskan hubungan antara waktu tunggu pelayaran dan aktivitas di pelabuhan.',
                    'hint' => 'Para pelaut harus menunggu peralihan arah angin muson selama beberapa bulan, sehingga mereka singgah di pelabuhan seperti Sriwijaya, Malaka, Banten, dan Makassar yang berkembang menjadi pusat niaga sekaligus pertukaran budaya.',
                ],
                [
                    'sequence' => 3,
                    'skill' => 'Pertukaran Budaya',
                    'difficulty' => 'medium',
                    'prompt' => 'Selain transaksi ekonomi, mengapa pelabuhan-pelabuhan Jalur Rempah disebut sebagai kota kosmopolitan yang kaya pertukaran peradaban?',
                    'context' => 'Tinjau interaksi antarpelaut dari berbagai benua dan wilayah.',
                    'hint' => 'Pertemuan pedagang dari Asia Timur, India, Timur Tengah, dan Nusantara selama masa singgah melahirkan percampuran bahasa, adat istiadat, agama, pengetahuan navigasi, serta tradisi kuliner.',
                ],
                [
                    'sequence' => 4,
                    'skill' => 'Perubahan Geopolitik',
                    'difficulty' => 'medium',
                    'prompt' => 'Bandingkan pola perdagangan bebas lintas bangsa di Nusantara sebelum abad ke-16 dengan kedatangan armada dagang Eropa setelah abad ke-16!',
                    'context' => 'Soroti pergeseran dari jejaring niaga terbuka menuju praktik monopoli.',
                    'hint' => 'Sebelum kedatangan armada Eropa, pelabuhan Nusantara terbuka bagi pedagang berbagai kawasan melalui transaksi saling menguntungkan, sedangkan armada Eropa menerapkan monopoli sepihak dengan dukungan kekuatan militer.',
                ],
                [
                    'sequence' => 5,
                    'skill' => 'Perspektif Sejarah',
                    'difficulty' => 'hard',
                    'prompt' => 'Mengapa penting bagi pelajar Indonesia masa kini memandang masyarakat Nusantara sebagai pelaku aktif—bukan sekadar objek pasif—dalam sejarah perdagangan global?',
                    'context' => 'Evaluasi dampak cara pandang sejarah tersebut terhadap jati diri maritim bangsa.',
                    'hint' => 'Sudut pandang ini menunjukkan bahwa leluhur Nusantara sudah menguasai pelayaran, pengelolaan komoditas bernilai tinggi, dan diplomasi niaga dunia jauh sebelum kolonialisme, sehingga menumbuhkan kesadaran maritim dan kemandirian bangsa.',
                ],
            ],
            'quiz_questions' => [
                [
                    'sequence' => 1,
                    'question' => 'Komoditas rempah bernilai tinggi yang berasal dari wilayah Maluku dan Banda pada masa Jalur Rempah adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Gandum dan zaitun'],
                        ['key' => 'B', 'text' => 'Cengkih dan pala'],
                        ['key' => 'C', 'text' => 'Teh hijau dan sutra'],
                        ['key' => 'D', 'text' => 'Kapas dan kurma'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Kepulauan Maluku dan Banda dikenal secara global sebagai sentra utama cengkih dan pala, sedangkan Sumatra dan Jawa terkenal akan lada.',
                ],
                [
                    'sequence' => 2,
                    'question' => 'Contoh kota pelabuhan penting yang tumbuh sebagai pusat niaga kosmopolitan di Jalur Rempah Nusantara adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Sriwijaya, Malaka, Banten, dan Makassar'],
                        ['key' => 'B', 'text' => 'Roma, Athena, dan London'],
                        ['key' => 'C', 'text' => 'Kyoto dan Pegunungan Himalaya'],
                        ['key' => 'D', 'text' => 'Kairo dan Sungai Nil saja'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Pelabuhan seperti Sriwijaya, Malaka, Banten, dan Makassar menjadi simpul singgah strategis kapal-kapal dagang.',
                ],
                [
                    'sequence' => 3,
                    'question' => 'Mengapa pelaut mancanegara sudah ramai berdagang di Nusantara jauh sebelum kedatangan armada Eropa modern?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Karena Nusantara memiliki jalur kereta api lintas benua'],
                        ['key' => 'B', 'text' => 'Karena komoditas rempah Nusantara sangat dibutuhkan di Asia Timur, India, dan Timur Tengah'],
                        ['key' => 'C', 'text' => 'Karena Eropa melarang seluruh perdagangan rempah pada abad ke-10'],
                        ['key' => 'D', 'text' => 'Karena Nusantara tidak memiliki pelabuhan sama sekali'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Tingginya permintaan rempah Nusantara menjadikan wilayah ini simpul penting perdagangan maritim dunia sejak lama.',
                ],
                [
                    'sequence' => 4,
                    'question' => 'Bagaimana perubahan arah angin muson tiap enam bulan sekali memengaruhi aktivitas pelaut di Nusantara?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Kapal harus berhenti selamanya dan tidak bisa berlayar pulang'],
                        ['key' => 'B', 'text' => 'Pelaut memanfaatkan masa singgah menunggu perubahan angin untuk berdagang dan bertukar budaya'],
                        ['key' => 'C', 'text' => 'Angin muson membuat semua pelabuhan menjadi kosong'],
                        ['key' => 'D', 'text' => 'Pelaut memilih berjalan kaki melintasi samudra'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Waktu tunggu peralihan angin muson mempertemukan pedagang lintas bangsa lebih lama di kota pelabuhan.',
                ],
                [
                    'sequence' => 5,
                    'question' => 'Salah satu dampak sosial-budaya dari bertemunya berbagai pedagang asing di kota pelabuhan Nusantara adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Terputusnya komunikasi antardaerah di Nusantara'],
                        ['key' => 'B', 'text' => 'Terjadinya pertukaran bahasa, adat istiadat, serta tradisi antarperadaban'],
                        ['key' => 'C', 'text' => 'Hilangnya seluruh bahasa lokal dalam semalam'],
                        ['key' => 'D', 'text' => 'Tertutupnya pelabuhan dari kapal luar negeri'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Interaksi di kota pelabuhan menjadikan masyarakat pesisir kosmopolitan dan kaya pertukaran budaya.',
                ],
                [
                    'sequence' => 6,
                    'question' => 'Faktor ekonomi apa yang paling memicu ekspedisi armada dagang Eropa datang ke Nusantara pada abad ke-16?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Kelebihan pasokan rempah di Eropa yang membuat harganya tidak laku'],
                        ['key' => 'B', 'text' => 'Tingginya harga dan nilai ekonomi rempah sehingga mereka ingin menguasai langsung sumbernya'],
                        ['key' => 'C', 'text' => 'Keinginan menghentikan pelayaran maritim di Samudra Hindia'],
                        ['key' => 'D', 'text' => 'Mencari wilayah tanpa komoditas ekspor'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Keuntungan besar dari perdagangan rempah mendorong armada Eropa datang dan berebut kendali langsung atas daerah penghasil.',
                ],
                [
                    'sequence' => 7,
                    'question' => 'Perubahan besar yang dibawa armada dagang Eropa terhadap tata niaga rempah Nusantara adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Membuka pasar bebas tanpa pajak bagi semua kerajaan lokal'],
                        ['key' => 'B', 'text' => 'Menggantikan jejaring dagang terbuka dengan upaya monopoli memakai kekuatan militer dan perjanjian sepihak'],
                        ['key' => 'C', 'text' => 'Menyerahkan kendali seluruh jalur laut kepada pedagang Tiongkok dan India'],
                        ['key' => 'D', 'text' => 'Mengubah komoditas rempah menjadi batu bara'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Kedatangan armada Eropa mengubah perdagangan terbuka menjadi dominasi monopoli berbasis paksaan militer.',
                ],
                [
                    'sequence' => 8,
                    'question' => 'Jika seorang pedagang dari India berlayar ke Malaka saat angin berhembus ke timur, kapan waktu paling masuk akal baginya untuk berlayar pulang?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Satu minggu setelah tiba tanpa menunggu pergantian musim'],
                        ['key' => 'B', 'text' => 'Setelah angin muson berganti arah berlawanan sekitar enam bulan kemudian'],
                        ['key' => 'C', 'text' => 'Hanya pada abad berikutnya'],
                        ['key' => 'D', 'text' => 'Setiap hari tanpa terpengaruh arah angin'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Kapal layar tradisional bergantung pada perubahan arah angin muson tiap setengah tahun untuk pelayaran pergi dan pulang.',
                ],
                [
                    'sequence' => 9,
                    'question' => 'Mengapa penyebutan "pelaku aktif" bagi masyarakat Nusantara dalam sejarah Jalur Rempah sangat tepat?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Karena pelaut dan kerajaan lokal aktif mengelola pelabuhan, navigasi, komoditas, serta jaringan diplomasi dunia'],
                        ['key' => 'B', 'text' => 'Karena masyarakat Nusantara hanya menunggu tanpa melakukan pelayaran maupun transaksi'],
                        ['key' => 'C', 'text' => 'Karena seluruh rempah tumbuh tanpa keterlibatan petani dan pelaut lokal'],
                        ['key' => 'D', 'text' => 'Karena Nusantara baru mulai berdagang setelah abad ke-20'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Masyarakat Nusantara menggerakkan produksi, pelayaran, dan pelabuhan internasional jauh sebelum era monopoli Eropa.',
                ],
                [
                    'sequence' => 10,
                    'question' => 'Pelajaran berharga dari sejarah Jalur Rempah bagi pembangunan Indonesia sebagai negara maritim masa kini adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Menutup pelabuhan Indonesia dari kerja sama internasional'],
                        ['key' => 'B', 'text' => 'Memanfaatkan posisi strategis maritim, menjaga kedaulatan perdagangan adil, dan memperkuat keterhubungan antarpulau'],
                        ['key' => 'C', 'text' => 'Menghilangkan seluruh aktivitas ekspor komoditas unggulan'],
                        ['key' => 'D', 'text' => 'Bergantung sepenuhnya pada satu pihak asing tanpa diversifikasi mitra'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Sejarah Jalur Rempah menunjukkan kekuatan letak maritim Nusantara sekaligus pentingnya kedaulatan niaga yang adil.',
                ],
            ],
        ];
    }

    private static function indoArgumentasi(): array
    {
        return [
            'questions' => [
                [
                    'sequence' => 1,
                    'skill' => 'Hakikat Teks Argumentasi',
                    'difficulty' => 'easy',
                    'prompt' => 'Apa perbedaan mendasar antara opini pribadi biasa dan sebuah argumen yang kuat dalam teks argumentasi?',
                    'context' => 'Jelaskan peran fakta empiris dan penalaran logis.',
                    'hint' => 'Opini biasa hanya berupa pernyataan sikap tanpa pembuktian sehingga rapuh saat diuji, sedangkan argumen yang kuat memadukan penalaran logis, fakta empiris, serta sumber data terpercaya.',
                ],
                [
                    'sequence' => 2,
                    'skill' => 'Struktur Argumentasi',
                    'difficulty' => 'easy',
                    'prompt' => 'Jelaskan fungsi tiga bagian utama struktur paragraf atau teks argumentasi: tesis, rangkaian argumen pendukung, dan penegasan ulang!',
                    'context' => 'Uraikan hubungan ketiganya agar tulisan meyakinkan.',
                    'hint' => 'Tesis menyatakan posisi sikap penulis sejak awal; rangkaian argumen membuktikan tesis memakai alasan logis, data statistik, atau kutipan ahli; dan penegasan ulang merangkum kembali kesimpulan secara utuh.',
                ],
                [
                    'sequence' => 3,
                    'skill' => 'Literasi Media Digital',
                    'difficulty' => 'medium',
                    'prompt' => 'Mengapa judul berita yang provokatif dan emosional di media sosial sering menyesatkan pembaca apabila hanya dibaca sekilas?',
                    'context' => 'Hubungkan dengan pencampuran emosi dan fakta sepotong.',
                    'hint' => 'Judul provokatif kerap memancing reaksi emosional dan memelintir fakta sepotong di luar konteks aslinya agar cepat dibagikan sebelum pembaca memeriksa isi dan sumbernya.',
                ],
                [
                    'sequence' => 4,
                    'skill' => 'Langkah Verifikasi Fakta',
                    'difficulty' => 'medium',
                    'prompt' => 'Saat menerima infografik statistik pendidikan tanpa nama lembaga maupun tahun terbit di grup pesan, langkah verifikasi apa saja yang wajib dilakukan sebelum mempercayainya?',
                    'context' => 'Terapkan langkah pemeriksaan keaslian sumber, tanggal, dan konteks data.',
                    'hint' => 'Periksa siapa lembaga pembuat resminya, kapan data tersebut diterbitkan agar tidak memakai data usang, serta cocokkan konteks angka aslinya di laporan resmi sebelum meneruskannya.',
                ],
                [
                    'sequence' => 5,
                    'skill' => 'Etika Berpendapat Publik',
                    'difficulty' => 'hard',
                    'prompt' => 'Bagaimana penguasaan struktur teks argumentasi dan kebiasaan verifikasi data dapat menciptakan ruang diskusi publik yang lebih santun dan bertanggung jawab?',
                    'context' => 'Evaluasi dampaknya terhadap kualitas komunikasi pelajar dan masyarakat.',
                    'hint' => 'Penulis yang terbiasa menyusun argumentasi berbasis data tidak mudah terpancing hoaks atau menyerang pribadi lawan bicara, sehingga perbedaan pendapat dibahas lewat bukti objektif dan bahasa yang jernih.',
                ],
            ],
            'quiz_questions' => [
                [
                    'sequence' => 1,
                    'question' => 'Tujuan utama penulisan teks argumentasi adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Menghibur pembaca melalui cerita rekaan penuh imajinasi'],
                        ['key' => 'B', 'text' => 'Meyakinkan pembaca terhadap suatu pandangan memakai penalaran logis dan bukti fakta'],
                        ['key' => 'C', 'text' => 'Menyampaikan perintah singkat tanpa alasan apa pun'],
                        ['key' => 'D', 'text' => 'Menyebarkan opini emosional agar cepat memicu perdebatan panas'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Teks argumentasi bertujuan meyakinkan pembaca secara rasional menggunakan bukti empiris dan alur logika yang kuat.',
                ],
                [
                    'sequence' => 2,
                    'question' => 'Urutan struktur penyusunan teks argumentasi yang utuh adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Penegasan ulang – judul provokatif – daftar pustaka'],
                        ['key' => 'B', 'text' => 'Tesis (pernyataan sikap) – rangkaian argumen pendukung – penegasan ulang'],
                        ['key' => 'C', 'text' => 'Orientasi – komplikasi – resolusi'],
                        ['key' => 'D', 'text' => 'Klaim emosional – simpulan – tanpa bukti'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Struktur klasik teks argumentasi diawali tesis, diperkuat argumen berdata, lalu ditutup penegasan ulang.',
                ],
                [
                    'sequence' => 3,
                    'question' => 'Mengapa opini yang disampaikan tanpa dukungan fakta dan sumber terpercaya mudah gugur saat diuji?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Karena opini tersebut hanya menjadi klaim sepihak yang rapuh'],
                        ['key' => 'B', 'text' => 'Karena opini tidak memerlukan kalimat penjelas'],
                        ['key' => 'C', 'text' => 'Karena fakta hanya diperlukan dalam karya fiksi'],
                        ['key' => 'D', 'text' => 'Karena pembaca tidak pernah mempertanyakan sumber tulisan'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Tanpa fakta empiris dan alasan logis, sebuah pendapat tidak memiliki dasar pembuktian yang kuat.',
                ],
                [
                    'sequence' => 4,
                    'question' => 'Jenis bukti pendukung yang lazim digunakan untuk memperkuat bagian argumen adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Tebakan pribadi tanpa catatan'],
                        ['key' => 'B', 'text' => 'Data statistik terpercaya, fakta empiris, atau kutipan ahli'],
                        ['key' => 'C', 'text' => 'Komentar anonim yang tidak bisa dilacak'],
                        ['key' => 'D', 'text' => 'Judul sensasional yang memancing amarah'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Data statistik, hasil riset/fakta empiris, dan rujukan pakar memberikan bobot objektif pada argumen.',
                ],
                [
                    'sequence' => 5,
                    'question' => 'Fungsi bagian penegasan ulang pada akhir teks argumentasi adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Membuka topik baru yang sama sekali tidak berkaitan'],
                        ['key' => 'B', 'text' => 'Merangkum kembali kesimpulan logis agar sikap penulis makin mantap'],
                        ['key' => 'C', 'text' => 'Menghapus seluruh argumen sebelumnya'],
                        ['key' => 'D', 'text' => 'Memasukkan data mentah tanpa penjelasan'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Penegasan ulang mengikat seluruh bukti dan argumen ke dalam simpulan logis yang meneguhkan tesis awal.',
                ],
                [
                    'sequence' => 6,
                    'question' => 'Ciri konten informasi yang patut diwaspadai sebagai potensi disinformasi atau hoaks di media sosial adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Menyertakan sumber resmi, tanggal terbit jelas, dan data lengkap'],
                        ['key' => 'B', 'text' => 'Menggunakan judul provokatif yang mencampur opini emosional dengan fakta sepotong'],
                        ['key' => 'C', 'text' => 'Menampilkan kedua sisi pandangan secara berimbang'],
                        ['key' => 'D', 'text' => 'Melampirkan tautan ke laporan penelitian asli'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Manipulasi emosi lewat judul sensasional dan pemotongan konteks merupakan pola umum penyebaran hoaks.',
                ],
                [
                    'sequence' => 7,
                    'question' => 'Manakah dari dua pernyataan berikut yang layak dijadikan bukti pendukung argumen tentang pentingnya membaca: (1) "Membaca memang aktivitas terbaik sedunia." (2) "Survei literasi daerah menunjukkan siswa yang membaca 20 menit sehari memiliki skor pemahaman teks 24% lebih tinggi."?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Pernyataan (1) karena menggunakan kata paling meyakinkan'],
                        ['key' => 'B', 'text' => 'Pernyataan (2) karena memuat data terukur yang dapat diverifikasi'],
                        ['key' => 'C', 'text' => 'Keduanya sama-sama berupa opini tanpa bukti'],
                        ['key' => 'D', 'text' => 'Tidak satu pun karena keduanya tidak memiliki tanda seru'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Pernyataan (2) menyajikan data hasil survei terukur, sedangkan (1) hanyalah klaim subjektif.',
                ],
                [
                    'sequence' => 8,
                    'question' => 'Tiga hal pokok yang perlu diverifikasi pelajar sebelum membagikan ulang artikel berita di media sosial adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Warna tampilan web, jumlah komentar, dan panjang judul'],
                        ['key' => 'B', 'text' => 'Keaslian sumber, tanggal terbit, dan konteks datanya'],
                        ['key' => 'C', 'text' => 'Banyaknya tanda seru, huruf kapital, dan jumlah emoji'],
                        ['key' => 'D', 'text' => 'Popularitas pengunggah tanpa membaca isi berita'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Memeriksa kredibilitas sumber, kebaruan tanggal terbit, dan konteks angka mencegah penyebaran berita lama atau menyesatkan.',
                ],
                [
                    'sequence' => 9,
                    'question' => 'Beredar ulang berita banjir tahun 2018 dengan keterangan seolah-olah baru terjadi pagi ini. Langkah verifikasi mana yang langsung membongkar kekeliruan tersebut?',
                    'options' => [
                        ['key' => 'A', 'text' => 'Mengecek tanggal terbit asli berita dan sumber foto terkait'],
                        ['key' => 'B', 'text' => 'Langsung meneruskan pesan agar teman-teman cepat tahu'],
                        ['key' => 'C', 'text' => 'Mengubah judulnya agar lebih dramatis'],
                        ['key' => 'D', 'text' => 'Hanya membaca komentar warganet tanpa memeriksa tautan'],
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Memeriksa tanggal publikasi asli langsung mengungkap informasi daur ulang yang disalahgunakan konteks waktunya.',
                ],
                [
                    'sequence' => 10,
                    'question' => 'Dampak positif memadukan ketajaman struktur argumentasi dan verifikasi data bagi pelajar saat berdiskusi publik adalah…',
                    'options' => [
                        ['key' => 'A', 'text' => 'Pelajar menjadi enggan menyampaikan pendapat di mana pun'],
                        ['key' => 'B', 'text' => 'Pelajar mampu menyuarakan gagasan secara santun, jernih, dan bebas hoaks'],
                        ['key' => 'C', 'text' => 'Diskusi lebih cepat dipenuhi klaim tanpa dasar'],
                        ['key' => 'D', 'text' => 'Semua perbedaan pendapat dapat dipaksakan lewat judul provokatif'],
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Kombinasi logika struktur dan cek fakta membentuk budaya diskusi yang objektif, santun, dan bertanggung jawab.',
                ],
            ],
        ];
    }
}
