<?php

use GrommasDietz\ButtonSend\Mail;
use GrommasDietz\ButtonSend\Sendable;
use GrommasDietz\ButtonSend\SendButton;
use GrommasDietz\ButtonSend\SendDialogController;
use GrommasDietz\ButtonSend\Sending;
use Kirby\Cms\App;
use Kirby\Cms\File;
use Kirby\Cms\Page;
use Kirby\Email\Email;
use Kirby\Exception\Exception;
use Kirby\Filesystem\Dir;

// Runs the plugin with the plugins it is installed with for development
require dirname(__DIR__) . '/vendor/autoload.php';
$plugins = require __DIR__ . '/Support/plugins.php';
$root = sys_get_temp_dir() . '/button-send-' . bin2hex(random_bytes(6));
require_once dirname(__DIR__) . '/lib/Sendable.php';

// keeps the mails in memory
Email::$debug = true;

$check = static function (bool $condition, string $message): void {
    if ($condition === false) {
        throw new RuntimeException($message);
    }
};

$fails = static function (Closure $action, string $text, string $message) use ($check): void {
    $error = null;

    try {
        $action();
    } catch (Exception $error) {
    }

    $check(str_contains($error?->getMessage() ?? '', $text) === true, $message . ', not: ' . $error?->getMessage());
};

class SendTestPage extends Page implements Sendable
{
    public static string|null $from = 'studio@example.test';
    public static bool $isBroken = false;

    public function unsendable(): string|null
    {
        return $this->isDraft() === true ? 'Not <yet>' : null;
    }

    public function mail(): Mail
    {
        return new Mail(
            from: self::$from,
            to: 'client@example.test',
            subject: 'Letter',
            text: 'Hello',
            fromName: 'Studio <b>',
            replyTo: 'kim@example.test',
            files: array_values($this->files()->data()),
        );
    }

    public function markSent(): static
    {
        if (self::$isBroken === true) {
            throw new Exception('Broken');
        }

        return $this->isListed() === true ? $this : $this->changeStatus('listed');
    }
}

$smtp = ['type' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'security' => false];

// a fresh app for each request
$boot = static function (array $options = [], array $input = [], string $user = 'admin') use ($plugins, $root, $smtp): App {
    $app = new App([
        'roots'      => ['index' => $root, 'plugins' => $plugins, 'runtime' => $root . '/runtime'],
        'options'    => ['grommasdietz.button-send.enabled' => true, 'email' => ['transport' => $smtp], ...$options],
        'pageModels' => ['letter' => SendTestPage::class],
        'blueprints' => [
            'pages/letter' => ['title' => 'Letter', 'options' => ['update' => false, 'changeStatus' => ['*' => false, 'admin' => true]]],
            'pages/note'   => ['title' => 'Note'],
        ],
        'request' => ['method' => 'POST', 'body' => $input],
        'roles'   => [['name' => 'admin'], ['name' => 'editor']],
        'users'   => [
            ['id' => 'admin', 'email' => 'admin@example.test', 'name' => 'Kim Roe', 'role' => 'admin'],
            ['id' => 'editor', 'email' => 'editor@example.test', 'role' => 'editor'],
        ],
    ]);
    $app->impersonate($user);

    return $app;
};

$letter = static fn (array $options = [], string $user = 'admin'): Page => $boot($options, [], $user)->page('letter');
$button = static fn (Page $page): array|null => (new SendButton($page))->render()['props'] ?? null;
$input  = ['to' => ' other@example.test ', 'cc' => 'copy@example.test', 'subject' => "One\nline", 'text' => 'Hi there'];
$submit = static fn (array $changes = [], array $options = []): array =>
    (new SendDialogController($boot($options, [...$input, ...$changes])->page('letter')))->submit();

