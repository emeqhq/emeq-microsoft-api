# Graph-foutformaat

Bron: https://learn.microsoft.com/en-us/graph/errors

```json
{ "error": { "code": "string", "message": "string", "innererror": { "code": "string" } } }
```

`Exceptions\GraphException` draagt de HTTP-status, `error.code` (`graphCode`),
`error.message` en `Retry-After`. `413` = request groter dan de limiet.

Codes die de Hub verwacht:

- `MailboxNotEnabledForRESTAPI` (404): gebruiker zonder Exchange Online-mailbox.
  Gemeten in spike emeqhq/emeq-hub#222; staat niet in de Graph-foutpagina.
- `ErrorAccessDenied` (403): geen recht op de mailbox of het item. Niet gemeten en
  niet op de Graph-foutpagina; de naam komt uit de opdracht van de Hub.
