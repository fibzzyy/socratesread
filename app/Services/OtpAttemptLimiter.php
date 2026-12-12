<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class OtpAttemptLimiter
{
    public const MAX_ATTEMPTS = 5;

    public function attempts(string $scope): int
    {
        return (int) Cache::get($this->key($scope), 0);
    }

    public function recordFailure(string $scope, int $ttlMinutes = 15): int
    {
        $attempts = $this->attempts($scope) + 1;
        Cache::put($this->key($scope), $attempts, now()->addMinutes($ttlMinutes));

        return $attempts;
    }

    public function exceeded(string $scope): bool
    {
        return $this->attempts($scope) >= self::MAX_ATTEMPTS;
    }

    public function remaining(string $scope): int
    {
        return max(0, self::MAX_ATTEMPTS - $this->attempts($scope));
    }

    public function clear(string $scope): void
    {
        Cache::forget($this->key($scope));
    }

    private function key(string $scope): string
    {
        return 'otp:attempts:' . $scope;
    }
}
