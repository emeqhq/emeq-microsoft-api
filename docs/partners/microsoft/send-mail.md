# Mail versturen

Bronnen:
- https://learn.microsoft.com/en-us/graph/api/user-sendmail?view=graph-rest-1.0
- https://learn.microsoft.com/en-us/graph/outlook-send-mail-from-other-user
- https://learn.microsoft.com/en-us/graph/use-the-api (request-limiet)
- https://learn.microsoft.com/en-us/graph/outlook-large-attachments
- https://learn.microsoft.com/en-us/graph/api/message-post-attachments?view=graph-rest-1.0
- https://learn.microsoft.com/en-us/graph/api/resources/message?view=graph-rest-1.0 (`replyTo`)

```
POST /me/sendMail
POST /users/{id | userPrincipalName}/sendMail
Content-Type: application/json
```

Body: `{ "message": Message, "saveToSentItems": bool }`. `saveToSentItems`: "Specify it
only if the parameter is false; default is true." Respons `202 Accepted` zonder body;
202 betekent geaccepteerd, niet afgeleverd.

Message-velden die de SDK zet: `subject`, `body { contentType: text|html, content }`,
`toRecipients`, `ccRecipients`, `bccRecipients` (elk `[{ emailAddress: { address } }]`),
`replyTo` (`[{ emailAddress: { address, name } }]`, "The email addresses to use when
replying."; `name` alleen als die gevuld is), `from`, `attachments` met `{ "@odata.type": "#microsoft.graph.fileAttachment", name,
contentType, contentBytes (base64) }`.

## Rechten

- `Mail.Send` (delegated).
- Namens een andere mailbox: `Mail.Send.Shared` plus Exchange-recht **Send As** of
  **Send on Behalf** op die mailbox; zet `from`, niet `sender`. Graph kan niet opvragen
  op welke mailboxen de gebruiker die rechten heeft.

## Grootte van bijlagen

- "Write requests in the Microsoft Graph API have a size limit of 4 MB." Dat geldt
  voor de hele sendMail-body, dus voor alle bijlagen samen na base64 (~33% groter).
  De sendMail-pagina noemt zelf geen limiet.
- Een losse bijlage via `POST …/attachments` moet onder 3 MB blijven.
- 3 MB tot 150 MB: concept aanmaken (`POST /me/messages`), dan
  `POST …/messages/{id}/attachments/createUploadSession` en de bytes in stukken (<4 MB)
  met `PUT` uploaden, dan versturen. Dat vraagt **`Mail.ReadWrite`**, die de app nu
  niet heeft. Niet gebouwd in deze SDK.
- Exchange Online begrenst de berichtgrootte standaard op 35 MB (beheerder kan dit
  verhogen tot 150 MB).
