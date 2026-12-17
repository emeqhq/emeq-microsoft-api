<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Auth;

use Emeq\MicrosoftApi\Contracts\TokenStore;
use Emeq\MicrosoftApi\Data\AccessToken;
use Emeq\MicrosoftApi\Data\MicrosoftCredentials;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * Default TokenStore voor standalone/tests — Laravel-cache, gesleuteld op
 * `$credentials->fingerprint()`. NIET auto-gebonden: de host moet 'm bewust
 * binden (zie MissingTokenStoreException). De Hub bindt z'n eigen
 * Connection-backed implementatie.
 *
 * TTL = `microsoft.token.store_ttl` (lang — de bundle bevat het langlevende
 * refresh-token), niet de access-TTL van ~1 uur.
 */
final class CacheTokenStore implements TokenStore
{
    public function __construct(
        private readonly CacheFactory $cacheFactory,
        private readonly Config $config,
    ) {
    }

    public function get(MicrosoftCredentials $credentials): ?AccessToken
    {
        $payload = $this->store()->get($this->key($credentials));

        if ( ! is_array($payload)) {
            return null;
        }

        /** @var array{accessToken: string, refreshToken: string, expiresAt: string, scope?: ?string} $payload */
        return AccessToken::fromArray($payload);
    }

    public function put(MicrosoftCredentials $credentials, AccessToken $token): void
    {
        $ttl = (int) $this->config->get('microsoft.token.store_ttl', 7776000);

        $this->store()->put($this->key($credentials), $token->toArray(), $ttl);
    }

    private function store(): Repository
    {
        /** @var string|null $storeName */
        $storeName = $this->config->get('microsoft.cache.lock_store');

        return $this->cacheFactory->store($storeName);
    }

    private function key(MicrosoftCredentials $credentials): string
    {
        /** @var string $prefix */
        $prefix = $this->config->get('microsoft.token.store_prefix', 'microsoft_token_');

        return $prefix . $credentials->fingerprint();
    }
}
