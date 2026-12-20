<?php

namespace GrommasDietz\ButtonSend;

/**
 * A page model that can be sent with the button `send`
 */
interface Sendable
{
    /**
     * Why the page cannot be sent yet, as a text or the key of its
     * translation, or null as soon as it can
     */
    public function unsendable(): string|null;

    /**
     * The mail as the dialog suggests it
     */
    public function mail(): Mail;

    /**
     * What follows once the mail is out, such as another status. This
     * also runs when the page is sent again.
     */
    public function markSent(): static;
}
