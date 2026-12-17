<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Http\Request\Read;

use Emeq\MicrosoftApi\Http\Request\BaseRequest;
use InvalidArgumentException;
use Saloon\Enums\Method;

/**
 * Volgende pagina — `GET` op de volledige `@odata.nextLink`.
 *
 * Microsoft schrijft voor de hele URL ongewijzigd te gebruiken. Alleen links op
 * Graph v1.0 worden geaccepteerd: de Bearer-token gaat mee, dus een link naar een
 * andere host zou het token lekken.
 */
final class GetNextPage extends BaseRequest
{
    public const ALLOWED_PREFIX = 'https://graph.microsoft.com/v1.0/';

    protected Method $method = Method::GET;

    private readonly string $endpoint;

    public function __construct(string $nextLink)
    {
        if ( ! str_starts_with($nextLink, self::ALLOWED_PREFIX)) {
            throw new InvalidArgumentException('nextLink moet beginnen met ' . self::ALLOWED_PREFIX);
        }

        $this->endpoint = mb_substr($nextLink, mb_strlen(self::ALLOWED_PREFIX) - 1);
    }

    public function resolveEndpoint(): string
    {
        return $this->endpoint;
    }
}
