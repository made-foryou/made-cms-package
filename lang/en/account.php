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
                'set_on' => 'Set on :date. Needed for two-step verification; a code by mail works without it too.',
                'none' => 'Not set. You log in with a code by mail; that is fine.',
                'change' => 'Change',
                'add' => 'Set',
                'saved' => [
                    'set' => 'Your password is set and other devices are logged out. A mail is on its way to :email.',
                    'changed' => 'Your password is changed and other devices are logged out. A mail is on its way to :email.',
                ],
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
        'confirm_note' => 'Changing your password first asks whether it is you, when your login is older than :minutes minutes.',
        'confirm' => [
            'label' => 'Quick check',
            'heading' => 'Confirm it is you',
            'why' => [
                'none' => 'Your login is older than :minutes minutes.',
                'wachtwoord' => [
                    'change' => 'Your login is older than :minutes minutes and you want to change your password.',
                    'set' => 'Your login is older than :minutes minutes and you want to set a password.',
                ],
            ],
            'how' => [
                'password' => 'We do not do that just like that: type your password.',
                'password_two_factor' => 'We do not do that just like that: type your password and the code from your app.',
                'send' => 'You have no password, so we send a code to your mail.',
            ],
            'password' => 'Your password',
            'two_factor' => 'Code from your app',
            'two_factor_hint' => 'Because two-step verification is on. No app at hand? A recovery code works too.',
            'code' => 'Code from your mail',
            'sent' => 'We sent a code to :email. It works for :minutes minutes.',
            'submit' => 'Confirm',
            'by_mail' => 'Rather a code by mail',
            'send' => 'Send the code',
            'resend' => 'Send a new code',
            'cancel' => 'Cancel',
            'foot' => 'After this you do not need to do it again for :minutes minutes.',
            'errors' => [
                'password_required' => 'Fill in your password.',
                'password_wrong' => 'This password is not right.',
                'two_factor_required' => 'Fill in the code from your app, or a recovery code.',
                'two_factor_wrong' => 'This code is not right. Type the code your app shows now, or a recovery code.',
                'code_required' => 'Fill in the code from your mail.',
                'code_wrong' => 'This code is not right or no longer works. Send a new code if it does not work out.',
            ],
        ],
        'password' => [
            'change' => 'Change password',
            'set' => 'Set password',
            'intro' => 'A password is handy when you want to log in without your mail, and it is needed for two-step verification. A code by mail always keeps working.',
            'field' => 'New password',
            'requirements_label' => 'Requirements for your password',
            'requirements' => [
                'minimum_length' => 'At least :min characters',
                'not_name_or_email' => 'Not your name or email address',
                'not_breached' => 'Not in a known data breach',
            ],
            'met' => 'met',
            'missed' => 'not met',
            'no_rules' => 'No other rules: no required digits or symbols. Long and unique is what counts.',
            'devices' => 'Other devices are logged out; this device stays logged in.',
            'cancel' => 'Cancel',
            'errors' => [
                'required' => 'Fill in a password.',
                'minimum_length' => 'Your password is too short: at least :min characters.',
                'maximum_length' => 'Your password is too long. Choose one of at most 72 plain characters; letters with accents and emoji count double or more.',
                'not_name_or_email' => 'Your password may not be your name or email address.',
                'not_breached' => 'This password is in a known data breach. Choose something used nowhere else; a sentence of a few words works well.',
            ],
        ],
    ],
];
