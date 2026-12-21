<?php

namespace GrommasDietz\ButtonSend;

use Kirby\Cms\File;
use Kirby\Cms\Files;
use Kirby\Cms\Page;
use Kirby\Exception\NotFoundException;

/**
 * The mail of a page whose blueprint has the option `send`. It takes the
 * props of Kirby's mails: a preset from the config, the templates in
 * `site/templates/emails`, queries in texts and for the attachments.
 *
 * @internal
 */
final class SendOptions implements Sendable
{
    /**
     * @param array<string, mixed> $options
     */
    private function __construct(
        private readonly Page $page,
        private readonly array $options
    ) {
    }

    /**
     * The option `send` of the blueprint, or null without one
     */
    public static function from(Page $page): self|null
    {
        $options = $page->blueprint()->send();

        return is_array($options) === true ? new self($page, $options) : null;
    }

    public function page(): Page
    {
        return $this->page;
    }

    /**
     * The blueprint has no rules of its own. Unsaved changes and the
     * permission for the status still apply, see `Sending::reason()`.
     */
    public function unsendable(): string|null
    {
        return null;
    }

    /**
     * @throws NotFoundException for a missing preset or template
     */
    public function mail(): Mail
    {
        $props = $this->props();
        $text  = fn (string $key): string|null => is_string($props[$key] ?? null) === true
            ? $this->page->toString($props[$key])
            : null;

        return new Mail(
            from: $text('from'),
            to: $text('to'),
            subject: $text('subject') ?? '',
            text: $this->body($props),
            fromName: $text('fromName'),
            replyTo: $text('replyTo'),
            cc: $text('cc'),
            files: $this->attachments($props['attachments'] ?? null),
            template: is_string($props['template'] ?? null) === true ? $props['template'] : null,
            data: $this->data(),
        );
    }

    /**
     * Changes the status if the option `status` names one
     */
    public function markSent(): static
    {
        $status = $this->options['status'] ?? null;

        if (is_string($status) === false || $this->page->status() === $status) {
            return $this;
        }

        return new static($this->page->changeStatus($status), $this->options);
    }

    /**
     * The preset of the config with the option on top
     *
     * @return array<string, mixed>
     * @throws NotFoundException
     */
    private function props(): array
    {
        $name = $this->options['preset'] ?? null;

        if (is_string($name) === false) {
            return $this->options;
        }

        $preset = $this->page->kirby()->option('email.presets.' . $name);

        if (is_array($preset) === false) {
            throw new NotFoundException(key: 'email.preset.notFound', data: ['name' => $name]);
        }

        return [...$preset, ...$this->options];
    }

    /**
     * The plain text template, or else the text of `body`. A template
     * may also have only an HTML version, which frames that text.
     *
     * @param array<string, mixed> $props
     * @throws NotFoundException
     */
    private function body(array $props): string
    {
        $name = $props['template'] ?? null;

        if (is_string($name) === true) {
            $kirby = $this->page->kirby();
            $text  = $kirby->template('emails/' . $name, 'text', 'text');

            if ($text->exists() === true) {
                return trim($text->render($this->data()));
            }

            if ($kirby->template('emails/' . $name, 'html', 'text')->exists() === false) {
                throw new NotFoundException(key: 'grommasdietz.button-send.template', data: ['name' => $name]);
            }
        }

        $body = $props['body'] ?? null;
        $body = is_array($body) === true ? $body['text'] ?? null : $body;

        return is_string($body) === true ? $this->page->toString($body) : '';
    }

    /**
     * Values for the templates
     *
     * @return array<string, mixed>
     */
    private function data(): array
    {
        $kirby = $this->page->kirby();

        return ['page' => $this->page, 'site' => $kirby->site(), 'kirby' => $kirby];
    }

    /**
     * @return list<File>
     */
    private function attachments(mixed $query): array
    {
        $result = is_string($query) === true ? $this->page->query($query) : null;

        return match (true) {
            $result instanceof File  => [$result],
            $result instanceof Files => array_values($result->data()),
            default                  => []
        };
    }
}
