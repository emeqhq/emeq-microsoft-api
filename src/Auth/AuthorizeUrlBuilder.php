<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Auth;

use Emeq\MicrosoftApi\Data\AuthorizeUrlParameters;

/**
 * Bouwt de consent-URL (`{authority}/authorize`) en de admin-consent-URL
 * (`{tenant}/v2.0/adminconsent`). Geen Saloon-request: de browser van de
 * eindgebruiker voert de GET uit; de Hub bewaart en verifieert de state.
 */
final class AuthorizeUrlBuilder
{
    public function __construct(
        private readonly string $authBaseUrl,
    ) {
    }

    public function build(AuthorizeUrlParameters $parameters): string
    {
        return mb_rtrim($this->authBaseUrl, '/') . '/authorize?' . http_build_query($parameters->toQuery(), '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Static scope `/.default`: de beheerder keurt alle permissies uit de
     * app-registratie in één keer goed voor de hele tenant. Het endpoint hangt
     * onder `{tenant}/v2.0`, niet onder `{tenant}/oauth2/v2.0`.
     */
    public function buildAdminConsent(string $clientId, string $redirectUri, string $state): string
    {
        $tenantBase = (string) preg_replace('#/oauth2/v2\.0$#', '/v2.0', mb_rtrim($this->authBaseUrl, '/'));

        return $tenantBase . '/adminconsent?' . http_build_query([
            'client_id'    => $clientId,
            'scope'        => 'https://graph.microsoft.com/.default',
            'redirect_uri' => $redirectUri,
            'state'        => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }
}
