<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\OtpVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Student\AchievementController;
use App\Http\Controllers\Student\ChallengeController;
use App\Http\Controllers\Student\ClassroomEnrollmentController;
use App\Http\Controllers\Student\DashboardController;
use App\Http\Controllers\Student\ProgressController;
use App\Http\Controllers\Student\QuizController;
use App\Http\Controllers\Student\ReadingController;
use App\Http\Controllers\Student\StudentTeacherChallengeController;
use App\Http\Controllers\Teacher\DocumentController;
use App\Http\Controllers\Teacher\ChallengeReviewController;
use App\Http\Controllers\Teacher\ClassroomController;
use App\Http\Controllers\Teacher\ExportController;
use App\Http\Controllers\Teacher\StudentDetailController;
use App\Http\Controllers\Teacher\ReportController;
use App\Http\Controllers\Teacher\TeacherChallengeController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:auth-form');
    Route::post('/login/demo', [AuthenticatedSessionController::class, 'demoLogin'])->middleware('throttle:demo-login')->name('login.demo');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:auth-form');

    Route::get('/verify-otp', [OtpVerificationController::class, 'create'])->name('verification.otp');
    Route::post('/verify-otp', [OtpVerificationController::class, 'store'])->middleware('throttle:auth-form')->name('verification.otp.submit');
    Route::post('/verify-otp/resend', [OtpVerificationController::class, 'resend'])->middleware('throttle:auth-form')->name('verification.otp.resend');

    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendOtp'])->middleware('throttle:auth-form')->name('password.email');
    Route::get('/forgot-password/verify-otp', [PasswordResetController::class, 'showVerifyOtpForm'])->name('password.otp');
    Route::post('/forgot-password/verify-otp', [PasswordResetController::class, 'verifyOtp'])->middleware('throttle:auth-form')->name('password.otp.verify');
    Route::post('/forgot-password/resend-otp', [PasswordResetController::class, 'resendOtp'])->middleware('throttle:auth-form')->name('password.resend');
    Route::get('/reset-password', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->middleware('throttle:auth-form')->name('password.update');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

// Content-Type diambil dari ekstensi, bukan ditebak dari isi, agar unggahan tidak pernah disajikan sebagai HTML.
$serveImage = function (?string $path) {
    $type = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][strtolower(pathinfo((string) $path, PATHINFO_EXTENSION))] ?? null;
    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    abort_unless($path && $type && $disk->exists($path), 404);

    return response()->file($disk->path($path), [
        'Cache-Control' => 'private, max-age=86400',
        'Content-Type' => $type,
        'X-Content-Type-Options' => 'nosniff',
    ]);
};

Route::middleware(['auth', 'signed:relative'])->group(function () use ($serveImage) {
    Route::get('/avatar/{user}', fn (\App\Models\User $user) => $serveImage($user->avatar_path))->name('avatar');
    Route::get('/cover/{user}', fn (\App\Models\User $user) => $serveImage($user->cover_path))->name('cover');
});

Route::get('/', \App\Http\Controllers\LandingPageController::class)->name('home');
Route::view('/privacy', 'privacy')->name('privacy');

Route::middleware('auth')->group(function () {
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/settings/profile', [ProfileController::class, 'edit'])->name('settings.profile');
    Route::put('/settings/profile', [ProfileController::class, 'update'])->name('settings.profile.update');
    Route::put('/settings/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1,settings-password')->name('settings.password.update');
    Route::put('/settings/email', [ProfileController::class, 'updateEmail'])->middleware('throttle:6,1,settings-email')->name('settings.email.update');
    Route::post('/settings/email/verify-otp', [ProfileController::class, 'verifyEmailOtp'])->middleware('throttle:10,1,settings-email-otp')->name('settings.email.verify');
    Route::post('/settings/email/resend-otp', [ProfileController::class, 'resendEmailOtp'])->middleware('throttle:6,1,settings-email')->name('settings.email.resend');
    Route::post('/settings/email/cancel-otp', [ProfileController::class, 'cancelEmailOtp'])->name('settings.email.cancel');
});

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('/classrooms', [ClassroomEnrollmentController::class, 'index'])->name('classrooms.index');
    Route::post('/classrooms/join', [ClassroomEnrollmentController::class, 'store'])->middleware('throttle:6,1,classroom-join')->name('classrooms.join');
    Route::get('/reading/{document?}', [ReadingController::class, 'show'])->whereNumber('document')->name('reading');
    Route::post('/reading/{document}/start', [ReadingController::class, 'startChallenge'])->whereNumber('document')->name('reading.start');
    Route::post('/reading/progress', [ReadingController::class, 'updateProgress'])->name('reading.progress');
    Route::post('/reading/coach', [ReadingController::class, 'coach'])->middleware('throttle:ai-student-coach')->name('reading.coach');
    Route::get('/challenge', [ChallengeController::class, 'show'])->name('challenge');
    Route::post('/challenge/answer', [ChallengeController::class, 'saveAnswer'])->middleware('throttle:ai-student-eval')->name('challenge.answer');
    Route::post('/challenge/complete', [ChallengeController::class, 'complete'])->name('challenge.complete');
    Route::post('/challenge/retry', [ChallengeController::class, 'retry'])->name('challenge.retry');
    Route::get('/quiz', [QuizController::class, 'index'])->name('quiz.index');
    Route::get('/quiz/timed/{document?}', [QuizController::class, 'timed'])->whereNumber('document')->name('quiz.timed');
    Route::get('/quiz/practice/{document?}', [QuizController::class, 'practice'])->whereNumber('document')->name('quiz.practice');
    Route::post('/quiz/draft', [QuizController::class, 'saveDraft'])->middleware('throttle:60,1,quiz-draft')->name('quiz.draft');
    Route::post('/quiz/submit', [QuizController::class, 'submit'])->name('quiz.submit');
    Route::post('/quiz/retry', [QuizController::class, 'retry'])->name('quiz.retry');
    Route::get('/progress', ProgressController::class)->name('progress');
    Route::get('/achievements', [AchievementController::class, 'index'])->name('achievements');
    Route::get('/teacher-challenges/{document}', [StudentTeacherChallengeController::class, 'show'])->whereNumber('document')->name('student.teacher-challenges.show');
    Route::post('/teacher-challenges/{document}/check-question', [StudentTeacherChallengeController::class, 'checkQuestion'])->whereNumber('document')->middleware('throttle:ai-student-eval')->name('student.teacher-challenges.check-question');
    Route::post('/teacher-challenges/{document}/submit', [StudentTeacherChallengeController::class, 'submit'])->whereNumber('document')->middleware('throttle:ai-student-eval')->name('student.teacher-challenges.submit');
});

