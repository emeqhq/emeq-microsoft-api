<?php

declare(strict_types=1);

namespace Emeq\MicrosoftApi;

use Closure;
use Emeq\MicrosoftApi\Auth\AuthConnector;
use Emeq\MicrosoftApi\Auth\AuthorizationCodeRequest;
use Emeq\MicrosoftApi\Auth\AuthorizeUrlBuilder;
use Emeq\MicrosoftApi\Auth\OAuthAuthenticator;
use Emeq\MicrosoftApi\Contracts\MicrosoftCredentialResolver;
use Emeq\MicrosoftApi\Contracts\TokenStore;
use Emeq\MicrosoftApi\Data\AccessToken;
use Emeq\MicrosoftApi\Data\AuthorizeUrlParameters;
use Emeq\MicrosoftApi\Data\MailboxIdentity;
use Emeq\MicrosoftApi\Data\MicrosoftCredentials;
use Emeq\MicrosoftApi\Enums\Prompt;
use Emeq\MicrosoftApi\Exceptions\AuthenticationException;
use Emeq\MicrosoftApi\Exceptions\GraphException;
use Emeq\MicrosoftApi\Http\GraphConnector;
use Emeq\MicrosoftApi\Http\Request\Read\GetMe;

/**
 * Hoofd-client. Bouwt per-connection Graph-connectors en levert de consent- en
 * code-exchange-helpers voor de OAuth-flow van de Hub.
 */
class Microsoft
{
    /**
     * @param  Closure(MicrosoftCredentials): OAuthAuthenticator  $authenticatorFactory
     * @param  Closure(OAuthAuthenticator): GraphConnector  $connectorFactory
     */
    public function __construct(
        private readonly MicrosoftCredentialResolver $resolver,
        private readonly TokenStore $tokenStore,
        private readonly Closure $authenticatorFactory,
        private readonly Closure $connectorFactory,
        private readonly AuthorizeUrlBuilder $authorizeUrlBuilder,
        private readonly AuthConnector $authConnector,
    ) {
    }

    public function credentials(): MicrosoftCredentials
    {
        return $this->resolver->resolve();
    }

    public function tokenStore(): TokenStore
    {
        return $this->tokenStore;
    }

    public function authenticator(): OAuthAuthenticator
    {
        return ($this->authenticatorFactory)($this->credentials());
    }

    public function connector(): GraphConnector
    {
        return ($this->connectorFactory)($this->authenticator());
    }

    public function authorizeUrl(string $state, ?Prompt $prompt = null): string
    {
        $credentials = $this->credentials();

        return $this->authorizeUrlBuilder->build(new AuthorizeUrlParameters(
            clientId: $credentials->clientId,
            redirectUri: $credentials->redirectUri,
            scope: $credentials->scope,
            state: $state,
            prompt: $prompt,
        ));
    }

    public function adminConsentUrl(string $state): string
    {
        $credentials = $this->credentials();

        return $this->authorizeUrlBuilder->buildAdminConsent($credentials->clientId, $credentials->redirectUri, $state);
    }

    /**
     * @throws GraphException
     */
    public function me(): MailboxIdentity
    {
        /** @var MailboxIdentity */
        return $this->connector()->send(new GetMe())->throw()->dto();
    }

    /**
     * Wisselt de authorization_code in voor de eerste tokenbundle. Persisteert
     * niet: de Hub schrijft via z'n TokenStore.
     */
    public function exchangeAuthorizationCode(string $code): AccessToken
    {
        $credentials = $this->credentials();

        $response = $this->authConnector->send(new AuthorizationCodeRequest($credentials, $code));

        if ($response->failed()) {
            throw AuthenticationException::tokenRequestFailed('authorization_code-exchange', $response->status(), $response->body(), $credentials->fingerprint());
        }

        return AccessToken::fromTokenResponse((array) $response->json());
    }
}
