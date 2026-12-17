<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Contracts;

use Emeq\MicrosoftApi\Data\MicrosoftCredentials;

/**
 * Levert de MicrosoftCredentials voor de huidige request/job/command. De host
 * implementeert dit en bindt het in de container. clientId/clientSecret/redirectUri
 * horen bij de gedeelde multitenant app-registratie; `connectionRef` onderscheidt
 * de koppelingen.
 */
interface MicrosoftCredentialResolver
{
    public function resolve(): MicrosoftCredentials;
}
