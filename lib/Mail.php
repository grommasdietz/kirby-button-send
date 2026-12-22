<?php

namespace GrommasDietz\ButtonSend;

use Closure;
use Kirby\Cms\App;
use Kirby\Cms\File;
use Kirby\Exception\InvalidArgumentException;
use Kirby\Template\Template;
use Kirby\Toolkit\Escape;
use Kirby\Toolkit\V;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * A mail with files, as plain text and, with an HTML template, as HTML.
 * The HTML template frames the text, which it gets as `$message`.
 */
final class Mail
{
    private const string INVITATION = 'invite.ics';

    /**
     * @param string|null $from Address that the mail account may send from
     * @param string|null $replyTo Address for replies, if it is another one
     * @param list<File> $files
     * @param string|null $template Mail template in `site/templates/emails`, whose HTML version frames the text
     * @param array<string, mixed> $data Values for the HTML template, besides `$message` and `$subject`
     * @param (Closure(self): string)|string|null $calendar Invitation as iCalendar, which mail apps show with buttons to
     *                                                      accept it. A function gets the mail as it is sent, with the
     *                                                      recipients of the dialog.
     */
    public function __construct(
        public readonly string|null $from,
        public readonly string|null $to,
        public readonly string $subject,
        public readonly string $text,
        public readonly string|null $fromName = null,
        public readonly string|null $replyTo = null,
        public readonly string|null $cc = null,
        public readonly array $files = [],
        public readonly string|null $template = null,
        public readonly array $data = [],
        public readonly Closure|string|null $calendar = null,
    ) {
    }

    /**
     * The same mail with the values of the dialog. The sender
     * and the files always come from the page.
     */
    public function with(string $to, string $cc, string $subject, string $text): self
    {
        return new self(
            from: $this->from,
            to: trim($to),
            subject: trim((string)preg_replace('/\s+/u', ' ', $subject)),
            text: trim($text),
            fromName: $this->fromName,
            replyTo: $this->replyTo,
            cc: trim($cc) ?: null,
            files: $this->files,
            template: $this->template,
            data: $this->data,
            calendar: $this->calendar,
        );
    }

    /**
     * Names of the attached files, also the one of an invitation
     *
     * @return list<string>
     */
    public function filenames(): array
    {
        $names = array_map(static fn (File $file): string => $file->filename(), $this->files);

        return $this->calendar !== null ? [...$names, self::INVITATION] : $names;
    }

    /**
     * Whether the mail has an HTML version
     */
    public function hasHtml(): bool
    {
        return $this->htmlTemplate()?->exists() === true;
    }

    /**
     * The HTML version with the text as `$message`, or null without one
     */
    public function html(): string|null
    {
        $template = $this->htmlTemplate();

        if ($template?->exists() !== true) {
            return null;
        }

        return $template->render([...$this->data, 'message' => $this->text, 'subject' => $this->subject]);
    }

    /**
     * Finds what is wrong before the mail server is asked
     *
     * @throws InvalidArgumentException
     */
    public function ensureValid(): void
    {
        $error = match (true) {
            V::email($this->from) === false                       => 'from',
            V::email($this->to) === false                         => 'to',
            $this->cc !== null && V::email($this->cc) === false   => 'cc',
            $this->subject === ''                                 => 'subject',
            $this->text === ''                                    => 'text',
            default                                               => null
        };

        if ($error !== null) {
            throw new InvalidArgumentException(key: 'grommasdietz.button-send.invalid.' . $error);
        }
    }

    /**
     * The props for `$kirby->email()`
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'from'        => $this->from,
            'fromName'    => $this->fromName,
            'replyTo'     => $this->replyTo ?? [],
            'to'          => $this->to,
            'cc'          => $this->cc ?? [],
            'subject'     => $this->subject,
            'body'        => ($html = $this->html()) !== null ? ['html' => $html, 'text' => $this->text] : $this->text,
            'attachments' => $this->files,
            // without one, Kirby takes the function of the config
            'beforeSend'  => $this->invite(),
        ];
    }

    /**
     * Adds the invitation to the mail: as a version of the text, which
     * mail apps show with their buttons, and as a file for the others.
     * PHPMailer only sends such versions next to HTML.
     */
    private function invite(): Closure|null
    {
        $calendar = $this->calendar instanceof Closure ? ($this->calendar)($this) : $this->calendar;

        if ($calendar === null) {
            return null;
        }

        $configured = App::instance()->option('email.beforeSend');
        $filename   = self::INVITATION;

        // Kirby calls it with its own mail as `$this`
        return function (PHPMailer $mailer) use ($calendar, $configured, $filename): PHPMailer {
            if ($mailer->AltBody === '') {
                $mailer->AltBody = $mailer->Body;
                $mailer->Body    = nl2br(Escape::html($mailer->Body));
                $mailer->isHTML(true);
            }

            $mailer->Ical = $calendar;
            $mailer->addStringAttachment($calendar, $filename, PHPMailer::ENCODING_BASE64, 'application/ics');

            return $configured instanceof Closure ? $configured->call($this, $mailer) ?? $mailer : $mailer;
        };
    }

    private function htmlTemplate(): Template|null
    {
        return $this->template !== null ? App::instance()->template('emails/' . $this->template, 'html', 'text') : null;
    }
}
