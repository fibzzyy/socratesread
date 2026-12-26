<?php

namespace App\Services\AI;

use App\Services\AI\Contracts\LanguageModel;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class CascadeLanguageModelProvider implements LanguageModel
{
    /** Sisa waktu di bawah ini tidak cukup untuk jawaban yang berguna. */
    private const MIN_CALL_SECONDS = 3;

    protected ?string $lastUsedProvider = null;
    protected ?int $lastExecutionTimeMs = null;

    /**
     * @param array<int, array{name: string, provider: LanguageModel}> $providers
     * @param float|null $deadline Waktu Unix saat seluruh panggilan AI dalam satu permintaan web harus berhenti
     */
    public function __construct(
        protected array $providers = [],
        protected ?float $deadline = null
    ) {}

    public function isConfigured(): bool
    {
        foreach ($this->providers as $entry) {
            if (isset($entry['provider']) && $entry['provider'] instanceof LanguageModel && $entry['provider']->isConfigured()) {
                return true;
            }
        }

        return false;
    }

    public function getLastUsedProvider(): ?string
    {
        return $this->lastUsedProvider;
    }

    public function getLastExecutionTimeMs(): ?int
    {
        return $this->lastExecutionTimeMs;
    }

    /**
     * @param array<int, array{role: string, content: string}> $messages
     * @param array<string, mixed> $options
     */
    public function respond(array $messages, string $instructions, array $options = []): string
    {
        $lastException = null;
        $attempted = [];
        $configuredProviders = array_values(array_filter(
            $this->providers,
            static fn (array $entry): bool => isset($entry['provider'])
                && $entry['provider'] instanceof LanguageModel
                && $entry['provider']->isConfigured()
        ));
        $hasFallback = count($configuredProviders) > 1;

        foreach ($configuredProviders as $entry) {
            $name = $entry['name'] ?? 'unknown';
            $provider = $entry['provider'];

            $secondsLeft = $this->deadline === null ? null : $this->deadline - microtime(true);
            if ($secondsLeft !== null && $secondsLeft < self::MIN_CALL_SECONDS) {
                $lastException ??= new RuntimeException('Batas waktu AI untuk permintaan ini habis.');
                break;
            }

            $attempted[] = $name;

            try {
                $providerOptions = $options;
                // Use fast cascade timeout (e.g., 10-15s) unless explicitly overridden
                if (! isset($providerOptions['timeout'])) {
                    $providerOptions['timeout'] = (int) config('ai.cascade_timeout', 12);
                }
                if ($hasFallback && ! isset($providerOptions['max_attempts'])) {
                    $providerOptions['max_attempts'] = 1;
                }
                if ($secondsLeft !== null) {
                    // Bawaan penyedia adalah 2 percobaan, jadi sisa waktu dibagi agar totalnya tetap cukup.
                    $perAttempt = (int) floor($secondsLeft / max(1, (int) ($providerOptions['max_attempts'] ?? 2)));
                    $providerOptions['timeout'] = max(1, min((int) $providerOptions['timeout'], $perAttempt));
                }

                $startTime = microtime(true);
                $response = $provider->respond($messages, $instructions, $providerOptions);
                $duration = (int) round((microtime(true) - $startTime) * 1000);

                $this->lastUsedProvider = $name;
                $this->lastExecutionTimeMs = $duration;

                Log::info("AI Cascade: Berhasil merespons via {$name} ({$duration}ms)", [
                    'provider' => $name,
                    'duration_ms' => $duration,
                ]);

                return $response;
            } catch (Throwable $e) {
                $lastException = $e;
                Log::warning("AI Cascade: Provider {$name} gagal / timeout, beralih ke provider berikutnya.", [
                    'failed_provider' => $name,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($lastException !== null) {
            throw new RuntimeException(
                "Semua AI provider dalam alur bertingkat gagal (" . implode(' -> ', $attempted) . "): " . $lastException->getMessage(),
                0,
                $lastException
            );
        }

        throw new RuntimeException('Tidak ada AI provider yang terkonfigurasi dalam sistem cascade.');
    }
}
