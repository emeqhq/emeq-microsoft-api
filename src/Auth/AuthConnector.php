<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Auth;

use Saloon\Http\Connector;

/**
 * Saloon-connector voor de token-endpoint van de Microsoft identity platform v2
 * (`{authority}/token`). Los van GraphConnector: geen Bearer, geen retry.
 *
 * Singleton in MicrosoftServiceProvider zodat MockClient-fixtures in tests deze
 * connector ook bereiken.
 */
class AuthConnector extends Connector
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly int $timeoutSeconds = 10,
    ) {
    }

    public function resolveBaseUrl(): string
    {
        return $this->baseUrl;
    }

    protected function defaultHeaders(): array
    {
        return [
            'Accept' => 'application/json',
        ];
    }

    protected function defaultConfig(): array
    {
        return [
            'timeout' => $this->timeoutSeconds,
        ];
    }
}
