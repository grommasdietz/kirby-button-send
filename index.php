<?php

use GrommasDietz\ButtonSend\SendButton;
use GrommasDietz\ButtonSend\SendDialogController;
use Kirby\Cms\App;
use Kirby\Cms\Page;

// Composer installations and the development playground already autoload the plugin and
// its dependencies. Only a manual installation loads the plugin's own vendor folder, so the development
// packages of a checkout never replace the site's.
if (!class_exists(\GrommasDietz\ButtonSend\Mail::class)) {
    $autoload = __DIR__ . '/vendor/autoload.php';

    if (is_file($autoload)) {
        require_once $autoload;
    } else {
        spl_autoload_register(static function (string $class): void {
            $prefix = 'GrommasDietz\\ButtonSend\\';

            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relative = substr($class, strlen($prefix));
            $file = __DIR__ . '/lib/' . str_replace('\\', '/', $relative) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}

App::plugin(
    name: 'grommasdietz/button-send',
    extends: [
        'areas' => [
            'site' => fn (): array => [
                'buttons' => [
                    'page.send' => fn (Page $page): SendButton => new SendButton($page),
                ],
                'dialogs' => [
                    'page.send' => [
                        'pattern' => 'pages/(:any)/send',
                        'action'  => SendDialogController::class,
                    ],
                ],
            ],
        ],
        'options' => [
            'enabled' => false,
            'bcc'     => null,
        ],
        'translations' => [
            'de' => require __DIR__ . '/translations/de.php',
            'en' => require __DIR__ . '/translations/en.php',
        ],
    ]
);
