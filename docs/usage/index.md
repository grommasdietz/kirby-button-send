# Usage

A button in the header of a page that sends a mail. The blueprint composes it with Kirby's email templates and queries, or the page model does it in PHP, with any text and files such as a PDF of the page. The button opens a dialog to check the mail, sends it through the mail settings of Kirby and keeps a record of it.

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
'grommasdietz.button-send.bcc'     => 'archive@example.com',
```

| Option    | Value                                                                                        | Default |
| --------- | -------------------------------------------------------------------------------------------- | ------- |
| `enabled` | Whether this installation sends mails. Without it or without a transport, there is no button | `false` |
| `bcc`     | One or more addresses that get a hidden copy of every mail, e.g. to keep it in a mailbox     | none    |

> [!IMPORTANT]
> Turn `enabled` off on every installation that must not send real mails, such as a staging server with a copy of the production config. Otherwise tests can reach real recipients.

---

## Add it to a page

Add the button to the blueprint. Leave it out for pages that are never sent by mail:

```yaml
buttons:
  - status
  - send
```

The mail comes from the option `send` of the same blueprint or from the page model. A page model that implements `Sendable` comes first.

### In the blueprint

```yaml
# site/blueprints/pages/event.yml
send:
  preset: invitation
  to: "{{ page.email }}"
  subject: "Invitation: {{ page.title }}"
  template: invitation
  attachments: page.files.template("ticket")
  status: listed
```

| Key                           | Value                                                                                                               |
| ----------------------------- | ------------------------------------------------------------------------------------------------------------------- |
| `preset`                      | A preset in `email.presets` of the config. The other keys override its values                                       |
| `from`, `fromName`, `replyTo` | The sender, its name and the address for replies                                                                    |
| `to`, `cc`                    | One address each                                                                                                    |
| `subject`                     | The subject                                                                                                         |
| `template`                    | A template in `site/templates/emails`: `invitation.php` for text, `invitation.html.php` for HTML, see [HTML](#html) |
| `body`                        | The text, if the template has no plain text version or there is no template                                         |
| `attachments`                 | A query for one file or several                                                                                     |
| `status`                      | The status of the page once the mail is sent, such as `listed`                                                      |

The keys are those of Kirby's [mails](https://getkirby.com/docs/guide/emails). Texts take queries such as `{{ page.title }}`, as other texts in blueprints do. The templates get `$page`, `$site` and `$kirby`.

A preset keeps the sender in the config, next to the transport:

```php
'email' => [
    'presets' => [
        'invitation' => [
            'from'     => 'studio@example.com',
            'fromName' => 'Studio',
        ],
    ],
],
```

### In the page model

For a mail that needs code, the page model says what is sent:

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

`Mail` also takes `template` and `data`, for an [HTML](#html) version with the values of `data`.

The mail account has to be allowed to send from `from`. Use `replyTo` for the address of a single person.

### HTML

The dialog shows the text to check and change. With an HTML version of the template, such as `invitation.html.php`, the mail goes out as HTML as well. The HTML template gets this text as `$message` and frames it, the text itself stays the plain text version:

```php
<!-- site/templates/emails/invitation.html.php -->
<h1><?= esc($page->title()) ?></h1>
<p><?= nl2br(esc($message)) ?></p>
```

Use `<?= kirbytext($message) ?>` to let editors write Markdown. `$subject` has the subject, e.g. for the `<title>` of the document. The text starts with the plain text template `invitation.php`, or with `body` if there is none. The details of the dialog name the HTML template.

### Invitations

`Mail` takes an event as iCalendar in `calendar`. Mail apps then show the mail as an invitation with buttons to accept or decline it, others get the attachment `invite.ics`:

```php
return new Mail(
    from: 'studio@example.com',
    to: $this->email()->value(),
    subject: 'Invitation: ' . $this->title(),
    text: 'We look forward to meeting you.',
    calendar: fn (Mail $mail): string => $this->invitation($mail->from, $mail->to),
);
```

The function gets the mail as it is sent, so that the invitation names the recipient of the dialog. A text works as well. The plugin does not write the event itself, use a library such as [spatie/icalendar-generator](https://github.com/spatie/icalendar-generator). For the buttons, mail apps expect:

- `METHOD:REQUEST`, or `METHOD:CANCEL` to call the event off
- `ORGANIZER` with the address the mail is sent from, and `ATTENDEE` with the one of the recipient
- the same `UID` in each mail about the event, with a higher `SEQUENCE` each time

The answers are mails to the organizer. The plugin does not read them.

---

## Behavior

- The button is disabled as long as the page cannot be sent and names the reason: the one of the page, unsaved changes or a missing permission. Who may change the status of the page may also send it
- The dialog changes the recipient, copy, subject and text. The sender and the files always come from the blueprint or the page model
- After the mail, the button stays as “Send again”. The dialog then lists all mails so far
- Each mail is recorded in the field `mails` of the page with its date, recipient, subject and user, also if the page is read-only. The field is not part of the blueprint
- The mail is sent during the request, without a queue. The button suits single mails, not newsletters

### When something goes wrong

| Case                                        | The page            | What to do                                                                                                |
| ------------------------------------------- | ------------------- | --------------------------------------------------------------------------------------------------------- |
| A value is missing or wrong                 | Stays as it is      | Correct it in the dialog, nothing has been sent                                                           |
| The mail server refuses the mail or is gone | Stays as it is      | Read the message. If the connection broke off, check whether the mail has arrived before sending it again |
| The mail is out, but the page cannot change | Has the record only | The message says so. Solve the cause, do not just send it again                                           |
| The mail comes back later                   | Counts as sent      | Send it again to another address                                                                          |

> [!NOTE]
> Sent means that the mail server has accepted the mail. It does not say that it has arrived.

---

Next: Read the [architecture](./architecture.md)
