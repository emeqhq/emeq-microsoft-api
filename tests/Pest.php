<?php

declare(strict_types=1);

use Emeq\MicrosoftApi\Auth\AuthConnector;
use Emeq\MicrosoftApi\Auth\OAuthAuthenticator;
use Emeq\MicrosoftApi\Auth\RefreshTokenRequest;
use Emeq\MicrosoftApi\Contracts\TokenStore;
use Emeq\MicrosoftApi\Data\MicrosoftCredentials;
use Emeq\MicrosoftApi\Http\GraphConnector;
use Emeq\MicrosoftApi\Tests\Support\RecordingTokenStore;
use Emeq\MicrosoftApi\Tests\TestCase;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Support\Facades\Cache;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

uses(TestCase::class)->in(__DIR__);

uses()->beforeEach(function (): void {
    Cache::flush();
})->in(__DIR__);

const MS_AUTH_BASE = 'https://login.microsoftonline.com/organizations/oauth2/v2.0';

function microsoftCreds(string $connectionRef = 'conn-1'): MicrosoftCredentials
{
    return new MicrosoftCredentials(
        clientId: 'cid',
        clientSecret: 'sec',
        redirectUri: 'https://hub.emeq.test/v1/oauth/microsoft/callback',
        connectionRef: $connectionRef,
        scope: 'offline_access Mail.Read',
    );
}

/**
 * @param  array<string, mixed>|MockResponse  $refreshResponse
 * @return array{0: OAuthAuthenticator, 1: MicrosoftCredentials, 2: TokenStore}
 */
function buildMicrosoftAuthenticator(
    array|MockResponse $refreshResponse = ['access_token' => 'acc-new', 'token_type' => 'Bearer', 'expires_in' => 3599, 'refresh_token' => 'ref-new', 'scope' => 'Mail.Read'],
    ?TokenStore $store = null,
    int $safetyMargin = 300,
): array {
    $credentials = microsoftCreds();

    $authConnector = new AuthConnector(baseUrl: MS_AUTH_BASE);
    $authConnector->withMockClient(new MockClient([
        RefreshTokenRequest::class => is_array($refreshResponse) ? MockResponse::make($refreshResponse) : $refreshResponse,
    ]));

    $store ??= new RecordingTokenStore();

    $authenticator = new OAuthAuthenticator(
        credentials: $credentials,
        tokenStore: $store,
        authConnector: $authConnector,
        cacheFactory: app(CacheFactory::class),
        safetyMarginSeconds: $safetyMargin,
        lockWaitSeconds: 5,
        lockTtlSeconds: 10,
    );

    return [$authenticator, $credentials, $store];
}

function makeGraphConnector(?TokenStore $store = null): GraphConnector
{
    [$authenticator] = buildMicrosoftAuthenticator(store: $store);

    return new GraphConnector(
        graphBaseUrl: 'https://graph.microsoft.com/v1.0',
        authenticator: $authenticator,
        tries: 1,
    );
}
