# Architecture

- `Sending::of($page)->send($mail)` checks the mail, sends it with `$kirby->email()`, records it and calls `markSent()`. Code can use it without the dialog
- `Sending` takes the mail from the page model if it implements `Sendable`, otherwise from `SendOptions`, which reads the option `send` of the blueprint. `SendOptions` merges the preset of the config, renders the text template with `$kirby->template()` and the queries with `$page->toString()` and `$page->query()`, and changes the status in `markSent()`
- `SendButton` and `SendDialogController` are the button `page.send` and the dialog at `pages/{id}/send`

---

Next: Continue with [Contributions](../contributions/index.md)
