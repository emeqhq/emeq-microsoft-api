<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Tests\Support;

use Emeq\MicrosoftApi\Contracts\TokenStore;
use Emeq\MicrosoftApi\Data\AccessToken;
use Emeq\MicrosoftApi\Data\MicrosoftCredentials;

/**
 * In-memory TokenStore die elke put() bewaart — voor rotatie-asserts.
 */
final class RecordingTokenStore implements TokenStore
{
    /** @var list<AccessToken> */
    public array $puts = [];

    private ?AccessToken $current;

    public function __construct(?AccessToken $initial = null)
    {
        $this->current = $initial;
    }

    public function get(MicrosoftCredentials $credentials): ?AccessToken
    {
        return $this->current;
    }

    public function put(MicrosoftCredentials $credentials, AccessToken $token): void
    {
        $this->puts[]  = $token;
        $this->current = $token;
    }
}
