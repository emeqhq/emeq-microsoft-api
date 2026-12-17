<?php

declare(strict_types=1);

use Emeq\MicrosoftApi\Data\AccessToken;
use Emeq\MicrosoftApi\Enums\BodyType;
use Emeq\MicrosoftApi\Exceptions\GraphException;
use Emeq\MicrosoftApi\Http\GraphConnector;
use Emeq\MicrosoftApi\Http\Request\Read\GetMessages;
use Emeq\MicrosoftApi\Http\Request\Write\SendMail;
use Emeq\MicrosoftApi\Tests\Support\RecordingTokenStore;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;

function graphWith(MockClient $mock, int $tries = 1): GraphConnector
{
    [$authenticator] = buildMicrosoftAuthenticator(store: new RecordingTokenStore(new AccessToken('secret-access-token', 'ref', new DateTimeImmutable('+1 hour'))));

    $connector = new GraphConnector(
        graphBaseUrl: 'https://graph.microsoft.com/v1.0',
        authenticator: $authenticator,
        tries: $tries,
        retryInterval: 0,
    );

    return $connector->withMockClient($mock);
}

function graphError(Request $request, MockResponse $response): GraphException
{
    try {
        graphWith(new MockClient([$response]))->send($request)->throw();
    } catch (GraphException $e) {
        return $e;
    }

    throw new RuntimeException('expected GraphException');
}

it('decodes a Graph error into status, code and message', function (int $status, string $code): void {
    $e = graphError(new GetMessages(), MockResponse::make(['error' => ['code' => $code, 'message' => 'Graph says no.', 'innerError' => ['request-id' => 'r']]], $status));

    expect($e->status)->toBe($status)
        ->and($e->graphCode)->toBe($code)
        ->and($e->graphMessage)->toBe('Graph says no.')
        ->and($e->getMessage())->toContain((string) $status)
        ->and($e->getMessage())->toContain($code)
        ->and($e->getMessage())->not->toContain('secret-access-token');
})->with([
    'no mailbox'    => [404, 'MailboxNotEnabledForRESTAPI'],
    'access denied' => [403, 'ErrorAccessDenied'],
    'token expired' => [401, 'InvalidAuthenticationToken'],
]);

it('keeps a non-JSON error body as status with a null code', function (): void {
    $e = graphError(new GetMessages(), MockResponse::make('<html>bad gateway</html>', 502));

    expect($e->status)->toBe(502)
        ->and($e->graphCode)->toBeNull();
});

it('passes Retry-After on a throttled response', function (): void {
    $e = graphError(new GetMessages(), MockResponse::make(['error' => ['code' => 'TooManyRequests', 'message' => 'slow down']], 429, ['Retry-After' => '7']));

    expect($e->retryAfterSeconds)->toBe(7);
});

it('retries a GET on a transient 503', function (): void {
    $mock = new MockClient([
        MockResponse::make(['error' => ['code' => 'ServiceNotAvailable', 'message' => 'x']], 503),
        MockResponse::make(['value' => []]),
    ]);

    expect(graphWith($mock, tries: 2)->send(new GetMessages())->status())->toBe(200);
    $mock->assertSentCount(2);
});

it('never retries sendMail, so a mail is not sent twice', function (): void {
    $mock = new MockClient([
        MockResponse::make(['error' => ['code' => 'ServiceNotAvailable', 'message' => 'x']], 503),
        MockResponse::make('', 202),
    ]);

    expect(fn () => graphWith($mock, tries: 3)->send(new SendMail(subject: 's', content: 'b', bodyType: BodyType::Text, to: ['a@x.nl'])))
        ->toThrow(GraphException::class);
    $mock->assertSentCount(1);
});
