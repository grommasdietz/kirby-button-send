<?php

namespace GrommasDietz\ButtonSend;

use Kirby\Exception\NotFoundException;
use Kirby\Panel\Controller\Dialog\PageDialogController;
use Kirby\Panel\Ui\Dialog;
use Kirby\Panel\Ui\Dialog\ErrorDialog;
use Kirby\Panel\Ui\Dialog\FormDialog;
use Kirby\Toolkit\Escape;
use Kirby\Toolkit\HtmlString;

/**
 * Shows the mail of a page, to check and change it before it is sent
 */
final class SendDialogController extends PageDialogController
{
    public function load(): Dialog
    {
        $sending = $this->sending();

        if (($reason = $sending->reason()) !== null) {
            return new ErrorDialog(message: $reason);
        }

        $mail = $sending->mail();

        return new FormDialog(
            fields: $this->fields($mail, $sending->log()),
            size: 'large',
            submitButton: ['icon' => 'email', 'text' => $this->i18n('grommasdietz.button-send.send'), 'theme' => 'positive'],
            value: [
                'to'      => $mail->to,
                'cc'      => $mail->cc,
                'subject' => $mail->subject,
                'text'    => $mail->text,
            ]
        );
    }

    /**
     * The event keeps the drawer of the page open and
     * loads it again, see kirby-model-drawer
     */
    public function submit(): array
    {
        $value   = fn (string $name): string => (string)$this->request->get($name);
        $sending = $this->sending();

        $sending->send($sending->mail()->with(
            to: $value('to'),
            cc: $value('cc'),
            subject: $value('subject'),
            text: $value('text')
        ));

        return [
            'event'   => 'page.changeStatus',
            'message' => $this->i18n('grommasdietz.button-send.sent'),
        ];
    }

    /**
     * @param list<array<string, string|null>> $log
     * @return array<string, array<string, mixed>>
     */
    private function fields(Mail $mail, array $log): array
    {
        $label  = fn (string $name): string => $this->i18n('grommasdietz.button-send.' . $name);
        $fields = [
            'to'      => ['label' => $label('to'), 'type' => 'email', 'required' => true, 'width' => '1/2'],
            'cc'      => ['label' => $label('cc'), 'type' => 'email', 'width' => '1/2'],
            'subject' => ['label' => $label('subject'), 'type' => 'text', 'required' => true],
            'text'    => ['label' => $label('text'), 'type' => 'textarea', 'required' => true, 'buttons' => false],
            'details' => ['label' => $label('details'), 'type' => 'info', 'theme' => 'passive', 'text' => $this->lines([
                'from'     => trim($mail->fromName . ' (' . $mail->from . ')'),
                'reply'    => $mail->replyTo,
                'files'    => implode(', ', array_map(static fn ($file): string => $file->filename(), $mail->files)),
                'template' => $mail->hasHtml() === true ? $mail->template . '.html.php' : null,
            ])],
        ];

        if ($log !== []) {
            $fields['log'] = [
                'label' => $label('log'),
                'type'  => 'info',
                'theme' => 'passive',
                'text'  => new HtmlString(implode('<br>', array_map($this->entry(...), array_reverse($log)))),
            ];
        }

        return $fields;
    }

    /**
     * @param array<string, string|null> $entry
     */
    private function entry(array $entry): string
    {
        $user = $this->kirby->user($entry['user'] ?? '');

        return Escape::html(implode(', ', array_filter([
            date('d.m.Y H:i', (int)strtotime((string)($entry['date'] ?? ''))),
            $entry['to'] ?? null,
            $entry['cc'] ?? null,
            $user?->nameOrEmail()->value(),
        ])));
    }

    /**
     * @param array<string, string|null> $values
     */
    private function lines(array $values): HtmlString
    {
        $lines = [];

        foreach (array_filter($values) as $name => $value) {
            $lines[] = $this->i18n('grommasdietz.button-send.' . $name) . ': ' . Escape::html($value);
        }

        return new HtmlString(implode('<br>', $lines));
    }

    private function sending(): Sending
    {
        return Sending::supports($this->page) === true && Sending::isEnabled($this->kirby) === true
            ? Sending::of($this->page)
            : throw new NotFoundException();
    }
}
