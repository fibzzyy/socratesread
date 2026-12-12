<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\TeacherClass;
use App\Services\GamificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, GamificationService $gamification): View|RedirectResponse
    {
        $user = auth()->user();
        if ($user->role === 'teacher') {
            return redirect()->route('teacher.dashboard');
        }

        // Simpan pilihan tingkat agar Dashboard dan Reading Room selalu memakai jenjang yang sama.
        $currentGrade = (int) ($user->currentGrade() ?? ($user->entry_grade ?? 10));
        $defaultGrade = (string) $currentGrade;
        $selectedGrade = $request->query('grade', $request->session()->get('learning_grade', $defaultGrade));
        if (! in_array($selectedGrade, ['10', '11', '12', 'all'], true)) {
            $selectedGrade = $defaultGrade;
        }
        if ($request->query('grade') === null
            && $selectedGrade !== 'all'
            && (int) $selectedGrade > $currentGrade) {
            $selectedGrade = $defaultGrade;
        }
        $request->session()->put('learning_grade', $selectedGrade);

        $selectedGradeNumeric = $selectedGrade !== 'all' ? (int) $selectedGrade : null;
        $isPriorGrade = $user->isPriorGrade($selectedGradeNumeric);
        $isFutureGrade = $selectedGradeNumeric !== null && $selectedGradeNumeric > $currentGrade;
        $classrooms = TeacherClass::query()
            ->join('classroom_memberships', 'classroom_memberships.classroom_id', '=', 'teacher_classes.id')
            ->where('classroom_memberships.student_id', $user->id)
            ->select('teacher_classes.*', 'classroom_memberships.joined_at as membership_joined_at')
            ->with('teacher:id,name')
            ->orderBy('teacher_classes.name')
            ->get();
        $selectedClassrooms = $classrooms
            ->filter(fn ($classroom) => $selectedGrade === 'all'
                || ! $classroom->target_grade
                || (string) $classroom->target_grade === 'all'
                || (string) $classroom->target_grade === $selectedGrade)
            ->values();
        $hasEnrolledClass = $classrooms->isNotEmpty();
        $hasClassForSelectedGrade = $selectedClassrooms->isNotEmpty();

        // Keep historical records so rejoining with the same account restores class progress.
        $classDocumentIds = $selectedClassrooms->isEmpty()
            ? []
            : Document::query()
                ->where(function ($query) use ($selectedClassrooms) {
                    foreach ($selectedClassrooms as $classroom) {
                        $query->orWhere(function ($classDocuments) use ($classroom) {
                            $classDocuments
                                ->where('uploaded_by', $classroom->teacher_id)
                                ->where('category', $classroom->name)
                                ->when($classroom->target_grade, fn ($documents) => $documents->whereIn('target_grade', [
                                    'all', (string) $classroom->target_grade,
                                ]));
                        });
                    }
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

        $summary = $gamification->summary($user, $selectedGrade, $classDocumentIds);
        $weeklyActivity = $gamification->weeklyActivity($user, $selectedGrade, $classDocumentIds);
        $recentActivities = $gamification->recentActivities($user, 5, $selectedGrade, $classDocumentIds);
        if ($classDocumentIds === []) {
            $completedReadings = 0;
            $completedChallenges = 0;
            $weeklyReadingCount = 0;
        } else {
            $classSessions = $user->readingSessions()
                ->whereIn('document_id', $classDocumentIds)
                ->get(['document_id', 'status', 'progress_percent', 'updated_at']);
            $classActivities = $user->learningActivities()
                ->whereIn('document_id', $classDocumentIds)
                ->get(['document_id', 'event_type', 'activity_date']);

            $completedDocIds = $classSessions
                ->filter(fn ($s) => $s->status === 'completed' || (int) $s->progress_percent >= 100)
                ->pluck('document_id')
                ->merge(
                    $classActivities
                        ->where('event_type', 'reading_completed')
                        ->pluck('document_id')
                )
                ->unique();
            $completedReadings = $completedDocIds->count();
            $completedChallenges = $classActivities
                ->where('event_type', 'challenge_completed')
                ->count();

            $weekStart = now()->subDays(6)->startOfDay();
            $weekEnd = now()->endOfDay();
            $weeklyReadingCount = $classSessions
                ->filter(fn ($s) => ($s->status === 'completed' || (int) $s->progress_percent >= 100)
                    && $s->updated_at !== null
                    && $s->updated_at->between($weekStart, $weekEnd))
                ->pluck('document_id')
                ->unique()
                ->count();

            if ($weeklyReadingCount === 0) {
                $weekStartDate = $weekStart->toDateString();
                $weekEndDate = $weekEnd->toDateString();
                $weeklyReadingCount = $classActivities
                    ->where('event_type', 'reading_completed')
                    ->filter(function ($activity) use ($weekStartDate, $weekEndDate) {
                        $date = $activity->activity_date instanceof \DateTimeInterface
                            ? $activity->activity_date->format('Y-m-d')
                            : (string) $activity->activity_date;

                        return $date >= $weekStartDate && $date <= $weekEndDate;
                    })
                    ->count();
            }
        }

        if ($isPriorGrade || ! $hasEnrolledClass) {
            $readingDocuments = collect();
            $activeSession = null;
            $challengeQuestion = null;
        } else {
            $readingDocuments = Document::query()
                ->where('is_published', true)
                ->whereIn('id', $classDocumentIds)
                ->with(['readingSessions' => fn ($query) => $query
                    ->where('user_id', $user->id)
                    ->latest('started_at')
                    ->limit(1)])
                ->latest('created_at')
                ->limit(3)
                ->get();

            $activeSession = $user->readingSessions()
                ->with(['document.questions'])
                ->whereIn('document_id', $classDocumentIds)
                ->where('status', 'in_progress')
                ->latest('started_at')
                ->first();
            $challengeQuestion = $activeSession?->document?->questions?->first();
        }
        $hour = (int) now()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('H');
        $greeting = match (true) {
            $hour >= 4 && $hour < 11 => 'Selamat pagi',
            $hour >= 11 && $hour < 15 => 'Selamat siang',
            $hour >= 15 && $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        return view('welcome', compact(
            'summary', 'weeklyActivity', 'recentActivities', 'completedReadings',
            'completedChallenges', 'weeklyReadingCount', 'readingDocuments',
            'activeSession', 'challengeQuestion',
            'classrooms', 'greeting',
            'user', 'selectedGrade', 'isPriorGrade', 'hasEnrolledClass',
            'hasClassForSelectedGrade', 'currentGrade', 'isFutureGrade',
        ));
    }
}
