# Kirby Send Button

A **Send** button for pages in the [Kirby CMS](https://getkirby.com) Panel. The page model composes the mail with any text and files, such as a PDF of the page. The button opens the mail in a dialog to check, sends it through Kirby's mail transport and keeps a record of it.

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

2. Implement `GrommasDietz\ButtonSend\Sendable` in the page model. It says what the dialog suggests and what follows once the mail is sent, see [add it to a page](docs/usage/index.md#add-it-to-a-page).

3. Add the button to the page blueprint:

   ```yaml
   buttons:
     - status
     - send
   ```

### Documentation

- [Usage](docs/usage/index.md): Setup, the page model and what the dialog does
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
