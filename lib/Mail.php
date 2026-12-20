<?php

namespace GrommasDietz\ButtonSend;

use Kirby\Cms\File;
use Kirby\Exception\InvalidArgumentException;
use Kirby\Toolkit\V;

/**
 * A mail with files, as plain text
 */
final class Mail
{
    /**
     * @param string|null $from Address that the mail account may send from
     * @param string|null $replyTo Address for replies, if it is another one
     * @param list<File> $files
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
        );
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
            'body'        => $this->text,
            'attachments' => $this->files,
        ];
    }
}
