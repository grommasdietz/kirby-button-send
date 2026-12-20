# Architecture

- `Sending::of($page)->send($mail)` checks the mail, sends it with `$kirby->email()`, records it and calls `markSent()`. Code can use it without the dialog
- `SendButton` and `SendDialogController` are the button `page.send` and the dialog at `pages/{id}/send`

---

Next: Continue with [Contributions](../contributions/index.md)