Route::middleware(['auth', 'role:teacher'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::get('/', TeacherDashboardController::class)->name('dashboard');
    Route::get('/export-progress', [ExportController::class, 'exportCsv'])->name('export.progress');
    Route::get('/students/{student}', [StudentDetailController::class, 'show'])->whereNumber('student')->name('students.show');
    Route::get('/classrooms', [ClassroomController::class, 'index'])->name('classrooms');
    Route::get('/classrooms/{classroom}/members', [ClassroomController::class, 'members'])->whereNumber('classroom')->name('classrooms.members');
    Route::delete('/classrooms/{classroom}/members/{student}', [ClassroomController::class, 'removeMember'])->whereNumber('classroom')->whereNumber('student')->name('classrooms.members.remove');
    Route::post('/classrooms', [ClassroomController::class, 'store'])->middleware('throttle:5,1,classroom-store')->name('classrooms.store');
    Route::post('/classrooms/{classroom}/toggle-status', [ClassroomController::class, 'toggleStatus'])->name('classrooms.toggle-status');
    Route::get('/documents', [DocumentController::class, 'index'])->name('documents');
    Route::get('/documents/processing-status', [DocumentController::class, 'processingStatus'])->name('documents.processing_status');
    Route::get('/documents/{document}/status', [DocumentController::class, 'status'])->whereNumber('document')->name('documents.status');
    Route::post('/documents/{document}/process', [DocumentController::class, 'processAsync'])->whereNumber('document')->middleware('throttle:ai-teacher-heavy')->name('documents.process');
    Route::patch('/documents/{document}/publish', [DocumentController::class, 'togglePublish'])->whereNumber('document')->name('documents.toggle_publish');
    Route::post('/documents', [DocumentController::class, 'store'])->middleware('throttle:ai-teacher-heavy')->name('documents.store');
    Route::patch('/documents/{document}/quiz-duration', [DocumentController::class, 'updateQuizDuration'])->whereNumber('document')->middleware('throttle:ai-teacher-heavy')->name('documents.quiz_duration');
    Route::patch('/documents/{document}/quiz-questions/{quizQuestion}', [DocumentController::class, 'updateQuizQuestion'])->whereNumber('document')->whereNumber('quizQuestion')->name('documents.quiz_questions.update');
    Route::post('/documents/{document}/quiz-questions/{quizQuestion}/regenerate', [DocumentController::class, 'regenerateQuizQuestion'])->whereNumber('document')->whereNumber('quizQuestion')->middleware('throttle:ai-teacher-assist')->name('documents.quiz_questions.regenerate');
    Route::patch('/documents/{document}/body', [DocumentController::class, 'updateBody'])->whereNumber('document')->name('documents.update_body');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->whereNumber('document')->name('documents.destroy');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports');
    Route::post('/reports/learning-diagnostics', [ReportController::class, 'learningDiagnostics'])->middleware('throttle:ai-teacher-diagnostics')->name('reports.learning_diagnostics');
    Route::get('/reports/export-excel', [ReportController::class, 'exportExcel'])->name('reports.export_excel');
    Route::get('/documents/{document}/challenges', [TeacherChallengeController::class, 'index'])->whereNumber('document')->name('documents.challenges.index');
    Route::get('/documents/{document}/challenges/suggestions', [TeacherChallengeController::class, 'suggestions'])->whereNumber('document')->middleware('throttle:ai-teacher-assist')->name('documents.challenges.suggestions');
    Route::post('/documents/{document}/challenges/analyze', [TeacherChallengeController::class, 'analyze'])->whereNumber('document')->middleware('throttle:ai-teacher-assist')->name('documents.challenges.analyze');
    Route::post('/documents/{document}/challenges/recommend-answer', [TeacherChallengeController::class, 'recommendAnswer'])->whereNumber('document')->middleware('throttle:ai-teacher-assist')->name('documents.challenges.recommend_answer');
    Route::post('/documents/{document}/challenges', [TeacherChallengeController::class, 'store'])->whereNumber('document')->name('documents.challenges.store');
    Route::get('/documents/{document}/students/{student}/challenge-review', [ChallengeReviewController::class, 'show'])->whereNumber('document')->whereNumber('student')->name('challenge_review.show');
    Route::patch('/documents/{document}/students/{student}/challenge-review', [ChallengeReviewController::class, 'update'])->whereNumber('document')->whereNumber('student')->name('challenge_review.update');
    Route::delete('/documents/{document}/challenges/{challenge}', [TeacherChallengeController::class, 'destroy'])->whereNumber('document')->name('documents.challenges.destroy');
});
