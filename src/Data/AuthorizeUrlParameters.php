<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Data;

use Emeq\MicrosoftApi\Enums\Prompt;

/**
 * Query-parameters voor `/authorize` (authorization code flow, v2).
 */
final readonly class AuthorizeUrlParameters
{
    public function __construct(
        public string $clientId,
        public string $redirectUri,
        public string $scope,
        public string $state,
        public ?Prompt $prompt = null,
    ) {
    }

    /**
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        return array_filter([
            'client_id'     => $this->clientId,
            'response_type' => 'code',
            'redirect_uri'  => $this->redirectUri,
            'response_mode' => 'query',
            'scope'         => $this->scope,
            'state'         => $this->state,
            'prompt'        => $this->prompt?->value,
        ], static fn (?string $value): bool => null !== $value);
    }
}
