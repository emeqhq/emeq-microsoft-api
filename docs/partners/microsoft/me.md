# Ingelogde gebruiker (`/me`)

Bron: https://learn.microsoft.com/en-us/graph/api/user-get?view=graph-rest-1.0
Properties: https://learn.microsoft.com/en-us/graph/api/resources/user?view=graph-rest-1.0#properties

```
GET /me?$select=id,userPrincipalName,mail,displayName
```

- Delegated (werk- of schoolaccount): least privileged `User.Read`.
- Zonder `$select` geeft Graph een vaste standaardset terug; alle vier velden
  hierboven zitten daarin. De SDK vraagt alleen deze vier op.
- `id`: "unique identifier for the user. Should be treated as an opaque identifier
  ... Not nullable". Stabiel binnen de tenant; de Hub vergelijkt hierop.
- `userPrincipalName`: inlognaam (`alias@domain`), verplicht bij aanmaken.
- `mail`: SMTP-adres; kan `null` zijn (geen mailbox).
- `displayName`: weergavenaam.

SDK: `Read\GetMe` → `Data\MailboxIdentity` (`$response->dto()`), of
`Microsoft::me()`, die een `GraphException` gooit bij een fout.
