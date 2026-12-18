<?php

namespace GrommasDietz\ButtonSend;

use Kirby\Cms\App;
use Kirby\Cms\Page;
use Kirby\Email\Email;
use Kirby\Exception\LogicException;
use Throwable;

/**
 * Sends a page by mail and keeps a record of it
 */
final class Sending
{
    /**
     * Field of the page with all its mails. It is not part of the blueprint.
     */
    public const string FIELD = 'mails';

    private function __construct(
        private readonly Page&Sendable $page
    ) {
    }

    public static function of(Page&Sendable $page): self
    {
        return new self($page);
    }

    /**
     * Whether this installation sends mails. Without a transport, Kirby
     * would use the function `mail()` of PHP, which has no account.
     */
    public static function isEnabled(App $kirby): bool
    {
        return
            $kirby->option('grommasdietz.button-send.enabled') === true &&
            empty($kirby->option('email.transport')) === false;
    }

    /**
     * Why the page cannot be sent at the moment
     */
    public function reason(): string|null
    {
        $reason = $this->page->unsendable() ?? match (true) {
            $this->page->version('changes')->exists('*') === true                => 'grommasdietz.button-send.changes',
            $this->page->guards()->permissions()->may('changeStatus') === false  => 'grommasdietz.button-send.permission',
            default                                                              => null
        };

        return $reason !== null ? t($reason, $reason) : null;
    }

    /**
     * All mails of the page, the latest one last
     *
     * @return list<array<string, string|null>>
     */
    public function log(): array
    {
        return array_values($this->page->content('default')->get(self::FIELD)->yaml());
    }

    /**
     * Sends the mail, then records it and tells the page
     *
     * @throws LogicException
     */
    public function send(Mail $mail): Page
    {
        $kirby  = $this->page->kirby();
        $reason = self::isEnabled($kirby) === true ? $this->reason() : t('grommasdietz.button-send.disabled');

        if ($reason !== null) {
            throw new LogicException(message: $reason);
        }

        $mail->ensureValid();

        try {
            $email = $kirby->email([...$mail->toArray(), 'bcc' => $kirby->option('grommasdietz.button-send.bcc') ?? []]);
        } catch (Throwable $error) {
            throw $this->error('failed', $error);
        }

        if ($email->isSent() === false && Email::$debug === false) {
            throw new LogicException(key: 'grommasdietz.button-send.failed', data: ['message' => '–']);
        }

        // nobody can take the mail back, so it is recorded
        // first, even if the page cannot change afterwards
        try {
            return $this->record($mail)->markSent();
        } catch (Throwable $error) {
            throw $this->error('unmarked', $error);
        }
    }

    private function error(string $key, Throwable $error): LogicException
    {
        return new LogicException(
            key: 'grommasdietz.button-send.' . $key,
            data: ['message' => $error->getMessage()],
            previous: $error
        );
    }

    /**
     * The page may be read-only for the user who sends it
     */
    private function record(Mail $mail): Page&Sendable
    {
        $kirby = $this->page->kirby();
        $entry = array_filter([
            'date'    => date('Y-m-d H:i:s'),
            'to'      => $mail->to,
            'cc'      => $mail->cc,
            'subject' => $mail->subject,
            'user'    => $kirby->user()?->id(),
        ]);

        return $kirby->impersonate('kirby', fn (): Page&Sendable => $this->page->update(
            [self::FIELD => [...$this->log(), $entry]],
            $kirby->defaultLanguage()?->code()
        ));
    }
}
