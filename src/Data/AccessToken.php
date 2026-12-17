<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Data;

use DateTimeImmutable;
use Emeq\MicrosoftApi\Exceptions\AuthenticationException;
use InvalidArgumentException;

/**
 * Tokenbundle van de Microsoft identity platform v2.
 *
 * Token-respons: `{ token_type, scope, expires_in, access_token, refresh_token, id_token }`.
 * `scope` is wat Microsoft teruggeeft; `offline_access` staat er niet in, ook als
 * die gevraagd is. Het refresh-token roteert: elke refresh geeft een nieuw token.
 */
final readonly class AccessToken
{
    public function __construct(
        public string $accessToken,
        public string $refreshToken,
        public DateTimeImmutable $expiresAt,
        public ?string $scope = null,
    ) {
        if ('' === mb_trim($this->accessToken)) {
            throw new InvalidArgumentException('AccessToken: accessToken may not be empty.');
        }

        if ('' === mb_trim($this->refreshToken)) {
            throw new InvalidArgumentException('AccessToken: refreshToken may not be empty.');
        }
    }

    /**
     * @param  array<string, mixed>  $body
     *
     * @throws AuthenticationException  bij ontbrekende velden; de message noemt alleen de veldnamen
     */
    public static function fromTokenResponse(array $body, ?DateTimeImmutable $now = null): self
    {
        $missing = array_values(array_filter(
            ['access_token', 'refresh_token', 'expires_in'],
            static fn (string $key): bool => '' === (string) (is_scalar($body[$key] ?? null) ? $body[$key] : ''),
        ));

        if ([] !== $missing) {
            throw AuthenticationException::malformedTokenResponse($missing);
        }

        $now ??= new DateTimeImmutable();

        return new self(
            accessToken: (string) $body['access_token'],
            refreshToken: (string) $body['refresh_token'],
            expiresAt: $now->modify('+' . (int) $body['expires_in'] . ' seconds'),
            scope: is_string($body['scope'] ?? null) ? $body['scope'] : null,
        );
    }

    /**
     * @param  array{accessToken: string, refreshToken: string, expiresAt: string, scope?: ?string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            accessToken: $data['accessToken'],
            refreshToken: $data['refreshToken'],
            expiresAt: new DateTimeImmutable($data['expiresAt']),
            scope: $data['scope'] ?? null,
        );
    }

    public function isExpired(int $safetyMarginSeconds = 0, ?DateTimeImmutable $now = null): bool
    {
        $now ??= new DateTimeImmutable();

        return $now >= $this->expiresAt->modify('-' . $safetyMarginSeconds . ' seconds');
    }

    /**
     * @return array{accessToken: string, refreshToken: string, expiresAt: string, scope: ?string}
     */
    public function toArray(): array
    {
        return [
            'accessToken'  => $this->accessToken,
            'refreshToken' => $this->refreshToken,
            'expiresAt'    => $this->expiresAt->format(DATE_ATOM),
            'scope'        => $this->scope,
        ];
    }
}
