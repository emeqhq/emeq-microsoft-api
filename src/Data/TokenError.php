<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Data;

/**
 * Foutrespons van het token-endpoint: `{ error, error_description, error_codes, … }`.
 *
 * `error_codes` zijn de AADSTS-nummers; de host leest er bv. 50173 (grant
 * ingetrokken) of 65001 (geen consent) uit naast `error=invalid_grant`.
 */
final readonly class TokenError
{
    /**
     * @param  list<int>  $errorCodes
     */
    public function __construct(
        public string $error,
        public array $errorCodes = [],
        public ?string $errorDescription = null,
    ) {
    }

    public static function fromBody(string $body): ?self
    {
        $decoded = json_decode($body, true);

        if ( ! is_array($decoded) || ! is_string($decoded['error'] ?? null)) {
            return null;
        }

        $codes = is_array($decoded['error_codes'] ?? null) ? $decoded['error_codes'] : [];

        return new self(
            error: $decoded['error'],
            errorCodes: array_values(array_map('intval', array_filter($codes, 'is_numeric'))),
            errorDescription: is_string($decoded['error_description'] ?? null) ? $decoded['error_description'] : null,
        );
    }

    public function hasErrorCode(int $code): bool
    {
        return in_array($code, $this->errorCodes, true);
    }
}
