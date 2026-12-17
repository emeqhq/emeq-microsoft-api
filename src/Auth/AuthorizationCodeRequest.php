<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Auth;

use Emeq\MicrosoftApi\Data\MicrosoftCredentials;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasFormBody;

/**
 * POST {authority}/token — code-exchange (grant_type=authorization_code).
 */
final class AuthorizationCodeRequest extends Request implements HasBody
{
    use HasFormBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly MicrosoftCredentials $credentials,
        private readonly string $code,
    ) {
    }

    public function resolveEndpoint(): string
    {
        return '/token';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultBody(): array
    {
        return [
            'grant_type'    => 'authorization_code',
            'client_id'     => $this->credentials->clientId,
            'client_secret' => $this->credentials->clientSecret,
            'redirect_uri'  => $this->credentials->redirectUri,
            'scope'         => $this->credentials->scope,
            'code'          => $this->code,
        ];
    }
}
