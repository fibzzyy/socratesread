<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

class ClassroomJoinRedirect
{
    /**
     * Resolve post-auth destination, preserving a valid student classroom QR join intent.
     */
    public static function resolve(Request $request, User $user): string
    {
        $intended = $request->session()->pull('url.intended');
        $fallback = route($user->role === 'teacher' ? 'teacher.dashboard' : 'dashboard');

        if ($user->role !== 'student' || ! is_string($intended) || $intended === '') {
            return $fallback;
        }

        $parts = parse_url($intended);
        if (! is_array($parts)) {
            return $fallback;
        }

        $host = $parts['host'] ?? null;
        if ($host !== null && strcasecmp($host, $request->getHost()) !== 0) {
            return $fallback;
        }

        $expectedPath = parse_url(route('classrooms.index'), PHP_URL_PATH) ?: '/classrooms';
        if (($parts['path'] ?? '') !== $expectedPath) {
            return $fallback;
        }

        parse_str($parts['query'] ?? '', $query);
        $joinCode = $query['join_code'] ?? null;

        if (! is_string($joinCode) || ! preg_match('/^[A-Z0-9]{8}$/i', $joinCode)) {
            return $fallback;
        }

        return route('classrooms.index', [
            'join_code' => strtoupper($joinCode),
            'scan' => 1,
        ]);
    }
}
