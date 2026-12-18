# Changelog

Alle noemenswaardige wijzigingen aan `emeq/microsoft-api`. Volgt [Keep a Changelog](https://keepachangelog.com/nl/1.1.0/) en [Semantic Versioning](https://semver.org/lang/nl/).

## [Unreleased]

## [0.4.0] - 2026-12-18

### Added
- `Write\SendMail::$replyTo` (optioneel, laatste parameter, standaard leeg): lijst van `{address, name?}`, naar Graph `replyTo` als `[{emailAddress: {address, name}}]`. `name` valt weg als die ontbreekt of leeg is; een lege lijst laat `replyTo` uit de body, dus bestaande calls sturen dezelfde body.

## [0.3.0] - 2026-12-18

### Added
- `AuthenticationException::$connectionRef` en `::$requiresReconsent` (optioneel, standaard `null` en `false`). `AuthenticationException::refreshFailed()` vult ze bij een mislukte refresh: `connectionRef` komt uit `MicrosoftCredentials`, `requiresReconsent` is alleen `true` bij `error=invalid_grant`. Een mislukte code-exchange en tijdelijke fouten (5xx) houden `requiresReconsent` op `false`. Zo hoeft de host de connection niet via gedeelde context te vinden.

## [0.2.0] - 2026-12-18

### Added
- `Read\GetMe` (`GET /me` met `$select=id,userPrincipalName,mail,displayName`) en `Data\MailboxIdentity`; `Microsoft::me()` geeft de ingelogde mailbox terug of gooit een `GraphException`.
- `AuthorizeUrlBuilder::buildAdminConsent()` en `Microsoft::adminConsentUrl($state)`: de v2 admin-consent-URL (`{tenant}/v2.0/adminconsent`) met scope `https://graph.microsoft.com/.default`.

## [0.1.0]

### Added
- OAuth2 authorization code flow op de Microsoft identity platform v2 (`organizations`): consent-URL met optionele `prompt`, code-exchange, refresh met roterend refresh-token via de `TokenStore`.
- `Data\TokenError` met `error`, `error_codes` en `error_description` op `AuthenticationException`.
- `Read\GetMessages` (afzenders + `receivedDateTime`-ondergrens, `$top`, `$select`), `Read\GetNextPage` (alleen `https://graph.microsoft.com/v1.0/`), `Read\GetMessageAttachments`, `Read\GetAttachmentContent` (`/$value`).
- `Write\SendMail` met to/cc/bcc, optionele `from`, file-bijlagen en `saveToSentItems`.
- Optionele `mailbox` op elke Graph-request: `/users/{mailbox}` in plaats van `/me`.
- `Exceptions\GraphException` met HTTP-status, `error.code`, message en `Retry-After`.