try {
    $site = $boot([], [], 'kirby')->site();
    $page = $site->createChild(['slug' => 'letter', 'template' => 'letter']);
    $note = $site->createChild(['slug' => 'note', 'template' => 'note']);
    Dir::make($root . '/source');
    file_put_contents($root . '/source/letter.pdf', '%PDF-1.4');
    File::create(['parent' => $page, 'source' => $root . '/source/letter.pdf', 'filename' => 'letter.pdf']);

    // button
    $check($button($boot()->page('note')) === null, 'A page without a mail must have no button');
    $check($button($letter(['grommasdietz.button-send.enabled' => false])) === null, 'The button must be off by default');
    $check($button($letter(['email' => []])) === null, 'Without a transport, there must be no button');
    $draft = $button($letter());
    $check($draft['disabled'] === true && isset($draft['dialog']) === false && $draft['title'] === 'Not <yet>', 'A page that is not ready must name the reason');
    $fails(static fn (): array => $submit(), 'Not <yet>', 'A page that is not ready must not be sent');

    $boot([], [], 'kirby')->page('letter')->changeStatus('unlisted');
    $ready = $button($letter());
    $check(($ready['disabled'] ?? false) === false && $ready['dialog'] === 'pages/letter/send', 'A page that is ready must have an active button');
    $check($button($letter([], 'editor'))['disabled'] === true, 'Without the permission for the status, nobody must send');

    $boot([], [], 'kirby')->page('letter')->version('changes')->save(['title' => 'New'], 'default');
    $check($button($letter())['disabled'] === true, 'Unsaved changes must be saved before');
    $boot([], [], 'kirby')->page('letter')->version('changes')->delete('default');

    // dialog
    $dialog = (new SendDialogController($letter()))->load()->render()['props'];
    $check((array)$dialog['value'] === ['to' => 'client@example.test', 'cc' => null, 'subject' => 'Letter', 'text' => 'Hello'], 'The dialog must suggest the mail');
    $details = (string)$dialog['fields']['details']['text'];
    $check(str_contains($details, 'Studio &lt;b&gt; (studio@example.test)') === true && str_contains($details, 'letter.pdf') === true, 'The dialog must name sender and files, escaped');
    $check(isset($dialog['fields']['log']) === false, 'A new page must have no mails');

    // nothing leaves with wrong values
    $fails(static fn (): array => $submit(['to' => 'nobody']), 'mail', 'A wrong address must be refused');
    $fails(static fn (): array => $submit(['cc' => 'nobody']), 'cop', 'A wrong copy must be refused');
    $fails(static fn (): array => $submit(['subject' => ' ']), 'subject', 'An empty subject must be refused');
    $fails(static fn (): array => $submit(['text' => '']), 'message', 'An empty message must be refused');
    SendTestPage::$from = null;
    $fails(static fn (): array => $submit(), 'config', 'A missing sender must be named');
    SendTestPage::$from = 'studio@example.test';
    $fails(static fn (): array => $submit([], ['grommasdietz.button-send.enabled' => false]), '', 'Without the option, nothing must be sent');
    $check(Email::$emails === [] && $letter()->isUnlisted() === true && Sending::of($letter())->log() === [], 'A refused mail must leave no trace');

    // a server that does not answer
    Email::$debug = false;
    $fails(static fn (): array => $submit(), 'not confirmed', 'A mail that fails must say so');
    Email::$debug = true;
    $check($letter()->isUnlisted() === true && Sending::of($letter())->log() === [], 'A mail that fails must not change the page');

    // the mail, by a user who may not update the page
    $response = $submit([], ['grommasdietz.button-send.bcc' => 'archive@example.test']);
    $mail     = Email::$emails[0];
    $check($response['event'] === 'page.changeStatus' && count(Email::$emails) === 1, 'The dialog must send one mail');
    $check(array_keys($mail->to()) === ['other@example.test'] && array_keys($mail->cc()) === ['copy@example.test'] && array_keys($mail->bcc()) === ['archive@example.test'], 'The mail must go to the addresses of the dialog and the config');
    $check($mail->subject() === 'One line' && $mail->body()->text() === 'Hi there', 'The mail must have the text of the dialog');
    $check($mail->from() === 'studio@example.test' && $mail->replyTo() === 'kim@example.test' && basename($mail->attachments()[0]) === 'letter.pdf', 'The sender and the files must come from the page');
    $log = Sending::of($letter())->log();
    $check($letter()->isListed() === true && $log[0]['to'] === 'other@example.test' && $log[0]['user'] === 'admin', 'The page must be marked and keep a record');

    // once more
    $check($button($letter())['text'] === 'Send again' && ($button($letter())['disabled'] ?? false) === false, 'A page must be able to be sent again');
    $submit(['cc' => '']);
    $log = Sending::of($letter())->log();
    $check(count($log) === 2 && isset($log[1]['cc']) === false && count(Email::$emails) === 2, 'Every mail must be recorded');
    $dialog = (new SendDialogController($letter()))->load()->render()['props'];
    $check(str_contains((string)$dialog['fields']['log']['text'], 'Kim Roe') === true, 'The dialog must list the mails from before');

    // the mail is out, whatever happens to the page
    SendTestPage::$isBroken = true;
    $fails(static fn (): array => $submit(), 'Broken', 'A page that cannot be marked must say so');
    $check(count(Sending::of($letter())->log()) === 3, 'A mail must be recorded although the page cannot be marked');
} finally {
    Dir::remove($root);
}

echo "Send Button: button, reasons, permissions, dialog, values, failures, mails, records and sending again passed.\n";
