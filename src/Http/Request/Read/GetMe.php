<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Http\Request\Read;

use Emeq\MicrosoftApi\Data\MailboxIdentity;
use Emeq\MicrosoftApi\Http\Request\BaseRequest;
use Saloon\Enums\Method;
use Saloon\Http\Response;

/**
 * De ingelogde gebruiker — `GET /me`, alleen de identiteitsvelden.
 */
final class GetMe extends BaseRequest
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/me';
    }

    public function createDtoFromResponse(Response $response): MailboxIdentity
    {
        return MailboxIdentity::fromArray((array) $response->json());
    }

    /**
     * @return array<string, string>
     */
    protected function defaultQuery(): array
    {
        return ['$select' => 'id,userPrincipalName,mail,displayName'];
    }
}
