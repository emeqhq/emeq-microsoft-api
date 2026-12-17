# Microsoft Graph — grounding

Per endpoint één bestand met de officiële bron. Gecontroleerd op 2026-12-17
tegen learn.microsoft.com (en de bron-markdown in
`microsoftgraph/microsoft-graph-docs-contrib` en `MicrosoftDocs/entra-docs`).
"Gemeten" = vastgesteld in spike emeqhq/emeq-hub#222, niet in de docs.

| Bestand | Endpoint | SDK-class |
|---|---|---|
| [oauth.md](oauth.md) | `/authorize`, `/adminconsent`, `/token` | `Auth\*`, `Data\TokenError` |
| [me.md](me.md) | `GET /me` | `Read\GetMe`, `Data\MailboxIdentity` |
| [list-messages.md](list-messages.md) | `GET /me/messages`, `/users/{mailbox}/messages`, `@odata.nextLink` | `Read\GetMessages`, `Read\GetNextPage` |
| [attachments.md](attachments.md) | `GET …/attachments`, `…/attachments/{id}/$value` | `Read\GetMessageAttachments`, `Read\GetAttachmentContent` |
| [send-mail.md](send-mail.md) | `POST /me/sendMail`, `/users/{mailbox}/sendMail` | `Write\SendMail` |
| [errors.md](errors.md) | Graph-foutformaat | `Exceptions\GraphException` |
