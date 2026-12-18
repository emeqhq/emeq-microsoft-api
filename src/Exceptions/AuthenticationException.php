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
        public readonly ?string $connectionRef = null,
        public readonly bool $requiresReconsent = false,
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

        return new self(self::tokenRequestMessage($grant, $status, $tokenError, $credentialFingerprint), $status, $tokenError);
    }

    /**
     * Alleen `invalid_grant` op de refresh-grant betekent dat de gebruiker opnieuw
     * consent moet geven; 5xx en netwerkfouten zijn tijdelijk.
     */
    public static function refreshFailed(int $status, string $body, string $credentialFingerprint, ?string $connectionRef = null): self
    {
        $tokenError = TokenError::fromBody($body);

        return new self(
            self::tokenRequestMessage('refresh', $status, $tokenError, $credentialFingerprint),
            $status,
            $tokenError,
            $connectionRef,
            'invalid_grant' === $tokenError?->error,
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

    private static function tokenRequestMessage(string $grant, int $status, ?TokenError $tokenError, string $credentialFingerprint): string
    {
        return sprintf(
            'Microsoft %s gaf HTTP %d voor connection (fp:%s): %s [%s]',
            $grant,
            $status,
            mb_substr($credentialFingerprint, 0, 12),
            $tokenError->error ?? 'onbekende fout',
            implode(',', $tokenError->errorCodes ?? []),
        );
    }
}
