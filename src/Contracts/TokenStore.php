<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Contracts;

use Emeq\MicrosoftApi\Data\AccessToken;
use Emeq\MicrosoftApi\Data\MicrosoftCredentials;

/**
 * Persistence-seam voor de tokenbundle (access + roterend refresh-token).
 *
 * De SDK bezit géén token-opslag. Microsoft geeft bij een refresh een nieuw
 * refresh-token en verwacht dat de client het oude weggooit, dus put() moet de
 * geroteerde bundle opslaan vóór de volgende API-call. Implementaties sleutelen op
 * `$credentials->fingerprint()`, niet op clientId (gedeeld over alle tenants).
 */
interface TokenStore
{
    public function get(MicrosoftCredentials $credentials): ?AccessToken;

    public function put(MicrosoftCredentials $credentials, AccessToken $token): void;
}
