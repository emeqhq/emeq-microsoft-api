<?php

declare(strict_types=1);

use Emeq\MicrosoftApi\Auth\AuthConnector;
use Emeq\MicrosoftApi\Auth\AuthorizationCodeRequest;
use Emeq\MicrosoftApi\Auth\RefreshTokenRequest;
use Emeq\MicrosoftApi\Contracts\MicrosoftCredentialResolver;
use Emeq\MicrosoftApi\Contracts\TokenStore;
use Emeq\MicrosoftApi\Exceptions\AuthenticationException;
use Emeq\MicrosoftApi\Microsoft;
use Emeq\MicrosoftApi\Tests\Support\FakeCredentialResolver;
use Emeq\MicrosoftApi\Tests\Support\RecordingTokenStore;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

beforeEach(function (): void {
    app()->bind(MicrosoftCredentialResolver::class, fn () => FakeCredentialResolver::with());
    app()->bind(TokenStore::class, fn () => new RecordingTokenStore());
});

it('builds the authorization_code form body for the token endpoint', function (): void {
    $request = new AuthorizationCodeRequest(microsoftCreds(), 'the-code');

    expect($request->getMethod())->toBe(Method::POST)
        ->and($request->resolveEndpoint())->toBe('/token')
        ->and($request->body()->all())->toBe([
            'grant_type'    => 'authorization_code',
            'client_id'     => 'cid',
            'client_secret' => 'sec',
            'redirect_uri'  => 'https://hub.emeq.test/v1/oauth/microsoft/callback',
            'scope'         => 'offline_access Mail.Read',
            'code'          => 'the-code',
        ]);
});

it('builds the refresh_token form body', function (): void {
    $request = new RefreshTokenRequest(microsoftCreds(), 'the-refresh');

    expect($request->getMethod())->toBe(Method::POST)
        ->and($request->resolveEndpoint())->toBe('/token')
        ->and($request->body()->all())->toBe([
            'grant_type'    => 'refresh_token',
            'client_id'     => 'cid',
            'client_secret' => 'sec',
            'scope'         => 'offline_access Mail.Read',
            'refresh_token' => 'the-refresh',
        ]);
});

it('exchanges an authorization code into a token bundle with refresh token and scope', function (): void {
    $mock = new MockClient([
        AuthorizationCodeRequest::class => MockResponse::make([
            'token_type'    => 'Bearer',
            'scope'         => 'Mail.Read User.Read profile openid email',
            'expires_in'    => 3599,
            'access_token'  => 'acc',
            'refresh_token' => 'ref',
            'id_token'      => 'idt',
        ]),
    ]);
    app(AuthConnector::class)->withMockClient($mock);

    $token = app(Microsoft::class)->exchangeAuthorizationCode('the-code');

    expect($token->accessToken)->toBe('acc')
        ->and($token->refreshToken)->toBe('ref')
        ->and($token->scope)->toBe('Mail.Read User.Read profile openid email')
        ->and($token->isExpired())->toBeFalse();

    $mock->assertSent(fn ($request, $response): bool => 'https://login.microsoftonline.com/organizations/oauth2/v2.0/token' === (string) $response->getPendingRequest()->getUri());
});

it('turns a token-endpoint error into an AuthenticationException with a typed TokenError', function (): void {
    app(AuthConnector::class)->withMockClient(new MockClient([
        AuthorizationCodeRequest::class => MockResponse::make([
            'error'             => 'invalid_grant',
            'error_description' => 'AADSTS65001: The user or administrator has not consented.',
            'error_codes'       => [65001],
            'trace_id'          => 't',
        ], 400),
    ]));

    try {
        app(Microsoft::class)->exchangeAuthorizationCode('the-code');
        $this->fail('expected AuthenticationException');
    } catch (AuthenticationException $e) {
        expect($e->status)->toBe(400)
            ->and($e->tokenError?->error)->toBe('invalid_grant')
            ->and($e->tokenError?->errorCodes)->toBe([65001])
            ->and($e->tokenError?->errorDescription)->toBe('AADSTS65001: The user or administrator has not consented.')
            ->and($e->tokenError?->hasErrorCode(65001))->toBeTrue()
            ->and($e->requiresReconsent)->toBeFalse()
            ->and($e->getMessage())->toContain('invalid_grant')
            ->and($e->getMessage())->toContain('65001')
            ->and($e->getMessage())->not->toContain('sec');
    }
});

it('never puts a token in the message of a malformed token response', function (): void {
    app(AuthConnector::class)->withMockClient(new MockClient([
        AuthorizationCodeRequest::class => MockResponse::make([
            'token_type'   => 'Bearer',
            'expires_in'   => 3599,
            'access_token' => 'leaky-access-token',
        ]),
    ]));

    try {
        app(Microsoft::class)->exchangeAuthorizationCode('the-code');
        $this->fail('expected AuthenticationException');
    } catch (AuthenticationException $e) {
        expect($e->getMessage())->not->toContain('leaky-access-token')
            ->and($e->getMessage())->toContain('refresh_token');
    }
});
