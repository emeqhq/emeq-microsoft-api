<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Auth;

use Emeq\MicrosoftApi\Data\AuthorizeUrlParameters;

/**
 * Bouwt de consent-URL (`{authority}/authorize`). Geen Saloon-request: de browser
 * van de eindgebruiker voert de GET uit; de Hub bewaart en verifieert de state.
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
}
