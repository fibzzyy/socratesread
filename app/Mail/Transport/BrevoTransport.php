<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\MessageConverter;
use Throwable;

class BrevoTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $endpoint = 'https://api.brevo.com/v3/smtp/email',
        private readonly int $timeoutSeconds = 10,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new TransportException('BREVO_API_KEY belum dikonfigurasi.');
        }

        $original = $message->getOriginalMessage();
        if (! $original instanceof Message) {
            throw new TransportException('Format pesan email tidak didukung oleh BrevoTransport.');
        }

        $email = MessageConverter::toEmail($original);

        $fromAddresses = $email->getFrom();
        if ($fromAddresses !== []) {
            $sender = $this->formatAddress($fromAddresses[0]);
        } else {
            $fromAddress = trim((string) config('mail.from.address', ''));
            if ($fromAddress === '') {
                throw new TransportException('Alamat pengirim email (MAIL_FROM_ADDRESS) belum dikonfigurasi.');
            }

            $sender = ['email' => $fromAddress];
            $fromName = trim((string) config('mail.from.name', ''));
            if ($fromName !== '') {
                $sender['name'] = $fromName;
            }
        }

        $to = array_values(array_map($this->formatAddress(...), $email->getTo()));
        if ($to === []) {
            throw new TransportException('Penerima email (to) tidak boleh kosong.');
        }

        $payload = [
            'sender' => $sender,
            'to' => $to,
        ];

        $cc = array_values(array_map($this->formatAddress(...), $email->getCc()));
        if ($cc !== []) {
            $payload['cc'] = $cc;
        }

        $bcc = array_values(array_map($this->formatAddress(...), $email->getBcc()));
        if ($bcc !== []) {
            $payload['bcc'] = $bcc;
        }

        $replyToAddresses = $email->getReplyTo();
        if ($replyToAddresses !== []) {
            $payload['replyTo'] = $this->formatAddress($replyToAddresses[0]);
        }

        $subject = $email->getSubject();
        if ($subject !== null && $subject !== '') {
            $payload['subject'] = $subject;
        }

        $htmlContent = $this->normalizeBody($email->getHtmlBody());
        if ($htmlContent !== null && $htmlContent !== '') {
            $payload['htmlContent'] = $htmlContent;
        }

        $textContent = $this->normalizeBody($email->getTextBody());
        if ($textContent !== null && $textContent !== '') {
            $payload['textContent'] = $textContent;
        }

        try {
            $response = Http::withHeaders([
                'api-key' => $this->apiKey,
                'accept' => 'application/json',
            ])
                ->asJson()
                ->timeout($this->timeoutSeconds)
                ->post($this->endpoint, $payload);
        } catch (Throwable $e) {
            throw new TransportException(
                'Gagal menghubungi Brevo API: ' . $this->redactSecrets($e->getMessage()),
                is_int($e->getCode()) ? $e->getCode() : 0,
                $e
            );
        }

        if (! $response->successful()) {
            $body = $response->json();
            $brevoCode = is_array($body) && isset($body['code']) ? trim((string) $body['code']) : '';
            $brevoMessage = is_array($body) && isset($body['message'])
                ? trim((string) $body['message'])
                : trim($response->body());

            $detailParts = array_filter([$brevoCode !== '' ? "[{$brevoCode}]" : null, $brevoMessage !== '' ? $brevoMessage : null]);
            $details = $this->redactSecrets(implode(' ', $detailParts));

            throw new TransportException(
                sprintf(
                    'Brevo API gagal dengan HTTP %d%s',
                    $response->status(),
                    $details !== '' ? ': ' . $details : '.'
                ),
                $response->status()
            );
        }
    }

    /**
     * @return array{email: string, name?: string}
     */
    private function formatAddress(Address $address): array
    {
        $formatted = ['email' => $address->getAddress()];
        $name = trim($address->getName());

        if ($name !== '') {
            $formatted['name'] = $name;
        }

        return $formatted;
    }

    private function normalizeBody(mixed $body): ?string
    {
        if (is_string($body)) {
            return $body;
        }

        if (is_resource($body)) {
            $contents = stream_get_contents($body);

            return is_string($contents) ? $contents : null;
        }

        return null;
    }

    private function redactSecrets(string $message): string
    {
        if ($this->apiKey === '') {
            return $message;
        }

        return str_replace($this->apiKey, '[REDACTED]', $message);
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
