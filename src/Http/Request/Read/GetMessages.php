<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi\Http\Request\Read;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Emeq\MicrosoftApi\Http\Request\BaseRequest;
use Saloon\Enums\Method;

/**
 * Berichten — `GET /me/messages` of `GET /users/{mailbox}/messages`.
 *
 * Bouwt `$filter` uit afzenders (OR over `from/emailAddress/address eq '…'`) en
 * een ondergrens op `receivedDateTime` (UTC). Geen `$orderby`: combineren met
 * `$filter` geeft `InefficientFilter` tenzij dezelfde properties in dezelfde
 * volgorde in beide staan. Volgende pagina's via GetNextPage.
 */
final class GetMessages extends BaseRequest
{
    protected Method $method = Method::GET;

    /**
     * @param  list<string>  $senders
     * @param  list<string>  $select
     */
    public function __construct(
        private readonly ?string $mailbox = null,
        private readonly array $senders = [],
        private readonly ?DateTimeInterface $receivedSince = null,
        private readonly ?int $top = null,
        private readonly array $select = [],
    ) {
    }

    public function resolveEndpoint(): string
    {
        return self::mailboxRoot($this->mailbox) . '/messages';
    }

    /**
     * @return array<string, int|string>
     */
    protected function defaultQuery(): array
    {
        return array_filter([
            '$filter' => $this->filter(),
            '$top'    => $this->top,
            '$select' => implode(',', $this->select),
        ], static fn (int|string|null $value): bool => null !== $value && '' !== $value);
    }

    private function filter(): string
    {
        $clauses = [];

        if ([] !== $this->senders) {
            $clauses[] = '(' . implode(' or ', array_map(
                static fn (string $address): string => "from/emailAddress/address eq '" . str_replace("'", "''", $address) . "'",
                $this->senders,
            )) . ')';
        }

        if (null !== $this->receivedSince) {
            $utc       = DateTimeImmutable::createFromInterface($this->receivedSince)->setTimezone(new DateTimeZone('UTC'));
            $clauses[] = 'receivedDateTime ge ' . $utc->format('Y-m-d\TH:i:s\Z');
        }

        return implode(' and ', $clauses);
    }
}
