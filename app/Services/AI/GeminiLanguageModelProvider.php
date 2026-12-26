<?php

namespace App\Services\AI;

use App\Services\AI\Contracts\LanguageModel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class GeminiLanguageModelProvider implements LanguageModel
{
    public function isConfigured(): bool
    {
        return is_string(config('services.gemini.api_key'))
            && trim((string) config('services.gemini.api_key')) !== '';
    }

    public function respond(array $messages, string $instructions, array $options = []): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $apiKey = trim((string) config('services.gemini.api_key'));
        $model = (string) ($options['model'] ?? config('services.gemini.model', 'gemini-3.5-flash-lite'));
        $timeout = (int) ($options['timeout'] ?? config('ai.limits.timeout_seconds', 60));

        $contents = [];
        foreach ($messages as $msg) {
            $role = ($msg['role'] ?? 'user') === 'assistant' ? 'model' : 'user';
            $text = trim((string) ($msg['content'] ?? ''));
            if ($text !== '') {
                $contents[] = [
                    'role' => $role,
                    'parts' => [['text' => $text]],
                ];
            }
        }

        $payload = [
            'contents' => $contents,
            // Penggunanya anak sekolah, jadi saringan tidak mengikuti bawaan model.
            'safetySettings' => array_map(
                static fn (string $category): array => ['category' => $category, 'threshold' => 'BLOCK_MEDIUM_AND_ABOVE'],
                [
                    'HARM_CATEGORY_HARASSMENT',
                    'HARM_CATEGORY_HATE_SPEECH',
                    'HARM_CATEGORY_SEXUALLY_EXPLICIT',
                    'HARM_CATEGORY_DANGEROUS_CONTENT',
                ]
            ),
        ];

        if (trim($instructions) !== '') {
            $payload['systemInstruction'] = [
                'parts' => [['text' => trim($instructions)]],
            ];
        }

        $generationConfig = [];
        if (isset($options['temperature'])) {
            $generationConfig['temperature'] = (float) $options['temperature'];
        }
        if (isset($options['max_output_tokens'])) {
            $generationConfig['maxOutputTokens'] = (int) $options['max_output_tokens'];
        }
        if (! empty($options['json_mode']) || ! empty($options['response_schema'])) {
            $generationConfig['responseMimeType'] = 'application/json';
            if (! empty($options['response_schema'])) {
                $generationConfig['responseSchema'] = $options['response_schema'];
            }
        }
        if (! empty($generationConfig)) {
            $payload['generationConfig'] = $generationConfig;
        }

        $endpoint = "{$baseUrl}/models/{$model}:generateContent";
        $maxAttempts = max(1, (int) ($options['max_attempts'] ?? 2));
        $lastException = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                // Kunci dikirim lewat header: URL ikut tercetak di pesan galat koneksi dan log.
                $http = Http::acceptJson()
                    ->asJson()
                    ->withHeaders(['x-goog-api-key' => $apiKey])
                    ->connectTimeout(10)
                    ->timeout($timeout);

                if (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_V4')) {
                    $http = $http->withOptions(['curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4]]);
                }

                $response = $http->post($endpoint, $payload);

                if ($response->successful()) {
                    $finishReason = (string) $response->json('candidates.0.finishReason', '');
                    $blockReason = (string) $response->json('promptFeedback.blockReason', '');
                    if ($blockReason !== '' || in_array($finishReason, ['SAFETY', 'PROHIBITED_CONTENT', 'BLOCKLIST', 'SPII'], true)) {
                        throw new RuntimeException('Gemini blocked the response: '.($blockReason ?: $finishReason).'.');
                    }

                    $parts = $response->json('candidates.0.content.parts');
                    if (is_array($parts)) {
                        $combined = implode('', array_map(
                            fn ($p) => is_array($p) ? (string) ($p['text'] ?? '') : '',
                            $parts
                        ));
                        if (trim($combined) !== '') {
                            return trim($combined);
                        }
                    }

                    Log::warning('Gemini generateContent returned empty text.', [
                        'attempt' => $attempt,
                        'model' => $model,
                    ]);

                    if ($attempt < $maxAttempts) {
                        continue;
                    }

                    throw new RuntimeException('Gemini returned an empty completion.');
                }

                $status = $response->status();
                $body = $response->body();

                Log::warning('Gemini generateContent request failed.', [
                    'attempt' => $attempt,
                    'status' => $status,
                    'model' => $model,
                    'body' => mb_substr($body, 0, 300),
                ]);

                if (in_array($status, [429, 500, 502, 503, 504], true) && $attempt < $maxAttempts) {
                    usleep(400000);
                    continue;
                }

                throw new RuntimeException("Gemini API request failed with status {$status}.");
            } catch (ConnectionException $e) {
                $lastException = $e;
                if ($attempt < $maxAttempts) {
                    usleep(400000);
                    continue;
                }
            } catch (Throwable $e) {
                $lastException = $e;
                break;
            }
        }

        throw $lastException ?? new RuntimeException('Gemini API request failed unexpectedly.');
    }
}
