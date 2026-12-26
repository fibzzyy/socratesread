<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2563eb">
    <title>Kebijakan Privasi — SocratesRead</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white font-sans text-slate-900 antialiased">
    <main class="mx-auto w-full max-w-2xl px-5 py-10 sm:py-16">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
            <img src="{{ asset('images/logo.png') }}" alt="" class="h-9 w-9 object-contain">
            <span class="font-display text-lg font-extrabold tracking-tight">Socrates<span class="text-blue-600">Read</span></span>
        </a>

        <h1 class="mt-8 text-3xl font-bold tracking-tight">Kebijakan privasi</h1>
        <p class="mt-3 text-sm leading-relaxed text-slate-600">
            Halaman ini menjelaskan data yang disimpan SocratesRead, siapa yang bisa melihatnya, dan apa yang dikirim ke layanan lain.
        </p>

        <div class="mt-8 space-y-8 text-sm leading-relaxed text-slate-700">
            <section>
                <h2 class="text-lg font-bold text-slate-900">Data yang disimpan</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>Data akun: nama, email, asal sekolah, NISN, tingkat kelas, dan foto profil bila diunggah.</li>
                    <li>Kegiatan belajar: bacaan yang dibuka, jawaban, nilai, XP, dan percakapan dengan Socrates Coach.</li>
                    <li>Kata sandi dan kode OTP hanya disimpan dalam bentuk teracak, sehingga tidak bisa dibaca kembali.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900">Yang dikirim ke layanan AI</h2>
                <p class="mt-2">
                    Untuk menilai esai dan menjawab pertanyaan, sistem mengirim teks bacaan, soal, jawaban, dan pesan yang ditulis siswa
                    ke Google Gemini atau OpenRouter. Penyedia model di OpenRouter dapat berganti-ganti.
                    Nama, email, NISN, dan sekolah tidak ikut dikirim oleh sistem.
                </p>
                <p class="mt-2 font-semibold text-slate-900">
                    Jangan menulis nama, nomor telepon, alamat, atau cerita pribadi di kolom jawaban dan percakapan.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900">Siapa yang bisa melihat</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li>Guru melihat profil, jawaban, dan nilai siswa di kelasnya.</li>
                    <li>Siswa di sekolah yang sama melihat nama, foto, dan nilai di papan peringkat.</li>
                    <li>Pengelola SocratesRead dapat mengakses data untuk menjalankan dan memperbaiki layanan.</li>
                    <li>Penyedia hosting, basis data, dan pengiriman email memproses data atas nama SocratesRead.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900">Penilaian oleh AI</h2>
                <p class="mt-2">
                    Nilai esai dari AI bisa keliru. Guru dapat meninjau dan mengubahnya. Tanyakan kepada guru bila nilaimu terasa tidak sesuai.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900">Izin dan penghapusan data</h2>
                <p class="mt-2">
                    Siswa di bawah 18 tahun memerlukan izin orang tua atau wali untuk membuat akun.
                    Siswa, orang tua, atau wali dapat meminta salinan, perbaikan, atau penghapusan data melalui guru atau pengelola SocratesRead.
                </p>
            </section>
        </div>

        <a href="{{ route('register') }}" class="mt-10 inline-block text-sm font-semibold text-blue-600 hover:underline">Kembali ke pendaftaran</a>
    </main>
</body>
</html>
