<?php

declare(strict_types=1);

return [
    'menu' => [
        'label' => 'Accountmenu van :name',
        'title' => 'Account',
    ],
    'theme' => [
        'title' => 'Thema',
        'hint' => 'Werkt meteen en geldt voor je account, op elk apparaat.',
        'options' => [
            'system' => 'Systeem',
            'light' => 'Licht',
            'dark' => 'Donker',
        ],
        'invalid' => 'Kies Systeem, Licht of Donker.',
    ],
    'whats_new_version' => 'versie :number',
    'logout' => 'Uitloggen',
    'logout_hint' => 'overal op dit apparaat',
];
