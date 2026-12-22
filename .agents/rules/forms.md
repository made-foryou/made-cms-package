---
paths:
  - "src/Forms/**"
  - "tests/**/Forms/**"
  - "database/**/*form*"
  - "database/**/*Form*"
---
# Forms

Rules for the forms of a site, their fields and their state.

- `Forms` is a context of its own: it never imports `Content` or `Access`. It holds only ids of theirs: the editors in `created_by` and `updated_by`, and the thank-you page as a destination of `cms_links` (`thanks_link_id`), which Http turns into an address with `ResolveLink`.
- The key of a form and of a field never changes, also when the name or label does. `FormKey` makes it from the name or label, with the first free of -2, -3…; a site finds its form by the key.
- A field the editor removes keeps its row and key (`removed_at`), so what was sent with it can still name it. A removed field never comes back, and no new field gets the key of a field the form ever had (`UnknownFormField`). Read the fields of a form through `FormFieldBuilder::current()` and `inOrder()`.
- `CheckFormDefinition` is the one rule for what a definition may hold, and gives it back tidied; `CreateForm` and `ChangeForm` run it first, and `SyncFormFields` is the one writer of the fields, inside their transaction. A screen mirrors the limits (`CheckFormDefinition::*_MAX_LENGTH`) and turns an `InvalidFormDefinition` into a message at its `path`.
- A form opens only through `OpenForm`, and `ListFormOpenRefusals` is the one rule whether it can: a current field, an address and, when it sends a visitor to a page, a page. An open form always stays able to open: `ChangeForm` refuses a change that would leave it unable (`FormCannotOpen`). Opening an open form and closing a closed one change nothing; a draft cannot close (`FormNotOpen`).
- `FindFormRecipient` is the one place that says who gets a submission; nothing reads `mail_to` or `forms.mail_to` itself. A form without an address of its own mails to the default address of that moment (`forms.mail_to`, later the screen Website), so changing it moves every such form along. Choosing a recipient per submission changes only that Action.
- A form has no draft next to what is open: a change to an open form reaches visitors at once.
- `OpenForm`, `CloseForm` and `ChangeForm` read the form again with `lockForUpdate` inside their transaction and decide from that, never from the model they are handed.
- What a kind of field allows lives only in its class in `Forms\Kinds`, found through `FieldKind::rules()`: its settings (`tidy()`, with English keys and every setting stored with its default), the check of an answer (`check()`), what a visitor may read (`possibleRefusals()`) and the attributes for the browser (`inputAttributes()`). The classes describe and check; they never write or read rows. A new setting or check goes into the class of its kind, never into a screen or a view.
- Only a draft changes the kind of a field (`SyncFormFields`, `FormDefinitionError::KindFixed`): once a form has been open, what visitors sent must still read right under its field. A field of another kind is a new field.
- `CheckAnswers` is the one rule for what a visitor may send: it checks every current field and leaves out what the form has no field for. Days count from the day the visitor sends the form; the limits the browser gets (`DescribeFieldInput`) only help the visitor along.
- Forms gives an `AnswerRefusal` (an `AnswerError` with its parameters), never words: `Http\Site\AnswerMessage` makes the sentence from `lang/*/forms.php`, without the label of the field, which stands right above it.
- `ReceiveSubmission` is the one way in for what a visitor sends: it runs `CheckAnswers` itself, so nothing unchecked is ever kept, refuses a form that is not open (read with a shared lock), keeps the submission and dispatches `FormSubmitted` after the commit. `DescribeSender` is the one rule for who sent it (a name and an e-mail address from the answers).
- A submission lives in `cms_form_submissions` only until its mail is out: `MailSubmission` claims it (`claimed_until`, so two rounds never mail it twice), mails it and deletes it, or postpones it after 5 minutes, an hour and then every 6 hours (`RETRY_AFTER_MINUTES`, `RETRY_EVERY_MINUTES`); `made-cms:forms:mail` tries what is due every five minutes and stops a round at a mail server out of reach, and `PruneHeldSubmissions` (`made-cms:prune`) lets a submission go after `KEEP_DAYS`. Every failure writes one warning in the log with ids and a `MailFailure`, never an answer or an address; `ListHeldSubmissions` is the one read of what waits, for the screens.
- The mail of a submission and the confirmation go out after the answer (`MailFormSubmission`, `defer`), never queued: the mail is the only place a submission stays. The answer to a field reads as one text only through its kind (`KindRules::text()`).
- The confirmation to a visitor is a fixed text of the site, with nothing the visitor typed or chose: no answer, no name, no page (only the host of the site). It goes only to an address the visitor gave, at most `CONFIRMATIONS_PER_ADDRESS` an hour per address and `CONFIRMATIONS_PER_NETWORK` per network (`ReceiveSubmission` decides, before the event), from `mail.from.address` with the name of the site and a reply to whoever the form mails to. It is tried once: a failure is only a warning in the log.
