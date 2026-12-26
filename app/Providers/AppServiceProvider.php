<?php

namespace App\Providers;

use App\Mail\Transport\BrevoTransport;
use App\Mail\Transport\ResendTransport;
use App\Services\AI\CascadeLanguageModelProvider;
use App\Services\AI\Contracts\LanguageModel;
use App\Services\AI\GeminiLanguageModelProvider;
use App\Services\AI\OpenRouterResponsesProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (defined('Pdo\\Pgsql::ATTR_DISABLE_PREPARES')) {
            // Avoid stale named query plans in Neon's pool after schema changes.
            $options = config('database.connections.pgsql.options', []);
            $options[\PDO::ATTR_EMULATE_PREPARES] = false;
            $options[constant('Pdo\\Pgsql::ATTR_DISABLE_PREPARES')] = true;
            config(['database.connections.pgsql.options' => $options]);
        }

        $this->app->bind(LanguageModel::class, function () {
            $provider = config('ai.provider', 'cascade');
            $gemini = ['name' => 'Gemini (Utama)', 'provider' => $this->app->make(GeminiLanguageModelProvider::class)];
            $openRouter = ['name' => 'OpenRouter (Cadangan)', 'provider' => $this->app->make(OpenRouterResponsesProvider::class)];

            $providers = match ($provider) {
                'openrouter' => [$openRouter],
                'gemini' => [$gemini],
                'cascade' => [$gemini, $openRouter],
                default => throw new RuntimeException("AI provider [{$provider}] is not supported."),
            };

            // Hosting memutus permintaan pada 60 detik; sisakan waktu untuk nilai cadangan dan penyimpanan.
            $deadline = $this->app->runningInConsole()
                ? null
                : (float) request()->server('REQUEST_TIME_FLOAT', microtime(true)) + (int) config('ai.request_budget_seconds', 45);

            return new CascadeLanguageModelProvider($providers, $deadline);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production' || isset($_ENV['VERCEL']) || getenv('VERCEL')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        Mail::extend('brevo', fn (array $config = []) => new BrevoTransport(
            (string) config('services.brevo.api_key', ''),
            (string) config('services.brevo.endpoint', 'https://api.brevo.com/v3/smtp/email'),
            (int) config('services.brevo.timeout', 10),
        ));

        Mail::extend('resend', fn (array $config = []) => new ResendTransport(
            (string) config('services.resend.key', ''),
            (string) config('services.resend.endpoint', 'https://api.resend.com/emails'),
            (int) config('services.resend.timeout', 10),
        ));

        $this->configureRateLimiting();
    }

    /**
     * Configure per-user AI rate limiters so shared NAT IPs do not block each other.
     */
    private function configureRateLimiting(): void
    {
        $keyFor = static fn (Request $request): string => (string) ($request->user()?->id ?: $request->ip());

        $jsonOrStandard429 = static function (string $message): \Closure {
            return static function (Request $request, array $headers) use ($message) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 429, $headers);
                }

                return response($message, 429, $headers);
            };
        };

        // Satu sekolah sering berbagi satu IP, jadi batas ketat dihitung per email atau sesi, bukan per IP.
        RateLimiter::for('auth-form', function (Request $request) use ($jsonOrStandard429) {
            $email = $request->input('email');
            $who = is_string($email) && $email !== '' ? Str::lower(trim($email)) : $request->session()->getId();
            $response = $jsonOrStandard429('Terlalu banyak percobaan. Tunggu satu menit lalu coba lagi.');

            return [
                Limit::perMinute(6)->by('auth-form:'.$request->path().'|'.sha1($who).'|'.$request->ip())->response($response),
                Limit::perMinute(120)->by('auth-form-ip:'.$request->path().'|'.$request->ip())->response($response),
            ];
        });

        RateLimiter::for('ai-student-coach', function (Request $request) use ($keyFor, $jsonOrStandard429) {
            $key = $keyFor($request);

            return [
                Limit::perMinute(6)
                    ->by('ai-student-coach-min:'.$key)
                    ->response($jsonOrStandard429('Terlalu banyak permintaan ke Socrates Coach. Tunggu sebentar sebelum mencoba lagi.')),
                // Pertanyaan yang gagal tidak memotong kuota siswa, jadi percobaannya tetap perlu batas sendiri.
                Limit::perDay(2 * (int) config('ai.limits.requests_per_day', 30))
                    ->by('ai-student-coach-day:'.$key)
                    ->response($jsonOrStandard429('Batas harian Tutor AI tercapai. Silakan coba lagi besok.')),
            ];
        });

        RateLimiter::for('ai-student-eval', function (Request $request) use ($keyFor, $jsonOrStandard429) {
            $key = $keyFor($request);

            return [
                Limit::perMinute(10)
                    ->by('ai-student-eval-min:'.$key)
                    ->response($jsonOrStandard429('Terlalu banyak permintaan evaluasi AI. Tunggu beberapa detik sebelum mencoba lagi.')),
                Limit::perDay((int) config('ai.limits.student_eval_per_day', 150))
                    ->by('ai-student-eval-day:'.$key)
                    ->response($jsonOrStandard429('Batas harian pemeriksaan jawaban tercapai. Silakan lanjutkan besok.')),
            ];
        });

        RateLimiter::for('ai-teacher-heavy', function (Request $request) use ($keyFor, $jsonOrStandard429) {
            $key = $keyFor($request);

            return [
                Limit::perMinute(5)
                    ->by('ai-teacher-heavy-min:'.$key)
                    ->response($jsonOrStandard429('Terlalu banyak permintaan pemrosesan AI per menit. Tunggu sebentar sebelum mencoba lagi.')),
                Limit::perDay((int) config('ai.limits.teacher_heavy_per_day', 20))
                    ->by('ai-teacher-heavy-day:'.$request->route()?->getName().':'.$key)
                    ->response($jsonOrStandard429('Batas harian pemrosesan dokumen AI telah tercapai. Silakan coba lagi besok.')),
            ];
        });

        RateLimiter::for('ai-teacher-assist', function (Request $request) use ($keyFor, $jsonOrStandard429) {
            $key = $keyFor($request);

            return [
                Limit::perMinute(10)
                    ->by('ai-teacher-assist-min:'.$key)
                    ->response($jsonOrStandard429('Terlalu banyak permintaan asisten AI per menit. Tunggu sebentar sebelum mencoba lagi.')),
                Limit::perDay((int) config('ai.limits.teacher_assist_per_day', 60))
                    ->by('ai-teacher-assist-day:'.$key)
                    ->response($jsonOrStandard429('Batas harian penggunaan asisten AI telah tercapai. Silakan coba lagi besok.')),
            ];
        });

        RateLimiter::for('demo-login', function (Request $request) {
            return Limit::perMinute(60)
                ->by('demo-login:'.$request->ip())
                ->response(function (Request $request, array $headers) {
                    $retryAfter = (int) ($headers['Retry-After'] ?? 60);
                    $message = "Terlalu banyak percobaan masuk demo. Silakan tunggu {$retryAfter} detik lalu coba lagi.";

                    if ($request->expectsJson()) {
                        return response()->json(['message' => $message], 429, $headers);
                    }

                    return redirect()
                        ->route('login')
                        ->withErrors(['email' => $message]);
                });
        });

        RateLimiter::for('ai-teacher-diagnostics', function (Request $request) use ($keyFor, $jsonOrStandard429) {
            $key = $keyFor($request);

            return Limit::perMinute(5)
                ->by('ai-teacher-diag-min:'.$key)
                ->response($jsonOrStandard429('Terlalu banyak permintaan diagnostik pembelajaran. Tunggu sebentar sebelum mencoba lagi.'));
        });
    }
}
