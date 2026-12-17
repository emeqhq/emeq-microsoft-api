# Berichten lijsten + paging

Bron: https://learn.microsoft.com/en-us/graph/api/user-list-messages?view=graph-rest-1.0
Paging: https://learn.microsoft.com/en-us/graph/paging
Gedeelde mailbox: https://learn.microsoft.com/en-us/graph/outlook-share-messages-folders

```
GET /me/messages
GET /users/{id | userPrincipalName}/messages
```

- Delegated: least privileged `Mail.ReadBasic`, hoger `Mail.Read`. Gedeelde of
  gedelegeerde map van een andere gebruiker: `Mail.Read.Shared`; die gebruiker moet de
  map gedeeld of toegang gedelegeerd hebben.
- `$top` 1 t/m 1000, default 10. Gebruik `$select` tegen 504-timeouts.
- `$filter` + `$orderby` samen: properties uit `$orderby` moeten in dezelfde volgorde
  vooraan in `$filter` staan, anders `InefficientFilter`. De SDK stuurt geen `$orderby`.
- `receivedDateTime` is ISO 8601 in UTC (`2014-01-01T00:00:00Z`).
- Afzender-filter op `from/emailAddress/address` (`recipient.emailAddress.address`).
- `@odata.nextLink`: gebruik de hele URL ongewijzigd; haal `$skip`/`$skiptoken` er niet
  uit. De SDK accepteert alleen links die met `https://graph.microsoft.com/v1.0/`
  beginnen (de Bearer-token gaat mee).

Gemeten: meerdere `from/emailAddress/address eq '…'` met `or` plus `and
receivedDateTime ge …` werkt in één call. Een gebruiker zonder mailbox geeft
`404 MailboxNotEnabledForRESTAPI`.

Niet gemeten: `/users/{upn}/messages` met `Mail.Read.Shared` (de docs tonen het
voorbeeld op `/users/{upn}/mailfolders('Inbox')/messages`; de list-pagina noemt
`/users/{id | userPrincipalName}/messages`).
