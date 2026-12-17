<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Exceptions;

/**
 * Foutrespons van Microsoft Graph: `{ "error": { "code", "message", "innerError" } }`.
 *
 * `graphCode` is de top-level `error.code` (bv. `MailboxNotEnabledForRESTAPI`,
 * `ErrorAccessDenied`); de host mapt daarop. Null als de body geen Graph-fout is.
 */
final class GraphException extends MicrosoftException
{
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly ?string $graphCode = null,
        public readonly ?string $graphMessage = null,
        public readonly ?int $retryAfterSeconds = null,
    ) {
        parent::__construct($message);
    }

    public static function fromResponse(int $status, string $body, ?int $retryAfterSeconds = null): self
    {
        $decoded = json_decode($body, true);
        $error   = is_array($decoded) && is_array($decoded['error'] ?? null) ? $decoded['error'] : [];
        $code    = is_string($error['code'] ?? null) ? $error['code'] : null;
        $message = is_string($error['message'] ?? null) ? $error['message'] : null;

        return new self(
            sprintf('Microsoft Graph gaf HTTP %d: %s%s', $status, $code ?? 'onbekende fout', null !== $message ? ' — ' . self::truncate($message) : ''),
            $status,
            $code,
            $message,
            $retryAfterSeconds,
        );
    }

    private static function truncate(string $value, int $max = 300): string
    {
        return mb_strlen($value) > $max ? mb_substr($value, 0, $max) . '…' : $value;
    }
}
