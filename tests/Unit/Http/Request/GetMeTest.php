<?php

declare(strict_types=1);

use Emeq\MicrosoftApi\Contracts\MicrosoftCredentialResolver;
use Emeq\MicrosoftApi\Contracts\TokenStore;
use Emeq\MicrosoftApi\Data\AccessToken;
use Emeq\MicrosoftApi\Data\MailboxIdentity;
use Emeq\MicrosoftApi\Exceptions\GraphException;
use Emeq\MicrosoftApi\Http\Request\Read\GetMe;
use Emeq\MicrosoftApi\Microsoft;
use Emeq\MicrosoftApi\Tests\Support\FakeCredentialResolver;
use Emeq\MicrosoftApi\Tests\Support\RecordingTokenStore;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

afterEach(function (): void {
    MockClient::destroyGlobal();
});

function bindMicrosoftWithValidToken(): Microsoft
{
    app()->bind(MicrosoftCredentialResolver::class, fn () => FakeCredentialResolver::with());
    app()->bind(TokenStore::class, fn () => new RecordingTokenStore(new AccessToken('acc', 'ref', new DateTimeImmutable('+1 hour'))));
    config()->set('microsoft.http.retry.times', 1);

    return app(Microsoft::class);
}

it('GetMe reads /me with only the identity fields', function (): void {
    $request = new GetMe();

    expect($request->getMethod())->toBe(Method::GET)
        ->and($request->resolveEndpoint())->toBe('/me')
        ->and($request->query()->all())->toBe(['$select' => 'id,userPrincipalName,mail,displayName']);
});

it('GetMe maps the response to a MailboxIdentity', function (): void {
    $response = sendToGraph(new GetMe(), MockResponse::make([
        '@odata.context'    => 'https://graph.microsoft.com/v1.0/$metadata#users/$entity',
        'id'                => '87d349ed-44d7-43e1-9a83-5f2406dee5bd',
        'userPrincipalName' => 'administratie@klant.nl',
        'mail'              => 'Administratie@Klant.nl',
        'displayName'       => 'Administratie',
    ]));

    expect(sentUri($response))->toBe('https://graph.microsoft.com/v1.0/me?$select=id,userPrincipalName,mail,displayName')
        ->and($response->dto())->toEqual(new MailboxIdentity(
            id: '87d349ed-44d7-43e1-9a83-5f2406dee5bd',
            userPrincipalName: 'administratie@klant.nl',
            mail: 'Administratie@Klant.nl',
            displayName: 'Administratie',
        ));
});

it('MailboxIdentity keeps a missing mail and displayName as null', function (): void {
    $identity = MailboxIdentity::fromArray(['id' => 'u1', 'userPrincipalName' => 'zonder@klant.nl', 'mail' => null]);

    expect($identity->mail)->toBeNull()
        ->and($identity->displayName)->toBeNull();
});

it('Microsoft::me returns the signed-in mailbox', function (): void {
    MockClient::global([GetMe::class => MockResponse::make(['id' => 'u1', 'userPrincipalName' => 'a@klant.nl', 'mail' => 'a@klant.nl', 'displayName' => 'A'])]);

    expect(bindMicrosoftWithValidToken()->me())->toEqual(new MailboxIdentity('u1', 'a@klant.nl', 'a@klant.nl', 'A'));
});

it('Microsoft::me throws a GraphException when Graph refuses', function (): void {
    MockClient::global([GetMe::class => MockResponse::make(['error' => ['code' => 'InvalidAuthenticationToken', 'message' => 'no']], 401)]);

    expect(fn () => bindMicrosoftWithValidToken()->me())->toThrow(GraphException::class);
});
