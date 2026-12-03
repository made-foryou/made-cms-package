<?php

declare(strict_types=1);

return [
    'menu' => [
        'label' => 'Account menu of :name',
        'title' => 'Account',
    ],
    'theme' => [
        'title' => 'Theme',
        'hint' => 'Works at once and holds for your account, on every device.',
        'options' => [
            'system' => 'System',
            'light' => 'Light',
            'dark' => 'Dark',
        ],
        'invalid' => 'Choose System, Light or Dark.',
    ],
    'whats_new_version' => 'version :number',
    'logout' => 'Log out',
    'logout_hint' => 'everywhere on this device',
];
