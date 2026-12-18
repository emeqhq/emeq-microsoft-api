# emeq/microsoft-api

Thin Laravel SDK voor **Microsoft Graph mail**. HTTP-laag, OAuth2-auth en
request-classes, geen host-domeinmodellen. Onderdeel van het Emeq
integration-platform, naast `emeq/exact-api` en `emeq/snelstart-api`.

> Pre-1.0: elke minor release mag breken.

## Kern

- **OAuth2 `authorization_code`** op de Microsoft identity platform v2
  (`organizations`-authority), met een **roterend refresh-token**.
- **Token-persistence-seam** (`TokenStore`): de host slaat de bundle op; de
  authenticator refresht 300 s vóór expiry onder een per-connection lock.
- **Admin consent**: `adminConsentUrl($state)` bouwt de v2
  admin-consent-URL met `https://graph.microsoft.com/.default`.
- **Delegated Graph v1.0**: `/me` (id, UPN, mail, naam) om de gekoppelde
  mailbox te herkennen, berichten lijsten (afzender- en datumfilter,
  `@odata.nextLink`), bijlagen lijsten en downloaden (`/$value`), `sendMail`
  met bijlagen en reply-to. Elke request kan `/me` of `/users/{mailbox}` (gedeelde mailbox).
- **Fouten**: `AuthenticationException` met `TokenError` (`error`,
  `error_codes`, `error_description`); `GraphException` met status en
  `error.code`. Tokens komen nooit in een message. Een mislukte refresh
  draagt `connectionRef` uit de credentials en `requiresReconsent`: alleen
  `true` bij `invalid_grant` op de refresh-grant, niet bij een mislukte
  code-exchange of een tijdelijke fout (5xx).

## Gebruik in de host

```php
$this->app->bind(MicrosoftCredentialResolver::class, YourResolver::class);
$this->app->bind(TokenStore::class, YourConnectionTokenStore::class);

$microsoft = app(Microsoft::class);
$url       = $microsoft->authorizeUrl($state, Prompt::SelectAccount);
$token     = $microsoft->exchangeAuthorizationCode($code);
$mailbox   = $microsoft->me(); // na het opslaan van $token in de TokenStore

$response = $microsoft->connector()->send(new GetMessages(
    senders: ['facturen@leverancier.nl'],
    receivedSince: new DateTimeImmutable('-7 days'),
    top: 50,
))->throw();
```

## Partner-docs

Zie `docs/partners/microsoft/`: per endpoint de geverifieerde
learn.microsoft.com-bron.

## Tests

```bash
composer install
vendor/bin/pest
```
