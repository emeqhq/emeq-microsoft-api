<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Data;

/**
 * De ingelogde gebruiker uit `GET /me`. `id` is de stabiele object-id in de tenant;
 * `mail` en `displayName` kunnen leeg zijn (gebruiker zonder mailbox).
 */
final readonly class MailboxIdentity
{
    public function __construct(
        public string $id,
        public string $userPrincipalName,
        public ?string $mail = null,
        public ?string $displayName = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            userPrincipalName: (string) $data['userPrincipalName'],
            mail: is_string($data['mail'] ?? null) ? $data['mail'] : null,
            displayName: is_string($data['displayName'] ?? null) ? $data['displayName'] : null,
        );
    }
}
