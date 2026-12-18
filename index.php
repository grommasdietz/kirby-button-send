<?php

use GrommasDietz\ButtonSend\SendButton;
use GrommasDietz\ButtonSend\SendDialogController;
use Kirby\Cms\App;
use Kirby\Cms\Page;

load([
    'GrommasDietz\\ButtonSend\\Mail'                 => 'src/Mail.php',
    'GrommasDietz\\ButtonSend\\Sendable'             => 'src/Sendable.php',
    'GrommasDietz\\ButtonSend\\SendButton'           => 'src/SendButton.php',
    'GrommasDietz\\ButtonSend\\SendDialogController' => 'src/SendDialogController.php',
    'GrommasDietz\\ButtonSend\\Sending'              => 'src/Sending.php',
], __DIR__);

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
