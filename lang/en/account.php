<?php

declare(strict_types=1);

return [
    'menu' => [
        'label' => 'Account menu of :name',
        'title' => 'Account',
        'account' => 'Your account',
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
    'page' => [
        'title' => 'Your account',
        'eyebrow' => 'Your account',
        'intro' => 'How you log in and how the CMS looks for you. Your roles on :site: :roles; the administrator arranges them.',
        'name' => [
            'heading' => 'Name',
            'caption' => 'how the CMS names you, for instance with versions and as the writer of an article',
            'label' => 'Name',
            'save' => 'Save',
            'unsaved' => 'Not saved',
            'saved' => 'Saved',
            'errors' => [
                'required' => 'Fill in your name.',
                'long' => 'Your name is too long: at most :max characters.',
            ],
        ],
        'email' => [
            'heading' => 'Email address',
            'caption' => 'your login codes and the mails about your account go here',
        ],
        'login' => [
            'heading' => 'Logging in',
            'caption' => 'a code by mail always works; this comes on top',
            'password' => [
                'label' => 'Password',
                'set' => 'Set. Needed for two-step verification; a code by mail works without it too.',
                'none' => 'Not set. You log in with a code by mail; that is fine.',
            ],
            'two_factor' => [
                'label' => 'Two-step verification',
                'on_pill' => 'On',
                'off_pill' => 'Off',
                'since' => '{1} On since :date · :left of :total recovery code left. Only when you log in with your password.|[2,*] On since :date · :left of :total recovery codes left. Only when you log in with your password.',
                'off' => 'Off. With two-step verification the CMS also asks for a code from your app when you log in with your password.',
                'no_password' => 'Not possible without a password: a code by mail is a second step already.',
            ],
            'passkeys' => [
                'label' => 'Passkeys',
                'soon' => 'Soon',
                'text' => 'Log in with your fingerprint or face, without a code or password. As soon as it can, it is here.',
            ],
        ],
        'theme' => [
            'caption' => 'holds for your account, on every device',
            'hint' => 'System follows your computer or phone. You can also switch it in the menu under your name.',
        ],
    ],
];
