<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tidak ada halaman yang memakai parameter URL berbentuk array (?q[]=x), sedangkan nilainya
 * diperlakukan sebagai teks di banyak tempat dan berakhir sebagai galat 500.
 */
class IgnoreArrayQuery
{
    public function handle(Request $request, Closure $next): Response
    {
        foreach ($request->query->all() as $key => $value) {
            if (is_array($value)) {
                $request->query->remove($key);
            }
        }

        return $next($request);
    }
}
