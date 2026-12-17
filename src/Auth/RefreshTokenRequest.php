<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Auth;

use Emeq\MicrosoftApi\Data\MicrosoftCredentials;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasFormBody;

/**
 * POST {authority}/token — refresh (grant_type=refresh_token). De respons draagt
 * een nieuw refresh-token dat het oude vervangt.
 */
final class RefreshTokenRequest extends Request implements HasBody
{
    use HasFormBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly MicrosoftCredentials $credentials,
        private readonly string $refreshToken,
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
            'grant_type'    => 'refresh_token',
            'client_id'     => $this->credentials->clientId,
            'client_secret' => $this->credentials->clientSecret,
            'scope'         => $this->credentials->scope,
            'refresh_token' => $this->refreshToken,
        ];
    }
}
