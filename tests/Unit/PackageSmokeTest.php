<?php

declare(strict_types=1);

use Emeq\MicrosoftApi\Auth\AuthConnector;
use Emeq\MicrosoftApi\Auth\AuthorizeUrlBuilder;
use Emeq\MicrosoftApi\Auth\CacheTokenStore;
use Emeq\MicrosoftApi\Auth\OAuthAuthenticator;
use Emeq\MicrosoftApi\Contracts\MicrosoftCredentialResolver;
use Emeq\MicrosoftApi\Contracts\TokenStore;
use Emeq\MicrosoftApi\Exceptions\MissingCredentialResolverException;
use Emeq\MicrosoftApi\Exceptions\MissingTokenStoreException;
use Emeq\MicrosoftApi\Http\GraphConnector;
use Emeq\MicrosoftApi\Microsoft;
use Emeq\MicrosoftApi\MicrosoftServiceProvider;
use Emeq\MicrosoftApi\Tests\Support\FakeCredentialResolver;

it('registers the service provider', function (): void {
    expect(app()->getProvider(MicrosoftServiceProvider::class))->toBeInstanceOf(MicrosoftServiceProvider::class);
});

it('publishes the microsoft config', function (): void {
    expect(config('microsoft.auth_base_url'))->toBe('https://login.microsoftonline.com/organizations/oauth2/v2.0')
        ->and(config('microsoft.graph_base_url'))->toBe('https://graph.microsoft.com/v1.0')
        ->and(config('microsoft.cache.ttl_safety_margin'))->toBe(300);
});

it('binds AuthConnector as a singleton at the organizations authority', function (): void {
    expect(app(AuthConnector::class))->toBe(app(AuthConnector::class))
        ->and(app(AuthConnector::class)->resolveBaseUrl())->toBe('https://login.microsoftonline.com/organizations/oauth2/v2.0')
        ->and(app(AuthorizeUrlBuilder::class))->toBe(app(AuthorizeUrlBuilder::class));
});

it('throws MissingCredentialResolverException when no resolver is bound', function (): void {
    expect(fn () => app(Microsoft::class))->toThrow(MissingCredentialResolverException::class);
});

it('throws MissingTokenStoreException when a resolver is bound but no store', function (): void {
    app()->bind(MicrosoftCredentialResolver::class, fn () => FakeCredentialResolver::with());

    expect(fn () => app(Microsoft::class))->toThrow(MissingTokenStoreException::class);
});

it('resolves the client and builds a Graph connector', function (): void {
    app()->bind(MicrosoftCredentialResolver::class, fn () => FakeCredentialResolver::with());
    app()->bind(TokenStore::class, CacheTokenStore::class);

    $microsoft = app(Microsoft::class);

    expect($microsoft->credentials()->clientId)->toBe('test-client-id')
        ->and($microsoft->tokenStore())->toBeInstanceOf(CacheTokenStore::class)
        ->and($microsoft->authenticator())->toBeInstanceOf(OAuthAuthenticator::class)
        ->and($microsoft->connector())->toBeInstanceOf(GraphConnector::class)
        ->and($microsoft->connector()->resolveBaseUrl())->toBe('https://graph.microsoft.com/v1.0');
});
