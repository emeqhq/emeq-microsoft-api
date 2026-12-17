<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Http;

use Emeq\MicrosoftApi\Auth\OAuthAuthenticator;
use Emeq\MicrosoftApi\Exceptions\GraphException;
use Saloon\Contracts\Authenticator;
use Saloon\Enums\Method;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Throwable;

/**
 * Saloon-connector tegen Microsoft Graph v1.0 met de per-connection
 * OAuthAuthenticator. Retryt 429 en transient 5xx, behalve op POST: sendMail
 * opnieuw sturen verstuurt de mail dubbel. Elke fout bubbelt als GraphException.
 */
class GraphConnector extends Connector
{
    private readonly OAuthAuthenticator $oauthAuthenticator;

    /**
     * @param  list<int>  $retryOnStatuses
     */
    public function __construct(
        private readonly string $graphBaseUrl,
        OAuthAuthenticator $authenticator,
        private readonly int $timeoutSeconds = 30,
        public ?int $tries = 3,
        public ?int $retryInterval = 1000,
        private readonly array $retryOnStatuses = [429, 500, 502, 503, 504],
    ) {
        // Saloon\Http\Connector declareert al een niet-readonly $authenticator.
        $this->oauthAuthenticator = $authenticator;
    }

    public function resolveBaseUrl(): string
    {
        return mb_rtrim($this->graphBaseUrl, '/');
    }

    public function handleRetry(FatalRequestException|RequestException $exception, Request $request): bool
    {
        if (Method::POST === $request->getMethod()) {
            return false;
        }

        if ($exception instanceof FatalRequestException) {
            return true;
        }

        return in_array($exception->getResponse()->status(), $this->retryOnStatuses, true);
    }

    public function getRequestException(Response $response, ?Throwable $senderException): ?Throwable
    {
        $retryAfter = $response->header('Retry-After');

        return GraphException::fromResponse(
            $response->status(),
            $response->body(),
            is_numeric($retryAfter) ? (int) $retryAfter : null,
        );
    }

    protected function defaultAuth(): ?Authenticator
    {
        return $this->oauthAuthenticator;
    }

    protected function defaultHeaders(): array
    {
        return [
            'Accept' => 'application/json',
        ];
    }

    protected function defaultConfig(): array
    {
        return [
            'timeout' => $this->timeoutSeconds,
        ];
    }
}
