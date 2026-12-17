<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Exceptions;

use Emeq\MicrosoftApi\Data\TokenError;

/**
 * OAuth2-fouten. Secrets en tokens komen nooit in de message: alleen een
 * fingerprint, de `error` en de AADSTS-codes.
 */
final class AuthenticationException extends MicrosoftException
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?TokenError $tokenError = null,
    ) {
        parent::__construct($message);
    }

    public static function notAuthenticated(string $credentialFingerprint): self
    {
        return new self(sprintf(
            'Geen opgeslagen Microsoft-token voor connection (fp:%s). De host moet eerst de consent-flow doorlopen.',
            mb_substr($credentialFingerprint, 0, 12),
        ));
    }

    public static function tokenRequestFailed(string $grant, int $status, string $body, string $credentialFingerprint): self
    {
        $tokenError = TokenError::fromBody($body);

        return new self(
            sprintf(
                'Microsoft %s gaf HTTP %d voor connection (fp:%s): %s [%s]',
                $grant,
                $status,
                mb_substr($credentialFingerprint, 0, 12),
                $tokenError->error ?? 'onbekende fout',
                implode(',', $tokenError->errorCodes ?? []),
            ),
            $status,
            $tokenError,
        );
    }

    public static function refreshLockTimeout(string $credentialFingerprint): self
    {
        return new self(sprintf(
            'Kon de refresh-lock niet verkrijgen voor connection (fp:%s) — een parallelle refresh duurt te lang.',
            mb_substr($credentialFingerprint, 0, 12),
        ));
    }

    /**
     * @param  list<string>  $missingKeys
     */
    public static function malformedTokenResponse(array $missingKeys): self
    {
        return new self('Microsoft token-endpoint gaf een respons zonder ' . implode(' / ', $missingKeys) . '.');
    }
}
