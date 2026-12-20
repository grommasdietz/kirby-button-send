# Kirby Button Send

A button in the header of a page that sends it by mail. It opens a dialog to check the mail, sends it through the mail settings of Kirby and keeps a record of it.

## Requirements

- Kirby 6.0.1 or later, below 7. Checked against Kirby 6.0.2
- PHP 8.3 or later
- A [mail transport](https://getkirby.com/docs/guide/emails#transport-configuration) in the config

## Installation

The repository is private for now. Add it to the `composer.json` of the site and require the plugin:

```bash
composer config repositories.kirby-button-send vcs https://github.com/grommasdietz/kirby-button-send
composer require grommasdietz/kirby-button-send:dev-main
```

---

## Setup

Turn it on in each environment that may send mails:

```php
'email' => [
    'transport' => [
        'type'     => 'smtp',
        'host'     => 'smtp.example.com',
        'port'     => 465,
        'security' => true,
        'auth'     => true,
        'username' => $_ENV['MAIL_USERNAME'] ?? '',
        'password' => $_ENV['MAIL_PASSWORD'] ?? '',
    ],
],

'grommasdietz.button-send.enabled' => true,
'grommasdietz.button-send.bcc'     => 'office@example.com',
```

| Option    | Value                                                                                        | Default |
| --------- | -------------------------------------------------------------------------------------------- | ------- |
| `enabled` | Whether this installation sends mails. Without it or without a transport, there is no button | `false` |
| `bcc`     | One or more addresses that get a hidden copy of every mail, e.g. to keep it in a mailbox     | none    |

> [!IMPORTANT]
> Staging takes over the settings of production. `profiles/staging.php` therefore sets `enabled` to `false`, so that tests never reach a client.

---

## Add it to a page

The page model says what is sent:

```php
use GrommasDietz\ButtonSend\Mail;
use GrommasDietz\ButtonSend\Sendable;

class LetterPage extends Page implements Sendable
{
    // why the page cannot be sent yet, as a text or translation key
    public function unsendable(): string|null
    {
        return $this->isDraft() ? 'The letter is still a draft' : null;
    }

    // what the dialog suggests
    public function mail(): Mail
    {
        return new Mail(
            from: 'studio@example.com',
            to: $this->recipient()->value(),
            subject: $this->title()->value(),
            text: 'Please find the letter attached.',
            fromName: 'Studio',
            files: [$this->file('letter.pdf')],
        );
    }

    // what follows, also when it is sent again
    public function markSent(): static
    {
        return $this->changeStatus('listed');
    }
}
```

Add the button to the blueprint. Leave it out for pages that are never sent by mail:

```yaml
buttons:
  - status
  - send
```

The mail account has to be allowed to send from `from`. Use `replyTo` for the address of a single person.

---

## Behavior

- The button is disabled as long as the page cannot be sent and names the reason: the one of the page, unsaved changes or a missing permission. Who may change the status of the page may also send it
- The dialog changes the recipient, copy, subject and text. The sender and the files always come from the page
- After the mail, the button stays as “Send again”. The dialog then lists all mails so far
- Each mail is recorded in the field `mails` of the page with its date, recipient, subject and user, also if the page is read-only. The field is not part of the blueprint
- The mail is sent during the request, without a queue. The button suits single mails, not newsletters

### When something goes wrong

| Case                                        | The page            | What to do                                                                                                |
| ------------------------------------------- | ------------------- | --------------------------------------------------------------------------------------------------------- |
| A value is missing or wrong                 | Stays as it is      | Correct it in the dialog, nothing has been sent                                                           |
| The mail server refuses the mail or is gone | Stays as it is      | Read the message. If the connection broke off, check whether the mail has arrived before sending it again |
| The mail is out, but `markSent()` fails     | Has the record only | The message says so. Solve the cause, do not just send it again                                           |
| The mail comes back later                   | Counts as sent      | Send it again to another address                                                                          |

> [!NOTE]
> Sent means that the mail server has accepted the mail. It does not say that it has arrived.

---

## How it works

- `Sending::of($page)->send($mail)` checks the mail, sends it with `$kirby->email()`, records it and calls `markSent()`. Code can use it without the dialog
- `SendButton` and `SendDialogController` are the button `page.send` and the dialog at `pages/{id}/send`

## Tests

`composer test:checks` runs [tests/send.php](tests/send.php), which is part of `composer verify`. It creates a temporary site and checks the button, reasons, permissions, values, failures and records. No mail leaves the computer.

To see real mails, use a local mail server such as [Mailpit](https://mailpit.axllent.org). `profiles/development.php` expects it on port 1025, its inbox is at <http://localhost:8025>.

## License

[GD Commercial Plugin License](LICENSE.md) © Grommas Dietz
