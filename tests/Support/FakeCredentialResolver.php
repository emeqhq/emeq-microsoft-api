<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Tests\Support;

use Emeq\MicrosoftApi\Contracts\MicrosoftCredentialResolver;
use Emeq\MicrosoftApi\Data\MicrosoftCredentials;

final class FakeCredentialResolver implements MicrosoftCredentialResolver
{
    public function __construct(
        private readonly MicrosoftCredentials $credentials,
    ) {
    }

    public static function with(
        string $clientId = 'test-client-id',
        string $clientSecret = 'test-client-secret',
        string $redirectUri = 'https://hub.emeq.test/v1/oauth/microsoft/callback',
        string $connectionRef = 'conn-test',
        string $scope = 'openid profile email offline_access User.Read Mail.Read',
    ): self {
        return new self(new MicrosoftCredentials(
            clientId: $clientId,
            clientSecret: $clientSecret,
            redirectUri: $redirectUri,
            connectionRef: $connectionRef,
            scope: $scope,
        ));
    }

    public function resolve(): MicrosoftCredentials
    {
        return $this->credentials;
    }
}
