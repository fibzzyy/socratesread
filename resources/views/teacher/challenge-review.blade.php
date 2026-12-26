@extends('layouts.teacher')

@section('title', 'Tinjau nilai '.$student->name)
@section('breadcrumb', 'Laporan nilai / Tinjau')

@section('content')
    <section class="stage-heading" aria-labelledby="review-title">
        <div>
            <p class="eyebrow">TANTANGAN GURU · {{ $document->title }}</p>
            <h1 id="review-title">{{ $student->name }}</h1>
            <p class="welcome-subtitle">Skor saat ini {{ $submission->score }}/100. Nilai yang kamu simpan menggantikan nilai AI.</p>
        </div>
        <a class="back-link" href="{{ route('teacher.reports') }}"><x-icon name="arrow-left" /> <span>Kembali ke laporan</span></a>
    </section>

    @if (session('status'))
        <div class="auth-notice mb-4" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('teacher.challenge_review.update', [$document, $student]) }}" class="space-y-4">
        @csrf
        @method('PATCH')

        @foreach ($submission->answers ?? [] as $id => $entry)
            <article class="panel p-5">
                <div class="mb-2 flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-500">
                    <span>Soal {{ $loop->iteration }}</span>
                    <span>{{ ($entry['type'] ?? '') === 'essay' ? 'Esai' : 'Pilihan ganda' }}</span>
                    <span>{{ $entry['points_earned'] ?? 0 }} dari {{ $entry['points_max'] ?? 0 }} poin</span>
                    @if ($entry['needs_review'] ?? false)
                        <span class="text-amber-700">Perlu ditinjau: dinilai rumus cadangan</span>
                    @elseif ($entry['teacher_reviewed'] ?? false)
                        <span class="text-emerald-700">Sudah ditinjau</span>
                    @endif
                </div>
                <h2 class="text-base font-bold text-slate-900">{{ $entry['question'] ?? 'Soal' }}</h2>

                @if (($entry['type'] ?? '') === 'essay')
                    <p class="mt-3 text-xs font-semibold text-slate-500">Jawaban siswa</p>
                    <p class="whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $entry['student_answer'] ?? '(Tidak diisi)' }}</p>
                    <p class="mt-3 text-xs font-semibold text-slate-500">Kunci jawaban</p>
                    <p class="text-sm leading-relaxed text-slate-700">{{ $entry['model_answer'] ?? 'Belum ada kunci jawaban.' }}</p>

                    <div class="mt-4 grid gap-3 sm:grid-cols-[8rem_1fr]">
                        <div>
                            <label for="score-{{ $id }}" class="text-xs font-semibold text-slate-700">Nilai (0–100)</label>
                            <input id="score-{{ $id }}" name="scores[{{ $id }}]" type="number" min="0" max="100" step="1" required class="upload-field bg-white" value="{{ old("scores.$id", (int) ($entry['quality_percent'] ?? 0)) }}">
                        </div>
                        <div>
                            <label for="note-{{ $id }}" class="text-xs font-semibold text-slate-700">Catatan untuk siswa (opsional)</label>
                            <input id="note-{{ $id }}" name="notes[{{ $id }}]" type="text" maxlength="500" class="upload-field bg-white" value="{{ old("notes.$id", $entry['teacher_note'] ?? '') }}">
                        </div>
                    </div>
                @else
                    <p class="mt-3 text-sm text-slate-800">Jawaban: {{ $entry['chosen_text'] ?? '(Tidak dijawab)' }}</p>
                    <p class="text-sm text-slate-600">Kunci: {{ $entry['correct_text'] ?? '-' }}</p>
                @endif
            </article>
        @endforeach

        @if (collect($submission->answers ?? [])->contains('type', 'essay'))
            <p class="text-xs text-slate-500">Nilai di bawah 40 dihitung 0 poin, sama seperti penilaian otomatis.</p>
            <button type="submit" class="challenge-button">Simpan nilai</button>
        @endif
    </form>
@endsection
