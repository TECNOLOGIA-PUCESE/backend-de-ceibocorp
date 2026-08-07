<?php

namespace App\Mail\Transport;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;

class MailjetTransport extends AbstractTransport
{
    public function __construct(
        private string $apiKey,
        private string $apiSecret,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $from = $email->getFrom();
        $from = $from[0] ?? new Address(
            (string) config('mail.from.address'),
            (string) config('mail.from.name'),
        );

        $payload = [
            'From' => [
                'Email' => $from->getAddress(),
                'Name'  => $from->getName(),
            ],
            'To' => array_map(fn (Address $to) => [
                'Email' => $to->getAddress(),
                'Name'  => $to->getName(),
            ], $email->getTo()),
            'Subject' => $email->getSubject(),
        ];

        if ($html = $email->getHtmlBody()) {
            $payload['HTMLPart'] = $html;
        }

        if ($text = $email->getTextBody()) {
            $payload['TextPart'] = $text;
        }

        $attachments = [];

        foreach ($email->getAttachments() as $attachment) {
            $attachments[] = [
                'ContentType'   => $attachment->getMediaType() . '/' . $attachment->getMediaSubtype(),
                'Filename'      => $attachment->getFilename() ?? 'attachment',
                'Base64Content' => base64_encode((string) $attachment->getBody()),
            ];
        }

        if ($attachments) {
            $payload['Attachments'] = $attachments;
        }

        $response = Http::withBasicAuth($this->apiKey, $this->apiSecret)
            ->acceptJson()
            ->post('https://api.mailjet.com/v3.1/send', ['Messages' => [$payload]]);

        if (! $response->successful()) {
            throw new \RuntimeException(
                'Mailjet error ' . $response->status() . ': ' . $response->body()
            );
        }
    }

    public function __toString(): string
    {
        return 'mailjet';
    }
}
