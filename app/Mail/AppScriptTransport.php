<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Sends mail through a Google Apps Script web app (GmailApp/MailApp).
 */
class AppScriptTransport extends AbstractTransport
{
    public function __construct(
        protected string $url,
        protected string $secret,
        protected ?string $fromName = null,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        /** @var Email $email */
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $addr = fn ($list) => array_map(fn ($a) => $a->getAddress(), $list);

        $payload = [
            'secret'   => $this->secret,
            'to'       => implode(',', $addr($email->getTo())),
            'cc'       => implode(',', $addr($email->getCc())),
            'bcc'      => implode(',', $addr($email->getBcc())),
            'replyTo'  => implode(',', $addr($email->getReplyTo())),
            'subject'  => $email->getSubject(),
            'body'     => $email->getTextBody() ?? strip_tags((string) $email->getHtmlBody()),
            'htmlBody' => $email->getHtmlBody(),
            'name'     => $this->fromName,
        ];

        $response = Http::timeout(30)
            ->withOptions(['allow_redirects' => ['strict' => false]]) // Apps Script replies via 302
            ->asJson()
            ->post($this->url, $payload);

        $json = $response->json();
        if (! $response->successful() || empty($json['ok'])) {
            throw new TransportException('Apps Script mail failed: ' . $response->body());
        }
    }

    public function __toString(): string
    {
        return 'appscript';
    }
}

