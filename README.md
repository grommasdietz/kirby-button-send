# Kirby Send Button

A **Send** button for pages in the [Kirby CMS](https://getkirby.com) Panel. The blueprint composes the mail with Kirby's email templates and queries, or the page model does it in PHP, with any text and files such as a PDF of the page. The button opens the mail in a dialog to check, sends it through Kirby's mail transport and keeps a record of it.

## Requirements

- Kirby 6.0.1 or later in the Kirby 6 series
- PHP 8.3+
- A [mail transport](https://getkirby.com/docs/guide/emails#transport-configuration) in the config

## Installation

```bash
composer require grommasdietz/kirby-button-send
```

> [!TIP]
> For a manual install, download the **Source code (zip)** archive of a GitHub release and copy it to `site/plugins/kirby-button-send`.

## Quickstart

1. Turn on sending in `site/config/config.php`, next to the mail transport:

   ```php
   'grommasdietz.button-send.enabled' => true,
   ```

2. Add the button and the mail to the page blueprint:

   ```yaml
   # site/blueprints/pages/event.yml
   buttons:
     - status
     - send

   send:
     from: studio@example.com
     to: "{{ page.email }}"
     subject: "Invitation: {{ page.title }}"
     template: invitation
     attachments: page.files.template("ticket")
   ```

3. Write the text in `site/templates/emails/invitation.php`, with `$page` as in other templates. Add `invitation.html.php` to send it as HTML as well, framed by your markup.

The dialog shows the mail to check and change before it is sent. For a mail that needs code, implement `Sendable` in the page model instead, see [add it to a page](docs/usage/index.md#add-it-to-a-page).

### Documentation

- [Usage](docs/usage/index.md): Setup, the mail in the blueprint or the page model, and what the dialog does
- [Architecture](docs/usage/architecture.md): How the plugin builds on Kirby

All guides, including [contributions](docs/contributions/index.md) and [maintenance](docs/maintenance/index.md), are listed in the [documentation](docs/index.md).

---

## Project information

- [Changelog](CHANGELOG.md)
- [Security policy and reporting](SECURITY.md)
- [Contributing](CONTRIBUTING.md)

---

## License

[MIT](LICENSE.md) © 2026 Grommas Dietz
