<?php

declare(strict_types=1);

use Emeq\MicrosoftApi\Data\AccessToken;
use Emeq\MicrosoftApi\Exceptions\AuthenticationException;
use Emeq\MicrosoftApi\Tests\Support\RecordingTokenStore;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;

function bearerOf(Emeq\MicrosoftApi\Auth\OAuthAuthenticator $authenticator): string
{
    $pending = test()->createStub(PendingRequest::class);
    $headers = new Saloon\Repositories\ArrayStore();
    $pending->method('headers')->willReturn($headers);

    $authenticator->set($pending);

    return (string) $headers->get('Authorization');
}

it('uses a valid stored token without refreshing', function (): void {
    $store           = new RecordingTokenStore(new AccessToken('acc-old', 'ref-old', new DateTimeImmutable('+1 hour')));
    [$authenticator] = buildMicrosoftAuthenticator(store: $store);

    expect(bearerOf($authenticator))->toBe('Bearer acc-old')
        ->and($store->puts)->toBe([]);
});

it('refreshes inside the safety margin and persists the rotated refresh token', function (): void {
    $store           = new RecordingTokenStore(new AccessToken('acc-old', 'ref-old', new DateTimeImmutable('+60 seconds')));
    [$authenticator] = buildMicrosoftAuthenticator(store: $store);

    expect(bearerOf($authenticator))->toBe('Bearer acc-new')
        ->and($store->puts)->toHaveCount(1)
        ->and($store->puts[0]->refreshToken)->toBe('ref-new')
        ->and($store->puts[0]->scope)->toBe('Mail.Read');
});

it('keeps the old refresh token when the refresh response does not rotate it', function (): void {
    $store           = new RecordingTokenStore(new AccessToken('acc-old', 'ref-old', new DateTimeImmutable('-1 second')));
    [$authenticator] = buildMicrosoftAuthenticator(['access_token' => 'acc-new', 'expires_in' => 3599], $store);

    $authenticator->forceRefresh();

    expect($store->puts[0]->accessToken)->toBe('acc-new')
        ->and($store->puts[0]->refreshToken)->toBe('ref-old');
});

it('throws notAuthenticated without a stored token', function (): void {
    [$authenticator] = buildMicrosoftAuthenticator();

    expect(fn () => bearerOf($authenticator))->toThrow(AuthenticationException::class);
});

it('carries the TokenError of a revoked grant and keeps tokens out of the message', function (): void {
    $store           = new RecordingTokenStore(new AccessToken('acc-old', 'ref-old-secret', new DateTimeImmutable('-1 second')));
    [$authenticator] = buildMicrosoftAuthenticator(MockResponse::make([
        'error'             => 'invalid_grant',
        'error_description' => 'AADSTS50173: The provided grant has expired due to it being revoked.',
        'error_codes'       => [50173],
    ], 400), $store);

    try {
        $authenticator->forceRefresh();
        $this->fail('expected AuthenticationException');
    } catch (AuthenticationException $e) {
        expect($e->tokenError?->error)->toBe('invalid_grant')
            ->and($e->tokenError?->hasErrorCode(50173))->toBeTrue()
            ->and($e->requiresReconsent)->toBeTrue()
            ->and($e->connectionRef)->toBe('conn-1')
            ->and($e->getMessage())->not->toContain('ref-old-secret')
            ->and($e->getMessage())->not->toContain('acc-old')
            ->and($store->puts)->toBe([]);
    }
});

it('does not ask for reconsent when the refresh fails transiently', function (): void {
    $store           = new RecordingTokenStore(new AccessToken('acc-old', 'ref-old', new DateTimeImmutable('-1 second')));
    [$authenticator] = buildMicrosoftAuthenticator(MockResponse::make('Service Unavailable', 503), $store);

    try {
        $authenticator->forceRefresh();
        $this->fail('expected AuthenticationException');
    } catch (AuthenticationException $e) {
        expect($e->status)->toBe(503)
            ->and($e->requiresReconsent)->toBeFalse()
            ->and($e->connectionRef)->toBe('conn-1');
    }
});

it('does not refresh again when a parallel winner already rotated under the lock', function (): void {
    $stale   = new AccessToken('acc-old', 'ref-old', new DateTimeImmutable('-1 second'));
    $rotated = new AccessToken('acc-winner', 'ref-winner', new DateTimeImmutable('+1 hour'));

    $store = new class ($stale, $rotated) implements Emeq\MicrosoftApi\Contracts\TokenStore {
        public int $gets = 0;

        public array $puts = [];

        public function __construct(private AccessToken $stale, private AccessToken $rotated)
        {
        }

        public function get(Emeq\MicrosoftApi\Data\MicrosoftCredentials $credentials): ?AccessToken
        {
            return 0 === $this->gets++ ? $this->stale : $this->rotated;
        }

        public function put(Emeq\MicrosoftApi\Data\MicrosoftCredentials $credentials, AccessToken $token): void
        {
            $this->puts[] = $token;
        }
    };
    [$authenticator] = buildMicrosoftAuthenticator(store: $store);

    expect(bearerOf($authenticator))->toBe('Bearer acc-winner')
        ->and($store->puts)->toBe([]);
});
