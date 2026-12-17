<?php

declare(strict_types=1);

use Emeq\MicrosoftApi\Data\AccessToken;
use Emeq\MicrosoftApi\Http\Request\Read\GetAttachmentContent;
use Emeq\MicrosoftApi\Http\Request\Read\GetMessageAttachments;
use Emeq\MicrosoftApi\Http\Request\Read\GetMessages;
use Emeq\MicrosoftApi\Http\Request\Read\GetNextPage;
use Emeq\MicrosoftApi\Tests\Support\RecordingTokenStore;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

function sendToGraph(Request $request, ?MockResponse $mockResponse = null): Response
{
    $connector = makeGraphConnector(new RecordingTokenStore(new AccessToken('acc', 'ref', new DateTimeImmutable('+1 hour'))));
    $connector->withMockClient(new MockClient([$mockResponse ?? MockResponse::make(['value' => []])]));

    return $connector->send($request);
}

function sentUri(Response $response): string
{
    return urldecode((string) $response->getPendingRequest()->getUri());
}

it('GetMessages lists /me/messages with a multi-sender filter, since-date, top and select', function (): void {
    $request = new GetMessages(
        senders: ['facturen@leverancier.nl', "o'brien@x.nl"],
        receivedSince: new DateTimeImmutable('2026-12-01 01:30:00', new DateTimeZone('Europe/Amsterdam')),
        top: 50,
        select: ['id', 'receivedDateTime', 'from', 'subject', 'hasAttachments'],
    );

    expect($request->getMethod())->toBe(Method::GET)
        ->and($request->resolveEndpoint())->toBe('/me/messages')
        ->and($request->query()->all())->toBe([
            '$filter' => "(from/emailAddress/address eq 'facturen@leverancier.nl' or from/emailAddress/address eq 'o''brien@x.nl') and receivedDateTime ge 2026-12-01T00:30:00Z",
            '$top'    => 50,
            '$select' => 'id,receivedDateTime,from,subject,hasAttachments',
        ]);
});

it('GetMessages sends the bearer token to the Graph v1.0 host', function (): void {
    $response = sendToGraph(new GetMessages(senders: ['a@x.nl']));

    expect(sentUri($response))->toBe("https://graph.microsoft.com/v1.0/me/messages?\$filter=(from/emailAddress/address eq 'a@x.nl')")
        ->and($response->getPendingRequest()->headers()->get('Authorization'))->toBe('Bearer acc');
});

it('GetMessages omits empty query parameters', function (): void {
    expect((new GetMessages())->query()->all())->toBe([]);
});

it('GetMessages reads a shared mailbox via /users/{mailbox}', function (): void {
    $request = new GetMessages(mailbox: 'administratie@klant.nl');

    expect($request->resolveEndpoint())->toBe('/users/administratie%40klant.nl/messages')
        ->and(sentUri(sendToGraph($request)))->toBe('https://graph.microsoft.com/v1.0/users/administratie@klant.nl/messages');
});

it('GetNextPage follows an @odata.nextLink on the Graph v1.0 host', function (): void {
    $nextLink = 'https://graph.microsoft.com/v1.0/me/messages?%24filter=receivedDateTime+ge+2026-12-01T00%3A00%3A00Z&%24top=10&%24skip=10';

    $response = sendToGraph(new GetNextPage($nextLink));

    expect($response->getPendingRequest()->getMethod())->toBe(Method::GET)
        ->and((string) $response->getPendingRequest()->getUri())->toBe($nextLink);
});

it('GetNextPage rejects a link outside the Graph v1.0 host', function (string $link): void {
    expect(fn () => new GetNextPage($link))->toThrow(InvalidArgumentException::class);
})->with([
    'other host'        => 'https://evil.example/v1.0/me/messages',
    'host prefix trick' => 'https://graph.microsoft.com.evil.example/v1.0/me/messages',
    'beta'              => 'https://graph.microsoft.com/beta/me/messages',
    'http'              => 'http://graph.microsoft.com/v1.0/me/messages',
    'userinfo trick'    => 'https://graph.microsoft.com/v1.0@evil.example/me',
    'bare base'         => 'https://graph.microsoft.com/v1.0',
]);

it('GetMessageAttachments lists the attachments of a message', function (): void {
    $request = new GetMessageAttachments('AAMk=/x', select: ['id', 'name', 'contentType', 'size']);

    expect($request->getMethod())->toBe(Method::GET)
        ->and($request->resolveEndpoint())->toBe('/me/messages/AAMk%3D%2Fx/attachments')
        ->and($request->query()->all())->toBe(['$select' => 'id,name,contentType,size'])
        ->and((new GetMessageAttachments('m1', mailbox: 'gedeeld@klant.nl'))->resolveEndpoint())->toBe('/users/gedeeld%40klant.nl/messages/m1/attachments');
});

it('GetAttachmentContent downloads the raw bytes via /$value', function (): void {
    $pdf      = "%PDF-1.7\n\x00\xFFbinary";
    $request  = new GetAttachmentContent('m1', 'att=1');
    $response = sendToGraph($request, MockResponse::make($pdf, 200, ['Content-Type' => 'application/pdf']));

    expect($request->resolveEndpoint())->toBe('/me/messages/m1/attachments/att%3D1/$value')
        ->and((new GetAttachmentContent('m1', 'a1', mailbox: 'gedeeld@klant.nl'))->resolveEndpoint())->toBe('/users/gedeeld%40klant.nl/messages/m1/attachments/a1/$value')
        ->and($response->body())->toBe($pdf);
});
