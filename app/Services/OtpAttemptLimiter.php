<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class OtpAttemptLimiter
{
    /** Batas salah untuk satu kode. */
    public const MAX_ATTEMPTS = 5;

    /** Batas salah per jam untuk satu akun, tetap berlaku walau kode baru diminta. */
    public const MAX_ATTEMPTS_PER_HOUR = 20;

    public const BLOCKED_MESSAGE = 'Terlalu banyak percobaan OTP yang salah. Tunggu satu jam sebelum mencoba lagi.';

    public function attempts(string $scope): int
    {
        return (int) Cache::get($this->key($scope), 0);
    }

    public function recordFailure(string $scope, int $ttlMinutes = 15): int
    {
        $this->increment($this->hourlyKey($scope), 60);

        return $this->increment($this->key($scope), $ttlMinutes);
    }

    public function blocked(string $scope): bool
    {
        return (int) Cache::get($this->hourlyKey($scope), 0) >= self::MAX_ATTEMPTS_PER_HOUR;
    }

    /** Kode baru dimulai dari nol, tetapi hitungan per jam tidak ikut dihapus. */
    public function clear(string $scope): void
    {
        Cache::forget($this->key($scope));
    }

    public function clearAfterSuccess(string $scope): void
    {
        $this->clear($scope);
        Cache::forget($this->hourlyKey($scope));
    }

    /** add + increment bersifat atomik, jadi permintaan serentak tetap terhitung semua. */
    private function increment(string $key, int $ttlMinutes): int
    {
        Cache::add($key, 0, now()->addMinutes($ttlMinutes));

        return (int) Cache::increment($key);
    }

    private function key(string $scope): string
    {
        return 'otp:attempts:' . $scope;
    }

    private function hourlyKey(string $scope): string
    {
        return 'otp:hourly:' . $scope;
    }
}
