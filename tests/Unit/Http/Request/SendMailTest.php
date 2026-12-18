<?php

declare(strict_types=1);

use Emeq\MicrosoftApi\Data\AccessToken;
use Emeq\MicrosoftApi\Enums\BodyType;
use Emeq\MicrosoftApi\Http\Request\Write\SendMail;
use Emeq\MicrosoftApi\Tests\Support\RecordingTokenStore;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('maps neutral input onto the Graph sendMail body', function (): void {
    $request = new SendMail(
        subject: 'Factuur 2026-001',
        content: '<p>Zie bijlage</p>',
        bodyType: BodyType::Html,
        to: ['klant@x.nl'],
        cc: ['cc@x.nl'],
        bcc: ['bcc@x.nl'],
        from: 'administratie@klant.nl',
        attachments: [
            ['name' => 'factuur.pdf', 'contentType' => 'application/pdf', 'content' => "%PDF\x00\xFF"],
        ],
        saveToSentItems: false,
    );

    expect($request->getMethod())->toBe(Method::POST)
        ->and($request->resolveEndpoint())->toBe('/me/sendMail')
        ->and($request->body()->all())->toBe([
            'message' => [
                'subject'       => 'Factuur 2026-001',
                'body'          => ['contentType' => 'html', 'content' => '<p>Zie bijlage</p>'],
                'toRecipients'  => [['emailAddress' => ['address' => 'klant@x.nl']]],
                'ccRecipients'  => [['emailAddress' => ['address' => 'cc@x.nl']]],
                'bccRecipients' => [['emailAddress' => ['address' => 'bcc@x.nl']]],
                'from'          => ['emailAddress' => ['address' => 'administratie@klant.nl']],
                'attachments'   => [[
                    '@odata.type'  => '#microsoft.graph.fileAttachment',
                    'name'         => 'factuur.pdf',
                    'contentType'  => 'application/pdf',
                    'contentBytes' => base64_encode("%PDF\x00\xFF"),
                ]],
            ],
            'saveToSentItems' => false,
        ]);
});

it('leaves out empty recipients, attachments, from and the default saveToSentItems', function (): void {
    $request = new SendMail(subject: 'Hoi', content: 'tekst', bodyType: BodyType::Text, to: ['a@x.nl']);

    expect($request->body()->all())->toBe([
        'message' => [
            'subject'      => 'Hoi',
            'body'         => ['contentType' => 'text', 'content' => 'tekst'],
            'toRecipients' => [['emailAddress' => ['address' => 'a@x.nl']]],
        ],
    ]);
});

it('sends from a shared mailbox via /users/{mailbox}/sendMail', function (): void {
    $request = new SendMail(subject: 's', content: 'b', bodyType: BodyType::Text, to: ['a@x.nl'], mailbox: 'gedeeld@klant.nl');

    expect($request->resolveEndpoint())->toBe('/users/gedeeld%40klant.nl/sendMail');
});

it('posts JSON and accepts the empty 202', function (): void {
    $connector = makeGraphConnector(new RecordingTokenStore(new AccessToken('acc', 'ref', new DateTimeImmutable('+1 hour'))));
    $connector->withMockClient(new MockClient([MockResponse::make('', 202)]));

    $response = $connector->send(new SendMail(subject: 's', content: 'b', bodyType: BodyType::Text, to: ['a@x.nl']));

    expect($response->status())->toBe(202)
        ->and((string) $response->getPendingRequest()->getUri())->toBe('https://graph.microsoft.com/v1.0/me/sendMail')
        ->and($response->getPendingRequest()->headers()->get('Content-Type'))->toBe('application/json');
});

it('maps replyTo with a name onto the Graph recipient shape', function (): void {
    $request = new SendMail(subject: 'Hoi', content: 'tekst', bodyType: BodyType::Text, to: ['a@x.nl'], replyTo: [
        ['address' => 'planning@rijschool.nl', 'name' => 'Planning'],
    ]);

    expect($request->body()->all()['message']['replyTo'])->toBe([
        ['emailAddress' => ['address' => 'planning@rijschool.nl', 'name' => 'Planning']],
    ]);
});

it('leaves the name out of replyTo when it is missing or empty', function (): void {
    $request = new SendMail(subject: 'Hoi', content: 'tekst', bodyType: BodyType::Text, to: ['a@x.nl'], replyTo: [
        ['address' => 'planning@rijschool.nl'],
        ['address' => 'info@rijschool.nl', 'name' => ''],
    ]);

    expect($request->body()->all()['message']['replyTo'])->toBe([
        ['emailAddress' => ['address' => 'planning@rijschool.nl']],
        ['emailAddress' => ['address' => 'info@rijschool.nl']],
    ]);
});

it('leaves replyTo out of the body when the list is empty', function (): void {
    $request = new SendMail(subject: 'Hoi', content: 'tekst', bodyType: BodyType::Text, to: ['a@x.nl'], replyTo: []);

    expect($request->body()->all()['message'])->not->toHaveKey('replyTo');
});
