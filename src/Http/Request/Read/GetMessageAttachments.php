<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Http\Request\Read;

use Emeq\MicrosoftApi\Http\Request\BaseRequest;
use Saloon\Enums\Method;

/**
 * Bijlagen van een bericht — `GET /me/messages/{id}/attachments` of
 * `GET /users/{mailbox}/messages/{id}/attachments`.
 *
 * `size` is de Graph-maat, niet de bytelengte van de inhoud; lees die uit
 * GetAttachmentContent.
 */
final class GetMessageAttachments extends BaseRequest
{
    protected Method $method = Method::GET;

    /**
     * @param  list<string>  $select
     */
    public function __construct(
        private readonly string $messageId,
        private readonly ?string $mailbox = null,
        private readonly array $select = [],
    ) {
    }

    public function resolveEndpoint(): string
    {
        return self::mailboxRoot($this->mailbox) . '/messages/' . rawurlencode($this->messageId) . '/attachments';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultQuery(): array
    {
        return [] === $this->select ? [] : ['$select' => implode(',', $this->select)];
    }
}
