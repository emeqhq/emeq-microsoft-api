<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi;

use Emeq\MicrosoftApi\Auth\AuthConnector;
use Emeq\MicrosoftApi\Auth\AuthorizeUrlBuilder;
use Emeq\MicrosoftApi\Auth\OAuthAuthenticator;
use Emeq\MicrosoftApi\Contracts\MicrosoftCredentialResolver;
use Emeq\MicrosoftApi\Contracts\TokenStore;
use Emeq\MicrosoftApi\Data\MicrosoftCredentials;
use Emeq\MicrosoftApi\Exceptions\MissingCredentialResolverException;
use Emeq\MicrosoftApi\Exceptions\MissingTokenStoreException;
use Emeq\MicrosoftApi\Http\GraphConnector;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Config\Repository;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class MicrosoftServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('microsoft-api')
            ->hasConfigFile('microsoft');
    }

    public function packageRegistered(): void
    {
        // Singleton AuthConnector zodat MockClient-fixtures in tests deze raken.
        $this->app->singleton(AuthConnector::class, function ($app): AuthConnector {
            /** @var Repository $config */
            $config = $app->make('config');

            return new AuthConnector(
                baseUrl: (string) $config->get('microsoft.auth_base_url'),
                timeoutSeconds: (int) $config->get('microsoft.http.timeout', 30),
            );
        });

        $this->app->singleton(AuthorizeUrlBuilder::class, function ($app): AuthorizeUrlBuilder {
            /** @var Repository $config */
            $config = $app->make('config');

            return new AuthorizeUrlBuilder(authBaseUrl: (string) $config->get('microsoft.auth_base_url'));
        });

        $this->app->bind('microsoft.authenticator-factory', function ($app) {
            return function (MicrosoftCredentials $credentials) use ($app): OAuthAuthenticator {
                /** @var Repository $config */
                $config = $app->make('config');

                return new OAuthAuthenticator(
                    credentials: $credentials,
                    tokenStore: $app->make(TokenStore::class),
                    authConnector: $app->make(AuthConnector::class),
                    cacheFactory: $app->make(CacheFactory::class),
                    lockStore: $config->get('microsoft.cache.lock_store'),
                    lockPrefix: (string) $config->get('microsoft.cache.lock_prefix', 'microsoft_refresh_'),
                    safetyMarginSeconds: (int) $config->get('microsoft.cache.ttl_safety_margin', 300),
                    lockWaitSeconds: (int) $config->get('microsoft.cache.lock_wait', 8),
                    lockTtlSeconds: (int) $config->get('microsoft.cache.lock_ttl', 10),
                );
            };
        });

        $this->app->bind('microsoft.connector-factory', function ($app) {
            return function (OAuthAuthenticator $authenticator) use ($app): GraphConnector {
                /** @var Repository $config */
                $config = $app->make('config');

                /** @var array{times: int, sleep: int, on: list<int>} $retry */
                $retry = (array) $config->get('microsoft.http.retry', ['times' => 3, 'sleep' => 1000, 'on' => [429, 500, 502, 503, 504]]);

                return new GraphConnector(
                    graphBaseUrl: (string) $config->get('microsoft.graph_base_url'),
                    authenticator: $authenticator,
                    timeoutSeconds: (int) $config->get('microsoft.http.timeout', 30),
                    tries: (int) $retry['times'],
                    retryInterval: (int) $retry['sleep'],
                    retryOnStatuses: array_map('intval', $retry['on']),
                );
            };
        });

        // Resolver én TokenStore zijn host-verantwoordelijkheid (geen stille defaults).
        $this->app->singleton(Microsoft::class, function ($app): Microsoft {
            if ( ! $app->bound(MicrosoftCredentialResolver::class)) {
                throw MissingCredentialResolverException::notBound();
            }

            if ( ! $app->bound(TokenStore::class)) {
                throw MissingTokenStoreException::notBound();
            }

            return new Microsoft(
                resolver: $app->make(MicrosoftCredentialResolver::class),
                tokenStore: $app->make(TokenStore::class),
                authenticatorFactory: $app->make('microsoft.authenticator-factory'),
                connectorFactory: $app->make('microsoft.connector-factory'),
                authorizeUrlBuilder: $app->make(AuthorizeUrlBuilder::class),
                authConnector: $app->make(AuthConnector::class),
            );
        });
    }
}
