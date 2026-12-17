# Bijlagen lijsten + ruwe inhoud

Bronnen:
- https://learn.microsoft.com/en-us/graph/api/message-list-attachments?view=graph-rest-1.0
- https://learn.microsoft.com/en-us/graph/api/attachment-get?view=graph-rest-1.0

```
GET /me/messages/{id}/attachments
GET /users/{id | userPrincipalName}/messages/{id}/attachments
GET /me/messages/{id}/attachments/{id}/$value
GET /users/{id | userPrincipalName}/messages/{id}/attachments/{id}/$value
```

- Delegated: `Mail.Read`.
- `/$value` geeft de ruwe inhoud van een file- of item-attachment; een item-attachment
  (contact, event, message) komt als MIME. Een reference-attachment geeft HTTP 405.
- `fileAttachment.size` (Int32) is "the size in bytes of the attachment".

Gemeten: `/$value` levert de ruwe PDF; Graph `size` wijkt af van de bytelengte van de
inhoud. Gebruik de lengte van de `$value`-body.
