<?php

declare(strict_types=1);

use Emeq\MicrosoftApi\Auth\AuthorizeUrlBuilder;
use Emeq\MicrosoftApi\Contracts\MicrosoftCredentialResolver;
use Emeq\MicrosoftApi\Contracts\TokenStore;
use Emeq\MicrosoftApi\Data\AuthorizeUrlParameters;
use Emeq\MicrosoftApi\Enums\Prompt;
use Emeq\MicrosoftApi\Microsoft;
use Emeq\MicrosoftApi\Tests\Support\FakeCredentialResolver;
use Emeq\MicrosoftApi\Tests\Support\RecordingTokenStore;

function authorizeQuery(string $url): array
{
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    return $query;
}

it('builds the authorize URL on the organizations authority', function (): void {
    $url = (new AuthorizeUrlBuilder(MS_AUTH_BASE))->build(new AuthorizeUrlParameters(
        clientId: 'cid',
        redirectUri: 'https://cb',
        scope: 'offline_access Mail.Read',
        state: 'xyz',
    ));

    expect($url)->toStartWith('https://login.microsoftonline.com/organizations/oauth2/v2.0/authorize?')
        ->and(authorizeQuery($url))->toBe([
            'client_id'     => 'cid',
            'response_type' => 'code',
            'redirect_uri'  => 'https://cb',
            'response_mode' => 'query',
            'scope'         => 'offline_access Mail.Read',
            'state'         => 'xyz',
        ]);
});

it('encodes the space-separated scope as %20, not +', function (): void {
    $url = (new AuthorizeUrlBuilder(MS_AUTH_BASE))->build(new AuthorizeUrlParameters('cid', 'https://cb', 'a b', 's'));

    expect($url)->toContain('scope=a%20b');
});

it('adds prompt only when given', function (Prompt $prompt, string $wire): void {
    $url = (new AuthorizeUrlBuilder(MS_AUTH_BASE))->build(new AuthorizeUrlParameters('cid', 'https://cb', 'a', 's', $prompt));

    expect(authorizeQuery($url)['prompt'])->toBe($wire);
})->with([
    [Prompt::SelectAccount, 'select_account'],
    [Prompt::Consent, 'consent'],
    [Prompt::Login, 'login'],
]);

it('builds the authorize URL from the resolved credentials', function (): void {
    app()->bind(MicrosoftCredentialResolver::class, fn () => FakeCredentialResolver::with());
    app()->bind(TokenStore::class, fn () => new RecordingTokenStore());

    $query = authorizeQuery(app(Microsoft::class)->authorizeUrl('state-123', Prompt::SelectAccount));

    expect($query['client_id'])->toBe('test-client-id')
        ->and($query['scope'])->toBe('openid profile email offline_access User.Read Mail.Read')
        ->and($query['state'])->toBe('state-123')
        ->and($query['prompt'])->toBe('select_account')
        ->and($query['redirect_uri'])->toBe('https://hub.emeq.test/v1/oauth/microsoft/callback');
});
