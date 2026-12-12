<?php

namespace Database\Seeders\Data;

class DemoDocumentBodies
{
    /**
     * Kumpulan teks bacaan panjang terstruktur (~500–700 kata, 5 subbagian Markdown)
     * untuk 8 materi akun demo. Semua konsep inti, rumus, fakta, tokoh, dan contoh
     * penerapan di Tantangan Socrates (Esai Sokratik, Kuis PG, dan Tantangan Guru)
     * dijelaskan secara eksplisit di dalam teks.
     *
     * Catatan format: hindari karakter middle-dot (·) dan pagar tanpa spasi (#kata)
     * agar kompatibel dengan ReadingMaterialFormatter pada mode Gulir maupun Halaman.
     *
     * @return array<string, array<int, string>>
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
            '## Mengenal Pola Bilangan dan Logika Deduktif',
            'Matematika bukan sekadar menghafal dan menghitung rumus dengan cepat, melainkan melatih cara berpikir runtut melalui pola dan logika deduktif. Tujuan utama mempelajari pola bilangan adalah melatih pikiran untuk mengenali keteraturan dalam sekumpulan angka, menemukan hukum pembentukannya, lalu menyusun aturan umum yang berlaku konsisten.',
            'Ketika mengamati urutan bilangan seperti jumlah tabungan tiap minggu atau susunan kursi di gedung pertunjukan, kita sebenarnya sedang melakukan proses abstraksi matematis. Dari beberapa suku awal yang tampak konkret, kita menarik sebuah aturan umum untuk menentukan suku ke-n berapa pun nilainya. Dengan aturan umum tersebut, kita dapat langsung menghitung nilai suku ke-50 atau suku ke-100 tanpa harus mendaftar seluruh bilangan satu per satu secara manual.',
            '## Barisan Aritmetika: Pola Selisih Tetap',
            'Suatu barisan disebut barisan aritmetika apabila selisih (beda) antara dua suku yang berurutan selalu tetap. Perubahan nilai dari satu suku ke suku berikutnya selalu menggunakan operasi penjumlahan atau pengurangan dengan bilangan konstan yang dilambangkan dengan b, sedangkan suku pertama dilambangkan dengan a.',
            'Sebagai contoh, perhatikan barisan 4, 7, 10, 13, 16. Setiap langkah selalu bertambah 3 (b = +3). Contoh lain adalah barisan menurun 20, 17, 14, 11, 8 yang memiliki beda tetap sebesar -3. Untuk menentukan nilai suku ke-n pada barisan aritmetika, kita menggunakan rumus umum Un = a + (n - 1) × b.',
            'Mari terapkan rumus itu pada masalah penataan ruang. Bayangkan sebuah gedung pertunjukan memiliki 12 kursi di baris pertama, 16 kursi di baris kedua, dan 20 kursi di baris ketiga. Karena selisih tiap baris konstan bertambah 4 kursi, kita memperoleh a = 12 dan b = 4. Untuk mengetahui jumlah kursi pada baris ke-6, kita cukup menghitung U6 = 12 + (6 - 1) × 4 = 12 + 20 = 32 kursi. Pola aritmetika juga muncul saat seorang siswa menabung Rp10.000 di minggu pertama, lalu menambah setorannya secara konstan Rp2.000 lebih banyak setiap minggu (Rp12.000, Rp14.000, dan seterusnya).',
            '## Barisan Geometri: Pola Rasio Pengali Tetap',
            'Berbeda dengan barisan aritmetika yang bertumbuh lewat penjumlahan tetap, barisan geometri menunjukkan perubahan berbasis rasio pengali tetap antarsuku yang dilambangkan dengan r. Contoh klasiknya adalah barisan 3, 6, 12, 24, 48 dengan rasio r = 2 karena setiap suku diperoleh dengan mengalikan suku sebelumnya dengan 2. Untuk mencari suku ke-n pada barisan geometri, aturan umumnya adalah Un = a × r^(n - 1).',
            'Situasi pertumbuhan berlipat di alam sering mengikuti model ini. Misalnya, kultur bakteri berjumlah 5 sel pada awal pengamatan dan membelah menjadi dua kali lipat setiap 1 jam. Karena pertambahannya menggunakan faktor pengali tetap r = 2 setiap jam—bukan ditambah nominal tetap 5 sel—maka situasi tersebut wajib dimodelkan sebagai barisan geometri.',
            '## Memilih Model Sebelum Menghitung',
            'Sebelum menghitung suku urutan besar seperti suku ke-20 dari deret 5, 15, 45, 135, langkah pertama yang paling tepat bukanlah menebak rumus terpanjang, melainkan menguji apakah antarsukunya memiliki selisih tetap atau rasio pengali tetap. Pada deret 5, 15, 45, 135, selisihnya tidak tetap (+10, lalu +30, lalu +90), tetapi hasil bagi antarsukunya selalu 3, sehingga deret tersebut merupakan barisan geometri dengan rasio r = 3.',
            'Membedakan selisih tetap dan rasio tetap sangat krusial. Jika seseorang keliru memakai model aritmetika untuk memprediksi data yang sebenarnya tumbuh secara geometri, perkiraan untuk periode mendatang akan meleset jauh lebih rendah daripada kenyataan, karena perkalian berulang melonjak jauh lebih cepat daripada penjumlahan konstan.',
            '## Penerapan Deduktif dalam Kehidupan Sehari-hari',
            'Dalam kehidupan nyata, penalaran deduktif berbasis pola bilangan sangat membantu menyusun anggaran tabungan berkala, merencanakan kebutuhan stok barang, memprediksi pertumbuhan populasi, hingga menganalisis tren data statistik. Alih-alih menebak secara acak atau mengabaikan data yang tidak sesuai asumsi awal, siswa memeriksa premis dan keteraturan pola historis terlebih dahulu sebelum memproyeksikan periode berikutnya secara objektif dan logis.',
        ];
    }

    private static function mtkEksponen(): array
    {
        return [
            '## Pertumbuhan Linear versus Pertumbuhan Eksponensial',
            'Dalam memodelkan perubahan data dari waktu ke waktu, kita perlu membedakan dua pola utama: pertumbuhan linear dan pertumbuhan eksponensial. Pertumbuhan linear menambah jumlah yang sama dan konstan pada setiap satuan waktu, misalnya gaji bulanan tetap atau potongan biaya administrasi dengan nominal konstan, sehingga grafiknya berupa garis lurus.',
            'Sebaliknya, fungsi eksponen memodelkan situasi ketika laju perubahan suatu besaran sebanding dengan nilainya saat itu. Alih-alih bertambah dalam nominal yang sama, fungsi eksponen menggandakan nilai yang sudah ada melalui faktor pengali tetap pada setiap interval waktu. Pada fase awal, kurva eksponensial dan linear bisa tampak hampir mirip, tetapi karena efek penggandaan berulang (compounding), selisih kenaikannya menjadi makin besar dan kurva eksponensial menanjak jauh lebih curam setelah beberapa periode.',
            '## Membedah Bentuk Umum f(x) = a × b^x',
            'Fungsi eksponen ditulis dalam bentuk umum f(x) = a × b^x dengan syarat basis b > 0 dan b ≠ 1, serta variabel bebas x berperan sebagai pangkat. Komponen a melambangkan nilai awal besaran pada saat x = 0 (karena b^0 = 1, maka f(0) = a), misalnya jumlah modal awal atau populasi awal saat pengamatan dimulai.',
            'Sementara itu, basis b berperan sebagai faktor pengali yang menentukan arah perubahan data tiap kenaikan satu satuan x. Apabila nilai b > 1, fungsi mengalami pertumbuhan eksponensial; makin besar nilai basis b (misalnya b = 3 dibandingkan b = 1,2), makin cepat dan curam lonjakan kurvanya. Sebaliknya, apabila basis berada pada rentang 0 < b < 1, fungsi mengalami peluruhan atau penurunan nilai secara bertahap.',
            'Menariknya, pada kasus peluruhan dengan 0 < b < 1, nilai f(x) terus mengecil mendekati sumbu mendatar tetapi tidak pernah benar-benar mencapai nol atau menjadi negatif, karena perkalian bilangan positif dengan pecahan positif selalu menghasilkan bilangan positif yang lebih kecil.',
            '## Menghitung Kasus Pertumbuhan dan Peluruhan',
            'Untuk melihat cara kerjanya, perhatikan contoh pertumbuhan aplikasi digital. Sebuah aplikasi mencatat 100 pengguna aktif pada bulan awal (a = 100) dan jumlahnya berlipat menjadi 2 kali lipat setiap bulan (b = 2), sehingga modelnya adalah f(x) = 100 × 2^x. Setelah 4 kali penggandaan pada bulan ke-4, jumlah pengguna aktif mencapai f(4) = 100 × 2^4 = 100 × 16 = 1.600 pengguna.',
            'Di sisi lain, peluruhan eksponensial tampak pada zat radioaktif atau penyusutan nilai. Jika massa zat mula-mula 80 gram meluruh setengahnya setiap 1 hari dengan model f(x) = 80 × (0,5)^x, maka sisa zat setelah 3 hari adalah f(3) = 80 × (0,5)^3 = 80 × 0,125 = 10 gram. Contoh lain, persamaan f(x) = 500 × (0,8)^x berarti di setiap kenaikan 1 satuan x hanya 80% nilai yang tersisa, atau mengalami peluruhan sebesar 20% per langkah.',
            '## Contoh Nyata di Keuangan, Teknologi, dan Sains',
            'Di dunia perbankan dan investasi jangka panjang, bunga majemuk bekerja dengan pola eksponensial karena bunga dihitung dari total saldo berjalan (pokok ditambah bunga sebelumnya), bukan dari pokok awal semata. Mekanisme serupa juga terjadi pada penyebaran informasi viral di media sosial, di mana jumlah pembagi konten terus berlipat mengikuti jumlah pengguna yang sudah menerimanya.',
            'Kesalahan menganggap tren eksponensial sebagai tren linear dalam bisnis dapat berakibat fatal. Jika sebuah perusahaan memproyeksikan biaya infrastruktur server secara linear padahal pertumbuhan penggunanya bersifat eksponensial, anggaran dan kapasitas sistem akan cepat kewalahan karena lonjakan beban jauh melampaui perkiraan.',
            '## Literasi Grafik dan Sikap Kritis Membaca Data',
            'Memahami sifat basis dan bentuk kurva eksponen melatih siswa membaca laporan data dan grafik berita secara kritis. Saat melihat grafik pertumbuhan di media, jangan hanya menilai kemiringan garis secara sekilas; periksa selalu nilai awal data, apakah basis pertumbuhannya lebih dari satu, serta apakah skala sumbu pada grafik dibuat merata agar tidak terkecoh oleh penyajian visual yang menyesatkan.',
        ];
    }

    private static function inggrisBias(): array
    {
        return [
            '## Beyond Literal Word-for-Word Translation',
            'Critical reading means engaging actively with an English text rather than merely translating words literally one by one into another language. When students rely solely on literal translation, they may understand basic surface vocabulary yet fail to grasp why a writer chose certain expressions, what underlying claim is being advanced, or whether that claim deserves trust.',
            'An active critical reader constantly asks analytical questions while reading international news reports, editorials, or academic essays: What is the writer’s main purpose? Which claims are supported by independent evidence? What voices or facts might be missing from this article?',
            '## Separating Verified Facts from Subjective Opinions',
            'Every text carries an author perspective, so distinguishing between verified facts and subjective opinions is an essential first step. Verified facts are statements rooted in observable records or measurable data that can be checked independently—for instance, "According to municipal records, public library visits rose by 18% in 2025."',
            'In contrast, subjective opinions reflect personal judgment or value claims—such as calling that library "the most inspiring building ever constructed." Writers often signal opinions through word connotations and emotional tone. Compare two headlines about the exact same school rule: "District Updates Attendance Policy" sounds neutral and administrative, whereas "District Imposes Harsh Crackdown on Students" uses loaded words like "imposes" and "harsh crackdown" to nudge readers toward a negative emotional reaction.',
            '## Detecting Author Bias and Selective Evidence',
            'Bias in informational writing rarely appears as an obvious falsehood; more often, it operates subtly through selective evidence, also known as cherry-picking. Even when every individual statistic cited in an editorial is factually accurate, the article remains biased if the author highlights data supporting one preferred stance while deliberately omitting credible counterarguments and contradictory studies.',
            'For example, an opinion piece arguing that remote work boosts happiness might cite one favorable survey while ignoring three major studies documenting teamwork and communication challenges. To judge how balanced and objective a report truly is, critical readers verify whether multiple viewpoints are represented fairly, whether both proponents and critics are quoted with neutral attribution, and whether statistics include full context.',
            '## Practical Checklist for Evaluating International Sources',
            'Before citing an international news story or scholarly source, run three quick verification habits:',
            '- Inspect word choice and tone: watch for emotionally charged adjectives or exaggerated verbs that replace factual precision.',
            '- Check source balance: look for diverse perspectives, primary records, or peer-reviewed citations rather than one-sided anecdotes.',
            '- Verify numerical context: check sample sizes, timeframes, and whether any counterevidence was left out.',
            '## From Critical Reading to Paraphrasing and Debate',
            'Practicing critical questioning does far more than protect readers from biased media; it directly improves academic writing and spoken debate. True paraphrasing does not mean swapping one or two synonyms while keeping the exact original sentence structure or copying sentences without quotation marks. Instead, readers who have analyzed the writer’s main claim, tone, and supporting proof understand the idea deeply enough to restate it accurately in fresh words.',
            'In spoken debates and argumentative essays, the same habit helps students build evidence-based arguments while quickly spotting hidden assumptions and weak, one-sided sources used by opponents.',
        ];
    }

    private static function inggrisArgument(): array
    {
        return [
            '## Core Structure of a Persuasive Argumentative Essay',
            'A persuasive argumentative essay aims to convince readers through sound reasoning rather than emotional pressure. Its foundation rests on a clear thesis statement that defines the writer’s central claim early so every paragraph remains focused. To keep that thesis credible, writers back each point with logical links, empirical records, and verifiable evidence instead of vague personal anecdotes.',
            'Strong writers also address counterarguments respectfully and fairly. Rather than hiding opposing viewpoints or pretending no disagreement exists, engaging with the strongest version of an opponent’s point—and answering it with evidence—demonstrates depth of understanding and makes the final conclusion far more trustworthy.',
            '## Why Logical Fallacies Sound Convincing on the Surface',
            'Weak arguments frequently rely on logical fallacies: predictable errors in reasoning that sound persuasive at first glance because they trigger quick emotional reactions, yet collapse under careful scrutiny. Recognizing common fallacies protects readers from misleading headlines, advertisements, and social media posts while strengthening their own academic drafts.',
            '## Three Common Fallacies: Hasty Generalization, Strawman, and Ad Hominem',
            'The first widespread flaw is hasty generalization, which occurs when a writer draws a sweeping universal rule from only one or two isolated examples. For instance, claiming "My neighbor’s electric bike broke down last month, proving all electric vehicles are unreliable," or concluding that digital tablets ruin discipline everywhere because two students forgot their homework, leaps far beyond what tiny samples can support. A sound claim requires broader representative data and careful qualification.',
            'The second common error is the strawman fallacy. Instead of answering an opponent’s actual proposal, a writer distorts or exaggerates that stance into an extreme caricature that is much easier to attack. Imagine Person A calmly proposing longer library hours on weekends, and Person B replying, "So you want librarians to work nonstop with zero days off?" Because Person B misrepresented a reasonable schedule adjustment into an absurd extreme, the reply attacks a strawman rather than engaging in a fair rebuttal.',
            'A third frequent flaw is the ad hominem attack, which shifts attention away from the merit of an argument toward irrelevant personal traits or past mistakes of the speaker. Saying "We cannot trust Maya’s urban transit proposal because she once failed her driving test" criticizes Maya personally instead of evaluating whether her transit data and logic work.',
            '## Revising Weak Drafts into Sound Logic',
            'When peer-reviewing an essay or listening to a public debate, spotting these fallacies reveals exactly how to fix weak reasoning. If a draft contains an ad hominem remark, the best revision is to remove the personal attack and critique the opposing claim directly using data and clear logic. If a paragraph commits a hasty generalization, replace isolated stories with verified studies or narrow the claim honestly.',
            '## Key Takeaways for Academic Writing and Civic Life',
            'Mastering thesis clarity, fair counterargument engagement, and fallacy detection benefits students well beyond classroom tests. It equips citizens to evaluate persuasive media critically, resist manipulative claims, and contribute constructive, evidence-based ideas to public discussions.',
        ];
    }

    private static function ipaEkosistem(): array
    {
        return [
            '## Interaksi Komponen Biotik dan Abiotik',
            'Ekosistem merupakan suatu sistem ekologi yang terbentuk dari hubungan timbal balik antara makhluk hidup dan lingkungannya. Komponen biotik mencakup seluruh organisme hidup seperti tumbuhan hijau, hewan pemakan tumbuhan maupun daging, serta mikroorganisme. Sementara itu, komponen abiotik terdiri atas unsur fisik dan kimia tak hidup, seperti cahaya matahari, air, tanah, dan suhu.',
            'Kedua komponen ini saling bergantung erat: cahaya matahari, air, dan nutrien tanah menopang pertumbuhan tumbuhan, sedangkan aktivitas makhluk hidup—seperti perakaran tanaman yang menahan erosi dan mikroba yang menyuburkan tanah—ikut menjaga kualitas lingkungan abiotik.',
            '## Aliran Energi dalam Rantai dan Jaring Makanan',
            'Energi di dalam ekosistem mengalir satu arah melalui rantai makanan dan jaring makanan yang saling terhubung. Pintu masuk utama energi adalah produsen autotrof—seperti tumbuhan hijau, padi, jagung, dan fitoplankton—yang mampu mengubah energi cahaya matahari menjadi energi kimia melalui fotosintesis.',
            'Energi dari produsen berpindah ke konsumen tingkat I (herbivora seperti belalang atau tikus), lalu ke konsumen tingkat II dan seterusnya hingga predator puncak seperti ular atau burung elang. Namun, hanya sebagian kecil energi—sekitar 10 persen—yang benar-benar tersimpan dan berpindah ke tingkat trofik berikutnya. Sebagian besar energi pada setiap tingkat trofik digunakan oleh organisme untuk proses metabolisme, bergerak, dan tumbuh, serta dilepaskan ke lingkungan sebagai panas.',
            'Karena adanya penyusutan energi di tiap perpindahan tingkat trofik tersebut, jumlah energi yang diterima konsumen puncak jauh lebih kecil daripada energi total produsen, sehingga rantai makanan di alam jarang memiliki lebih dari lima atau enam tingkat trofik.',
            '## Peran Vital Dekomposer dalam Daur Ulang Materi',
            'Berbeda dengan energi yang mengalir satu arah, materi dan unsur hara berputar membentuk siklus tertutup berkat peran pengurai atau dekomposer, seperti bakteri dan jamur. Dekomposer bekerja menguraikan daun gugur, kayu lapuk, serta sisa atau bangkai makhluk hidup menjadi senyawa anorganik dan mineral tanah.',
            'Nutrien hasil penguraian tersebut kemudian diserap kembali oleh akar tumbuhan sebagai produsen. Jika seluruh dekomposer musnah, sisa organisme mati akan menumpuk di permukaan bumi, siklus hara terputus, tanah kehilangan kesuburan, dan tumbuhan akhirnya gagal tumbuh.',
            '## Spesies Kunci, Jaring Kompleks, dan Efek Berantai',
            'Dalam jaring makanan alami yang memiliki keanekaragaman hayati tinggi, setiap konsumen umumnya memiliki lebih dari satu sumber makanan alternatif sehingga ekosistem lebih lentur menahan gangguan. Sebaliknya, lahan pertanian monokultur yang hanya menanam satu jenis tumbuhan memiliki jaring makanan sederhana dan sedikit predator alami, sehingga sangat rentan terhadap ledakan serangan hama.',
            'Keseimbangan ini juga sangat bergantung pada spesies kunci—yaitu spesies yang perannya sangat menentukan kestabilan struktur ekosistem, misalnya predator puncak atau penyerbuk utama. Ambil contoh rantai makanan sawah: Padi → Tikus → Ular → Elang. Apabila populasi ular menurun drastis akibat perburuan, populasi tikus akan melonjak tajam dan mengancam hasil panen padi. Efek berantai trofik (trophic cascade) semacam ini membuktikan bahwa hilangnya satu spesies kunci dapat memicu ledakan hama sekaligus kelangkaan spesies lain.',
            '## Upaya Konservasi dan Keseimbangan Alam',
            'Menjaga keseimbangan jaring makanan tidak bisa dilakukan dengan membasmi predator ataupun menghilangkan pengurai. Upaya konservasi jangka panjang yang paling efektif adalah melindungi keutuhan habitat alami dan mengendalikan perburuan spesies kunci agar aliran energi, daur nutrien, dan kestabilan seluruh tingkat trofik tetap terjaga.',
        ];
    }

    private static function ipaEnergi(): array
    {
        return [
            '## Mengapa Transisi Energi Bersih Dibutuhkan',
            'Selama lebih dari satu abad, pasokan listrik dan transportasi dunia bertumpu pada bahan bakar fosil seperti batu bara, minyak bumi, dan gas alam. Pembakaran bahan bakar fosil melepaskan gas rumah kaca dalam jumlah besar yang mempercepat pemanasan global, sementara cadangannya di perut bumi bersifat terbatas. Oleh sebab itu, transisi energi menuju energi terbarukan bertujuan ganda: menekan emisi karbon sekaligus menjaga ketahanan energi jangka panjang dari sumber alam yang berkelanjutan seperti matahari, angin, dan panas bumi.',
            '## Cara Kerja Panel Surya Fotovoltaik dan Turbin Angin',
            'Setiap teknologi pembangkit terbarukan memiliki prinsip konversi energi tersendiri. Panel surya fotovoltaik bekerja tanpa bagian mekanik bergerak atau turbin uap; sel fotovoltaik berbahan semikonduktor silikon menyerap foton cahaya matahari dan langsung mengubahnya menjadi arus listrik searah (DC) melalui efek fotovoltaik, sebelum diubah menjadi arus bolak-balik (AC) untuk pemakaian rumah tangga.',
            'Sementara itu, pembangkit listrik tenaga angin memanfaatkan energi kinetik pergerakan udara. Hembusan angin mendorong bilah rotor turbin hingga berputar, dan putaran poros tersebut menggerakkan generator elektromagnetik untuk menghasilkan energi listrik.',
            '## Keunggulan Strategis Panas Bumi (Geotermal) di Indonesia',
            'Indonesia menempati posisi unik dalam peta energi bersih dunia karena terletak di sepanjang cincin api vulkanik (Ring of Fire). Kondisi geologis ini menyediakan cadangan reservoir uap dan air panas bawah tanah (energi panas bumi atau geotermal) yang sangat melimpah.',
            'Keunggulan paling menonjol dari pembangkit panas bumi dibandingkan panel surya atau turbin angin terletak pada kestabilan pasokannya. Panas bumi tidak bergantung pada cuaca mendung maupun pergantian siang dan malam, sehingga mampu memasok listrik secara kontinu sepanjang 24 jam sebagai tulang punggung beban dasar (baseload). Dalam perencanaan energi daerah, kawasan yang memiliki aktivitas geotermal kuat tetapi kecepatan anginnya lemah jauh lebih rasional mengandalkan panas bumi daripada memaksakan turbin angin.',
            '## Tantangan Intermiten dan Solusi Penyimpanan Energi',
            'Kendati ramah lingkungan, pembangkit listrik tenaga surya dan angin memiliki tantangan teknis berupa sifat intermiten—yaitu produksi listriknya berubah-ubah mengikuti kondisi cuaca dan waktu. Panel surya mencapai puncak produksi saat siang terik dan berhenti memproduksi daya pada malam hari, sedangkan turbin angin melemah saat udara tenang.',
            'Jika pembangkit intermiten dipasang besar-besaran tanpa penyeimbang, kelebihan daya di siang hari bisa terbuang percuma sementara kebutuhan puncak pada malam hari atau saat musim mendung dapat memicu gangguan pasokan. Untuk mengatasinya, sistem energi modern memadukan dua komponen kunci:',
            '- Sistem baterai penyimpan energi (energy storage): menampung kelebihan listrik saat cuaca cerah atau angin kencang agar dapat disalurkan kembali pada malam hari atau saat langit mendung.',
            '- Jaringan listrik pintar (smart grid): memantau dan menyeimbangkan suplai serta permintaan listrik secara real-time, sekaligus mengintegrasikan berbagai pembangkit bersih secara otomatis agar tegangan jaringan tetap stabil.',
            '## Rangkuman Menuju Sistem Listrik Berkelanjutan',
            'Keberhasilan transisi listrik bersih tidak hanya ditentukan oleh banyaknya panel surya atau kincir angin yang dibangun, melainkan oleh keselarasan antara pemilihan potensi sumber daya lokal, dukungan baterai penyimpan, dan kecerdasan pengelolaan jaringan smart grid.',
        ];
    }

    private static function ipsRempah(): array
    {
        return [
            '## Simpul Perdagangan Maritim Sebelum Era Eropa',
            'Jauh sebelum pelayaran bangsa Eropa modern mencapai Asia pada abad ke-16, kepulauan Nusantara telah memegang posisi sentral sebagai simpul utama perdagangan maritim internasional melalui Jalur Rempah. Beragam komoditas aromatik bernilai ekonomi tinggi dari Nusantara sangat diburu di pasar dunia untuk pengawet makanan, obat-obatan, hingga bumbu masakan.',
            'Komoditas unggulan tersebut tersebar khas antarpulau: cengkih berasal dari Kepulauan Maluku, pala dan fuli dari Kepulauan Banda, sedangkan lada dihasilkan melimpah di Sumatra dan Jawa. Pedagang dari Asia Timur (terutama Tiongkok), anak benua India, serta Timur Tengah dan Arab berlayar melintasi Samudra Hindia dan Laut Cina Selatan untuk memperoleh rempah langsung dari kawasan Nusantara.',
            '## Angin Muson dan Kota Pelabuhan Kosmopolitan',
            'Aktivitas pelayaran tradisional di Jalur Rempah sangat dipengaruhi oleh siklus angin muson yang berganti arah setiap enam bulan sekali. Karena kapal layar bertumpu pada dorongan angin, seorang pedagang dari India yang berlayar menuju Nusantara saat angin bertiup ke timur harus menunggu sekitar setengah tahun hingga angin muson berbalik arah sebelum dapat berlayar pulang dengan aman.',
            'Masa singgah berbulan-bulan menunggu peralihan angin inilah yang mendorong tumbuhnya kota-kota pelabuhan kosmopolitan yang ramai, seperti Sriwijaya, Malaka, Banten, dan Makassar. Selama masa singgah, para pelaut tidak sekadar bertransaksi barang dagangan, tetapi juga hidup berdampingan dengan penduduk lokal sehingga melahirkan pertukaran bahasa, adat istiadat, tradisi kuliner, penyebaran agama, hingga pengetahuan navigasi lintas peradaban.',
            '## Kedatangan Armada Eropa dan Perubahan ke Monopoli',
            'Tingginya harga jual serta keuntungan besar rempah di pasar Eropa mendorong armada dagang Eropa—dimulai oleh Portugis dan kemudian disusul Belanda (VOC)—berlayar mencari langsung sumber rempah pada abad ke-16. Kehadiran mereka membawa perubahan drastis dalam tata niaga maritim Nusantara.',
            'Jika sebelumnya pelabuhan-pelabuhan Nusantara beroperasi sebagai jejaring perdagangan terbuka lintas bangsa yang saling menguntungkan, armada dagang Eropa berupaya memaksakan praktik monopoli perdagangan. Upaya menguasai pasokan cengkih, pala, dan lada secara sepihak itu sering ditempuh lewat kekuatan militer, blokade laut, pengawasan ketat jalur niaga, serta pemaksaan perjanjian sepihak terhadap penguasa lokal.',
            '## Masyarakat Nusantara sebagai Pelaku Aktif Sejarah',
            'Mempelajari sejarah Jalur Rempah mengubah cara pandang penting bagi generasi muda: masyarakat Nusantara bukanlah sekadar objek pasif yang menunggu kedatangan bangsa asing. Jauh sebelum era kolonialisme, petani, pelaut, dan kerajaan-kerajaan maritim Nusantara telah aktif membudidayakan komoditas unggulan, membangun teknologi perkapalan dan navigasi, mengelola pelabuhan bertaraf internasional, serta menjalin diplomasi niaga lintas benua.',
            '## Warisan Jalur Rempah bagi Indonesia Masa Kini',
            'Kisah Jalur Rempah memberikan pelajaran strategis bagi pembangunan Indonesia sebagai negara maritim masa kini. Letak geografis di persimpangan samudra merupakan kekuatan besar yang harus dimanfaatkan melalui keterhubungan antarpulau yang kuat, pengembangan pelabuhan berdaya saing, diversifikasi mitra dagang, serta kedaulatan perdagangan yang adil bagi seluruh rakyat.',
        ];
    }

    private static function indoArgumentasi(): array
    {
        return [
            '## Hakikat Teks Argumentasi dan Kekuatan Bukti',
            'Teks argumentasi adalah karangan yang bertujuan meyakinkan pembaca terhadap suatu gagasan atau pandangan melalui penalaran logis yang ditopang oleh fakta empiris dan sumber terpercaya. Di sinilah letak perbedaan mendasar antara opini pribadi biasa dan argumen yang kuat. Opini yang disampaikan tanpa dukungan data—seperti sekadar berkata "Membaca memang aktivitas terbaik sedunia"—hanya menjadi klaim sepihak yang rapuh saat diuji.',
            'Sebaliknya, pernyataan yang dilengkapi data terukur, misalnya "Survei literasi daerah menunjukkan siswa yang membaca 20 menit sehari memiliki skor pemahaman teks 24% lebih tinggi," memberikan dasar pembuktian objektif yang dapat diperiksa ulang oleh pembaca.',
            '## Struktur Utuh Teks Argumentasi',
            'Agar alur pemikiran mudah diikuti dan meyakinkan, paragraf atau teks argumentasi yang utuh disusun mengikuti tiga bagian struktur utama:',
            '- Tesis (pernyataan sikap): berisi gagasan pokok dan posisi tegas penulis mengenai topik yang dibahas sejak awal tulisan.',
            '- Rangkaian argumen pendukung: memaparkan alasan logis yang diperkuat fakta empiris, data statistik terpercaya, hasil riset, atau kutipan ahli, termasuk menanggapi sudut pandang lain secara objektif.',
            '- Penegasan ulang: merangkum kembali kesimpulan logis berdasarkan bukti-bukti yang telah dipaparkan agar pendirian penulis makin mantap tanpa membuka topik baru yang menyimpang.',
            '## Tantangan Opini Publik dan Hoaks di Era Media Sosial',
            'Pada era arus informasi cepat di media sosial, pembaca kerap berhadapan dengan artikel yang menyaru sebagai opini kritis padahal penuh manipulasi emosi. Ciri konten yang patut diwaspadai sebagai disinformasi atau berita palsu (hoaks) adalah penggunaan judul provokatif atau sensasional yang mencampuradukkan luapan emosi dengan fakta sepotong di luar konteks aslinya.',
            'Salah satu pola keliru yang sering beredar adalah informasi daur ulang, misalnya foto atau berita banjir tahun 2018 yang disebarkan ulang hari ini dengan keterangan seolah-olah baru saja terjadi pagi ini agar memicu kepanikan dan cepat dibagikan.',
            '## Tiga Langkah Praktis Verifikasi Fakta',
            'Keterampilan literasi media menuntut setiap pembaca bersikap tenang dan kritis sebelum mempercayai maupun meneruskan tautan informasi atau infografik di grup pesan. Lakukan tiga pemeriksaan pokok berikut ini:',
            '- Cek keaslian dan kredibilitas sumber: pastikan lembaga penulis, media, atau institusi penerbitnya jelas dan dapat dipertanggungjawabkan, bukan akun anonim.',
            '- Periksa tanggal terbit asli: pastikan waktu kejadian dan tahun publikasi masih relevan agar terhindar dari jebakan berita lama yang didaur ulang.',
            '- Pahami konteks data secara utuh: telusuri laporan resmi atau isi berita selengkapnya—jangan hanya membaca judul atau komentar warganet—untuk memastikan angka statistik tidak dipotong maknanya.',
            '## Etika Berdiskusi Publik secara Santun dan Bertanggung Jawab',
            'Memadukan ketajaman struktur teks argumentasi dan kedisiplinan verifikasi data berdampak langsung pada kualitas ruang diskusi publik. Pelajar yang terbiasa membangun argumen di atas bukti nyata tidak mudah terpancing hoaks maupun menyerang pribadi orang lain, sehingga mampu menyuarakan pendapat di ruang kelas maupun media sosial secara santun, jernih, bebas hoaks, dan bertanggung jawab.',
        ];
    }
}
