<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    // Halaman masih memakai skrip dan gaya inline, jadi 'unsafe-inline' belum bisa dilepas.
    private const CONTENT_SECURITY_POLICY = "default-src 'self'; "
        ."script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
        ."style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; "
        ."font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net; "
        ."img-src 'self' data: blob: https://images.unsplash.com; "
        ."connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            // Kamera dipakai siswa untuk memindai kode kelas.
            'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=()',
        ];

        // Server dev Vite memuat aset dari port lain, jadi CSP hanya dilewati saat ia berjalan.
        if (! Vite::isRunningHot()) {
            $headers['Content-Security-Policy'] = self::CONTENT_SECURITY_POLICY;
        }

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }
}
