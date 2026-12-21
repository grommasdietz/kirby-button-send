<?php

namespace GrommasDietz\ButtonSend;

use Kirby\Cms\Page;
use Kirby\Panel\Ui\Button\ViewButton;

/**
 * Opens the dialog to send a page. The button is disabled as long as the
 * page cannot be sent and names the reason. It is hidden if the
 * installation sends no mails or the page has none.
 */
final class SendButton extends ViewButton
{
    private readonly bool $isShown;

    public function __construct(Page $page)
    {
        $sending = Sending::supports($page) === true && Sending::isEnabled($page->kirby()) === true ? Sending::of($page) : null;
        $reason  = $sending?->reason();

        $this->isShown = $sending !== null;

        parent::__construct(
            dialog: $reason === null ? $page->panel()->path() . '/send' : null,
            disabled: $reason !== null,
            icon: 'email',
            text: ($sending?->log() ?? []) === [] ? 'grommasdietz.button-send.send' : 'grommasdietz.button-send.again',
            title: $reason
        );
    }

    public function render(): array|null
    {
        return $this->isShown === true ? parent::render() : null;
    }
}
