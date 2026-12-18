<?php

declare(strict_types=1);

return [
    'menu' => [
        'label' => 'Accountmenu van :name',
        'title' => 'Account',
        'account' => 'Je account',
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
    'page' => [
        'title' => 'Je account',
        'eyebrow' => 'Je account',
        'intro' => 'Hoe je inlogt en hoe het CMS er voor jou uitziet. Je rollen op :site: :roles; die regelt de beheerder.',
        'name' => [
            'heading' => 'Naam',
            'caption' => 'zo noemt het CMS je, bijvoorbeeld bij versies en als schrijver van een bericht',
            'label' => 'Naam',
            'save' => 'Opslaan',
            'unsaved' => 'Niet opgeslagen',
            'saved' => 'Opgeslagen',
            'errors' => [
                'required' => 'Vul je naam in.',
                'long' => 'Je naam is te lang: hoogstens :max tekens.',
            ],
        ],
        'email' => [
            'heading' => 'E-mailadres',
            'caption' => 'hier komen je inlogcodes en mails over je account',
        ],
        'login' => [
            'heading' => 'Inloggen',
            'caption' => 'een code per mail werkt altijd; dit is erbij',
            'password' => [
                'label' => 'Wachtwoord',
                'set' => 'Ingesteld. Nodig voor tweestapsverificatie; een code per mail werkt ook zonder.',
                'none' => 'Niet ingesteld. Je logt in met een code per mail; dat is prima.',
            ],
            'two_factor' => [
                'label' => 'Tweestapsverificatie',
                'on_pill' => 'Aan',
                'off_pill' => 'Uit',
                'since' => '{1} Aan sinds :date · :left van :total herstelcode over. Alleen bij inloggen met je wachtwoord.|[2,*] Aan sinds :date · :left van :total herstelcodes over. Alleen bij inloggen met je wachtwoord.',
                'off' => 'Uit. Met tweestapsverificatie vraagt het CMS bij inloggen met je wachtwoord ook een code uit je app.',
                'no_password' => 'Niet mogelijk zonder wachtwoord: een code per mail is al een tweede stap.',
            ],
            'passkeys' => [
                'label' => 'Passkeys',
                'soon' => 'Binnenkort',
                'text' => 'Inloggen met je vingerafdruk of gezicht, zonder code of wachtwoord. Zodra het kan, staat het hier.',
            ],
        ],
        'theme' => [
            'caption' => 'geldt voor je account, op elk apparaat',
            'hint' => 'Systeem volgt je computer of telefoon. Je kunt het ook wisselen in het menu onder je naam.',
        ],
    ],
];
