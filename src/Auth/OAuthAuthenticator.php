<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Auth;

use Emeq\MicrosoftApi\Contracts\TokenStore;
use Emeq\MicrosoftApi\Data\AccessToken;
use Emeq\MicrosoftApi\Data\MicrosoftCredentials;
use Emeq\MicrosoftApi\Exceptions\AuthenticationException;
use Emeq\MicrosoftApi\Exceptions\MicrosoftException;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Saloon\Contracts\Authenticator;
use Saloon\Http\PendingRequest;

/**
 * Saloon Authenticator voor de Microsoft identity platform v2 (authorization_code
 * + roterende refresh).
 *
 * Op elke uitgaande request haalt het de bundle via de TokenStore, refresht binnen
 * de safety-margin onder een per-connection lock en zet de Bearer-header. De
 * geroteerde bundle wordt opgeslagen vóór return, zodat de volgende refresh het
 * nieuwe refresh-token gebruikt. Lock + double-check: twee parallelle requests
 * refreshen niet allebei.
 */
final class OAuthAuthenticator implements Authenticator
{
    public function __construct(
        private readonly MicrosoftCredentials $credentials,
        private readonly TokenStore $tokenStore,
        private readonly AuthConnector $authConnector,
        private readonly CacheFactory $cacheFactory,
        private readonly ?string $lockStore = null,
        private readonly string $lockPrefix = 'microsoft_refresh_',
        private readonly int $safetyMarginSeconds = 300,
        private readonly int $lockWaitSeconds = 8,
        private readonly int $lockTtlSeconds = 10,
    ) {
    }

    public function set(PendingRequest $pendingRequest): void
    {
        $pendingRequest->headers()->add('Authorization', 'Bearer ' . $this->resolveToken()->accessToken);
    }

    /**
     * Forceer een refresh ongeacht de expiry — voor het 401-retry-pad.
     */
    public function forceRefresh(): AccessToken
    {
        return $this->refreshUnderLock($this->storedToken(), force: true);
    }

    private function resolveToken(): AccessToken
    {
        $current = $this->storedToken();

        if ( ! $current->isExpired($this->safetyMarginSeconds)) {
            return $current;
        }

        return $this->refreshUnderLock($current, force: false);
    }

    private function storedToken(): AccessToken
    {
        return $this->tokenStore->get($this->credentials)
            ?? throw AuthenticationException::notAuthenticated($this->credentials->fingerprint());
    }

    private function refreshUnderLock(AccessToken $stale, bool $force): AccessToken
    {
        $lock = $this->newLock();

        try {
            $lock->block($this->lockWaitSeconds);
        } catch (LockTimeoutException) {
            throw AuthenticationException::refreshLockTimeout($this->credentials->fingerprint());
        }

        try {
            // Een parallelle winnaar kan onder de lock al geroteerd hebben.
            $fresh = $this->tokenStore->get($this->credentials) ?? $stale;

            if ($fresh->refreshToken !== $stale->refreshToken || ( ! $force && ! $fresh->isExpired($this->safetyMarginSeconds))) {
                return $fresh;
            }

            return $this->performRefresh($fresh);
        } finally {
            $lock->release();
        }
    }

    private function performRefresh(AccessToken $stale): AccessToken
    {
        $response = $this->authConnector->send(new RefreshTokenRequest($this->credentials, $stale->refreshToken));

        if ($response->failed()) {
            throw AuthenticationException::refreshFailed($response->status(), $response->body(), $this->credentials->fingerprint(), $this->credentials->connectionRef);
        }

        /** @var array<string, mixed> $body */
        $body = (array) $response->json();
        $body['refresh_token'] ??= $stale->refreshToken;

        $rotated = AccessToken::fromTokenResponse($body);

        $this->tokenStore->put($this->credentials, $rotated);

        return $rotated;
    }

    /**
     * De Repository-contract exposed geen lock(); we narrowen naar de
     * LockProvider-store. Een store zonder atomic locks = config-fout.
     */
    private function newLock(): Lock
    {
        $repository = $this->cacheFactory->store($this->lockStore);
        $store      = $repository instanceof CacheRepository ? $repository->getStore() : null;

        if ( ! $store instanceof LockProvider) {
            throw new MicrosoftException(
                'Microsoft refresh-lock vereist een cache-store met atomic locks (redis/database/memcached/dynamodb/array). Configureer microsoft.cache.lock_store.',
            );
        }

        return $store->lock($this->lockPrefix . $this->credentials->fingerprint(), $this->lockTtlSeconds);
    }
}
