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

class ResendTransport extends AbstractTransport
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $endpoint = 'https://api.resend.com/emails',
        private readonly int $timeoutSeconds = 10,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (trim($this->apiKey) === '') {
            throw new TransportException('RESEND_API_KEY belum dikonfigurasi.');
        }

        $original = $message->getOriginalMessage();
        if (! $original instanceof Message) {
            throw new TransportException('Format pesan email tidak didukung oleh ResendTransport.');
        }

        $email = MessageConverter::toEmail($original);

        $fromAddresses = $email->getFrom();
        if ($fromAddresses !== []) {
            $from = $this->formatAddress($fromAddresses[0]);
        } else {
            $fromAddress = trim((string) config('mail.from.address', ''));
            if ($fromAddress === '') {
                throw new TransportException('Alamat pengirim email (MAIL_FROM_ADDRESS) belum dikonfigurasi.');
            }

            $fromName = trim((string) config('mail.from.name', ''));
            $from = $fromName !== '' ? "{$fromName} <{$fromAddress}>" : $fromAddress;
        }

        $to = array_values(array_map($this->formatAddress(...), $email->getTo()));
        if ($to === []) {
            throw new TransportException('Penerima email (to) tidak boleh kosong.');
        }

        $payload = [
            'from' => $from,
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

        $replyTo = array_values(array_map($this->formatAddress(...), $email->getReplyTo()));
        if ($replyTo !== []) {
            $payload['reply_to'] = $replyTo;
        }

        $subject = $email->getSubject();
        if ($subject !== null && $subject !== '') {
            $payload['subject'] = $subject;
        }

        $html = $this->normalizeBody($email->getHtmlBody());
        if ($html !== null && $html !== '') {
            $payload['html'] = $html;
        }

        $text = $this->normalizeBody($email->getTextBody());
        if ($text !== null && $text !== '') {
            $payload['text'] = $text;
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->acceptJson()
                ->asJson()
                ->timeout($this->timeoutSeconds)
                ->post($this->endpoint, $payload);
        } catch (Throwable $e) {
            throw new TransportException(
                'Gagal menghubungi Resend API: ' . $this->redactSecrets($e->getMessage()),
                is_int($e->getCode()) ? $e->getCode() : 0,
                $e
            );
        }

        if (! $response->successful()) {
            $body = $response->json();
            $resendName = is_array($body) && isset($body['name']) ? trim((string) $body['name']) : '';
            $resendMessage = is_array($body) && isset($body['message'])
                ? trim((string) $body['message'])
                : trim($response->body());

            $detailParts = array_filter([
                $resendName !== '' ? "[{$resendName}]" : null,
                $resendMessage !== '' ? $resendMessage : null,
            ]);
            $details = $this->redactSecrets(implode(' ', $detailParts));

            throw new TransportException(
                sprintf(
                    'Resend API gagal dengan HTTP %d%s',
                    $response->status(),
                    $details !== '' ? ': ' . $details : '.'
                ),
                $response->status()
            );
        }
    }

    private function formatAddress(Address $address): string
    {
        $email = trim($address->getAddress());
        $name = trim($address->getName());

        return $name !== '' ? "{$name} <{$email}>" : $email;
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
        return 'resend';
    }
}
