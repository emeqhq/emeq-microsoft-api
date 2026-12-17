# OAuth 2.0 authorization code flow (identity platform v2)

Bron: https://learn.microsoft.com/en-us/entra/identity-platform/v2-oauth2-auth-code-flow
Foutcodes: https://learn.microsoft.com/en-us/entra/identity-platform/reference-error-codes

Authority: `https://login.microsoftonline.com/organizations/oauth2/v2.0`
(`organizations` = alleen werk- en schoolaccounts, elke tenant).

## `GET /authorize`

`client_id`, `response_type=code`, `redirect_uri`, `scope` (space-separated) verplicht;
`response_mode=query`, `state` aanbevolen. `prompt` optioneel: `login`, `none`,
`consent`, `select_account`. De SDK staat `none` niet toe (`Enums\Prompt`).

## `GET /adminconsent` (admin consent, v2)

Bron: https://learn.microsoft.com/en-us/entra/identity-platform/v2-admin-consent

```
https://login.microsoftonline.com/{tenant}/v2.0/adminconsent
    ?client_id=…&scope=…&redirect_uri=…&state=…
```

Let op: `{tenant}/v2.0`, niet `{tenant}/oauth2/v2.0`. De SDK leidt de URL af van
`auth_base_url`.

- `tenant` verplicht; `organizations` mag, `common` niet.
- `client_id`, `redirect_uri` (exact een geregistreerde redirect-URI) en `scope`
  verplicht; `state` aanbevolen.
- `scope`: static (`/.default`) of dynamic. Met `/.default` vraagt het endpoint
  consent voor alle permissies in de app-registratie, zoals het v1.0-endpoint. De
  SDK stuurt `https://graph.microsoft.com/.default`.
- Succes: redirect met `admin_consent=True`, `tenant` (GUID), `scope`, `state`.
  Gebruik de `tenant`-waarde nooit om te authenticeren of autoriseren.
- Fout: redirect met `admin_consent=True`, `error`, `error_description`, `state`
  (bv. `error=consent_required`, AADSTS65004).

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
