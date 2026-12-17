# Changelog

Alle noemenswaardige wijzigingen aan `emeq/microsoft-api`. Volgt [Keep a Changelog](https://keepachangelog.com/nl/1.1.0/) en [Semantic Versioning](https://semver.org/lang/nl/).

## [Unreleased]

### Added
- OAuth2 authorization code flow op de Microsoft identity platform v2 (`organizations`): consent-URL met optionele `prompt`, code-exchange, refresh met roterend refresh-token via de `TokenStore`.
- `Data\TokenError` met `error`, `error_codes` en `error_description` op `AuthenticationException`.
- `Read\GetMessages` (afzenders + `receivedDateTime`-ondergrens, `$top`, `$select`), `Read\GetNextPage` (alleen `https://graph.microsoft.com/v1.0/`), `Read\GetMessageAttachments`, `Read\GetAttachmentContent` (`/$value`).
- `Write\SendMail` met to/cc/bcc, optionele `from`, file-bijlagen en `saveToSentItems`.
- Optionele `mailbox` op elke Graph-request: `/users/{mailbox}` in plaats van `/me`.
- `Exceptions\GraphException` met HTTP-status, `error.code`, message en `Retry-After`.
