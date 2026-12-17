<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Exceptions;

use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Response;

/**
 * Foutrespons van Microsoft Graph: `{ "error": { "code", "message", "innerError" } }`.
 *
 * `graphCode` is de top-level `error.code` (bv. `MailboxNotEnabledForRESTAPI`,
 * `ErrorAccessDenied`); de host mapt daarop. Null als de body geen Graph-fout is.
 * Erft van Saloon's RequestException: alleen die vangt Saloon's retry-loop, dus
 * een eigen RuntimeException zou 429/5xx nooit laten retryen.
 */
final class GraphException extends RequestException
{
    public readonly int $status;

    public readonly ?string $graphCode;

    public readonly ?string $graphMessage;

    public readonly ?int $retryAfterSeconds;

    public function __construct(Response $response)
    {
        $decoded = json_decode($response->body(), true);
        $error   = is_array($decoded) && is_array($decoded['error'] ?? null) ? $decoded['error'] : [];
        $retry   = $response->header('Retry-After');

        $this->status            = $response->status();
        $this->graphCode         = is_string($error['code'] ?? null) ? $error['code'] : null;
        $this->graphMessage      = is_string($error['message'] ?? null) ? $error['message'] : null;
        $this->retryAfterSeconds = is_numeric($retry) ? (int) $retry : null;

        parent::__construct($response, sprintf(
            'Microsoft Graph gaf HTTP %d: %s%s',
            $this->status,
            $this->graphCode ?? 'onbekende fout',
            null !== $this->graphMessage ? ' — ' . self::truncate($this->graphMessage) : '',
        ));
    }

    private static function truncate(string $value, int $max = 300): string
    {
        return mb_strlen($value) > $max ? mb_substr($value, 0, $max) . '…' : $value;
    }
}
