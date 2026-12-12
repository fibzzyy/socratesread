<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureRole;

return tap(Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->trustProxies(at: '*');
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
