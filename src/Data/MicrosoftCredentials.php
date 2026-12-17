<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Data;

use InvalidArgumentException;

/**
 * Per-connection OAuth2-credentials voor de Microsoft identity platform v2.
 *
 * - clientId / clientSecret / redirectUri — de gedeelde multitenant app-registratie.
 * - connectionRef — opaque per-connection id van de host; zonder dit zouden token-
 *   opslag en refresh-lock over tenants heen botsen (clientId is gedeeld).
 * - scope — space-separated delegated scopes; `offline_access` is nodig voor een
 *   refresh-token.
 */
final readonly class MicrosoftCredentials
{
    public function __construct(
        public string $clientId,
        public string $clientSecret,
        public string $redirectUri,
        public string $connectionRef,
        public string $scope,
    ) {
        foreach (['clientId', 'clientSecret', 'redirectUri', 'connectionRef', 'scope'] as $field) {
            if ('' === mb_trim($this->{$field})) {
                throw new InvalidArgumentException("MicrosoftCredentials: {$field} may not be empty.");
            }
        }
    }

    /**
     * Stabiele, niet-omkeerbare per-connection sleutel voor cache + lock. Hasht
     * clientId + connectionRef, nooit de secret.
     */
    public function fingerprint(): string
    {
        return hash('sha256', $this->clientId . '|' . $this->connectionRef);
    }
}
