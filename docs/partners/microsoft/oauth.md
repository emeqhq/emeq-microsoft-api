# OAuth 2.0 authorization code flow (identity platform v2)

Bron: https://learn.microsoft.com/en-us/entra/identity-platform/v2-oauth2-auth-code-flow
Foutcodes: https://learn.microsoft.com/en-us/entra/identity-platform/reference-error-codes

Authority: `https://login.microsoftonline.com/organizations/oauth2/v2.0`
(`organizations` = alleen werk- en schoolaccounts, elke tenant).

## `GET /authorize`

`client_id`, `response_type=code`, `redirect_uri`, `scope` (space-separated) verplicht;
`response_mode=query`, `state` aanbevolen. `prompt` optioneel: `login`, `none`,
`consent`, `select_account`. De SDK staat `none` niet toe (`Enums\Prompt`).

## `POST /token` (form-urlencoded)

- Code: `grant_type=authorization_code`, `client_id`, `client_secret`, `redirect_uri`,
  `code`, optioneel `scope`.
- Refresh: `grant_type=refresh_token`, `client_id`, `client_secret`, `refresh_token`,
  optioneel `scope` (gelijk aan of subset van de oorspronkelijke scopes).

Respons: `token_type`, `scope`, `expires_in`, `access_token`, `refresh_token`
(alleen met `offline_access`), `id_token` (alleen met `openid`). Bij refresh: "A new
OAuth 2.0 refresh token. Replace the old refresh token with this newly acquired
refresh token".

Gemeten: het refresh-token roteert; `offline_access` staat niet in de teruggegeven
`scope`.

## Foutrespons

`{ error, error_description, error_codes: [int], timestamp, trace_id, correlation_id }`.
De SDK leest `error`, `error_codes`, `error_description` in `Data\TokenError`.

- AADSTS50173: grant ingetrokken (bv. wachtwoord gewijzigd). Gemeten bij een
  ingetrokken sessie met `error=invalid_grant`.
- AADSTS65001: `DelegationDoesNotExist`, geen consent. Gemeten bij een verwijderde
  app met `error=invalid_grant`.
