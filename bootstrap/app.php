<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\IgnoreArrayQuery;
use App\Http\Middleware\SecurityHeaders;

return tap(Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => EnsureRole::class]);
        // Header X-Forwarded-* hanya dipercaya bila server menyebut proxynya. Di Vercel nilainya diisi vercel.json.
        // Berkas .env belum terbaca di tahap ini, jadi TRUSTED_PROXIES harus berupa variabel lingkungan server.
        $middleware->trustProxies(at: isset($_ENV['VERCEL']) || getenv('VERCEL') ? '*' : (getenv('TRUSTED_PROXIES') ?: null));
        // Mengganti kata sandi mengeluarkan akun dari perangkat lain.
        $middleware->authenticateSessions();
        $middleware->append([SecurityHeaders::class, IgnoreArrayQuery::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            if ($request->hasSession() && auth()->check()) {
                return redirect()->route(auth()->user()->role === 'teacher' ? 'teacher.dashboard' : 'dashboard');
            }

            if ($request->hasSession()) {
                $request->session()->regenerateToken();
            }

            $target = $request->routeIs('login', 'login.demo') ? route('login') : url()->previous();

            return redirect($target)
                ->withInput($request->except('password', 'password_confirmation', '_token'))
                ->with('notice', 'Sesi halaman diperbarui otomatis. Silakan coba sekali lagi.');
        });
    })->create(), function (Application $app): void {
        if (isset($_ENV['VERCEL']) || getenv('VERCEL')) {
            $app->useStoragePath('/tmp/storage');
        }
    });
