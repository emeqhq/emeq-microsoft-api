<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Http\Request\Read;

use Emeq\MicrosoftApi\Http\Request\BaseRequest;
use Saloon\Enums\Method;

/**
 * Ruwe inhoud van een bijlage — `GET …/messages/{id}/attachments/{id}/$value`.
 *
 * De respons-body is de bijlage zelf (bv. de PDF), geen JSON. Een reference-
 * attachment geeft HTTP 405.
 */
final class GetAttachmentContent extends BaseRequest
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $messageId,
        private readonly string $attachmentId,
        private readonly ?string $mailbox = null,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return self::mailboxRoot($this->mailbox) . '/messages/' . rawurlencode($this->messageId)
            . '/attachments/' . rawurlencode($this->attachmentId) . '/$value';
    }
}
