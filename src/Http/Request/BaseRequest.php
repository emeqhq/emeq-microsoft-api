<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Http\Request;

use Saloon\Http\Request;

/**
 * Gedeelde basis voor Graph-requests op een mailbox.
 */
abstract class BaseRequest extends Request
{
    /**
     * Zonder mailbox de mailbox van de ingelogde gebruiker (`/me`), met mailbox
     * een gedeelde of gedelegeerde mailbox (`/users/{id|userPrincipalName}`).
     */
    protected static function mailboxRoot(?string $mailbox): string
    {
        return null === $mailbox ? '/me' : '/users/' . rawurlencode($mailbox);
    }
}
