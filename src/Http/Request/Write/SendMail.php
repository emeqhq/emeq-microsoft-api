<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Http\Request\Write;

use Emeq\MicrosoftApi\Enums\BodyType;
use Emeq\MicrosoftApi\Http\Request\BaseRequest;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Mail versturen — `POST /me/sendMail` of `POST /users/{mailbox}/sendMail`.
 *
 * Bezit de Graph-veldnamen; de caller levert neutrale input. Bijlagen gaan als
 * `fileAttachment` met base64 `contentBytes` in dezelfde call. Graph begrenst een
 * write-request op 4 MB, dus de bijlagen samen (na base64) moeten daaronder
 * blijven; groter vraagt een concept + upload-sessie (Mail.ReadWrite), die deze
 * SDK niet heeft. `from` = versturen namens een andere mailbox (Mail.Send.Shared +
 * Send As/Send on Behalf in Exchange). Antwoord: 202 zonder body.
 */
final class SendMail extends BaseRequest implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  list<string>  $to
     * @param  list<string>  $cc
     * @param  list<string>  $bcc
     * @param  list<array{name: string, contentType: string, content: string}>  $attachments  `content` = ruwe bytes
     * @param  list<array{address: string, name?: string}>  $replyTo
     */
    public function __construct(
        private readonly string $subject,
        private readonly string $content,
        private readonly BodyType $bodyType,
        private readonly array $to,
        private readonly array $cc = [],
        private readonly array $bcc = [],
        private readonly ?string $from = null,
        private readonly array $attachments = [],
        private readonly bool $saveToSentItems = true,
        private readonly ?string $mailbox = null,
        private readonly array $replyTo = [],
    ) {
    }

    public function resolveEndpoint(): string
    {
        return self::mailboxRoot($this->mailbox) . '/sendMail';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        $message = array_filter([
            'subject'       => $this->subject,
            'body'          => ['contentType' => $this->bodyType->value, 'content' => $this->content],
            'toRecipients'  => self::recipients($this->to),
            'ccRecipients'  => self::recipients($this->cc),
            'bccRecipients' => self::recipients($this->bcc),
            'replyTo'       => self::namedRecipients($this->replyTo),
            'from'          => null === $this->from ? null : ['emailAddress' => ['address' => $this->from]],
            'attachments'   => array_map(static fn (array $attachment): array => [
                '@odata.type'  => '#microsoft.graph.fileAttachment',
                'name'         => $attachment['name'],
                'contentType'  => $attachment['contentType'],
                'contentBytes' => base64_encode($attachment['content']),
            ], $this->attachments),
        ], static fn (mixed $value): bool => null !== $value && [] !== $value);

        // Graph: alleen meesturen als het false is; de default is true.
        return $this->saveToSentItems ? ['message' => $message] : ['message' => $message, 'saveToSentItems' => false];
    }

    /**
     * @param  list<string>  $addresses
     * @return list<array{emailAddress: array{address: string}}>
     */
    private static function recipients(array $addresses): array
    {
        return array_map(static fn (string $address): array => ['emailAddress' => ['address' => $address]], $addresses);
    }

    /**
     * @param  list<array{address: string, name?: string}>  $recipients
     * @return list<array{emailAddress: array{address: string, name?: string}}>
     */
    private static function namedRecipients(array $recipients): array
    {
        return array_map(static fn (array $recipient): array => ['emailAddress' => array_filter(
            ['address' => $recipient['address'], 'name' => $recipient['name'] ?? ''],
            static fn (string $value): bool => '' !== $value,
        )], $recipients);
    }
}
