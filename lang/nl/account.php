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
                'set_on' => 'Ingesteld op :date. Nodig voor tweestapsverificatie; een code per mail werkt ook zonder.',
                'none' => 'Niet ingesteld. Je logt in met een code per mail; dat is prima.',
                'change' => 'Wijzigen',
                'add' => 'Instellen',
                'saved' => [
                    'set' => 'Je wachtwoord is ingesteld en andere apparaten zijn uitgelogd. Er is een mail onderweg naar :email.',
                    'changed' => 'Je wachtwoord is gewijzigd en andere apparaten zijn uitgelogd. Er is een mail onderweg naar :email.',
                ],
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
        'confirm_note' => 'Je wachtwoord wijzigen vraagt eerst of jij het bent, als je login ouder is dan :minutes minuten.',
        'confirm' => [
            'label' => 'Even checken',
            'heading' => 'Bevestig dat jij het bent',
            'why' => [
                'none' => 'Je login is ouder dan :minutes minuten.',
                'wachtwoord' => [
                    'change' => 'Je login is ouder dan :minutes minuten en je wilt je wachtwoord wijzigen.',
                    'set' => 'Je login is ouder dan :minutes minuten en je wilt een wachtwoord instellen.',
                ],
            ],
            'how' => [
                'password' => 'Dat doen we niet zomaar: typ je wachtwoord.',
                'password_two_factor' => 'Dat doen we niet zomaar: typ je wachtwoord en de code uit je app.',
                'send' => 'Je hebt geen wachtwoord, dus we sturen een code naar je mail.',
            ],
            'password' => 'Je wachtwoord',
            'two_factor' => 'Code uit je app',
            'two_factor_hint' => 'Omdat tweestapsverificatie aan staat. Geen app bij de hand? Een herstelcode werkt ook.',
            'code' => 'Code uit je mail',
            'sent' => 'We hebben een code gestuurd naar :email. Werkt :minutes minuten.',
            'submit' => 'Bevestigen',
            'by_mail' => 'Liever een code per mail',
            'send' => 'Stuur de code',
            'resend' => 'Stuur een nieuwe code',
            'cancel' => 'Annuleren',
            'foot' => 'Daarna hoef je dit :minutes minuten niet opnieuw te doen.',
            'errors' => [
                'password_required' => 'Vul je wachtwoord in.',
                'password_wrong' => 'Dit wachtwoord klopt niet.',
                'two_factor_required' => 'Vul de code uit je app in, of een herstelcode.',
                'two_factor_wrong' => 'Deze code klopt niet. Typ de code die je app nu toont, of een herstelcode.',
                'code_required' => 'Vul de code uit je mail in.',
                'code_wrong' => 'Deze code klopt niet of werkt niet meer. Stuur een nieuwe code als het niet lukt.',
            ],
        ],
        'password' => [
            'change' => 'Wachtwoord wijzigen',
            'set' => 'Wachtwoord instellen',
            'intro' => 'Een wachtwoord is handig als je zonder je mail wilt inloggen, en het is nodig voor tweestapsverificatie. Een code per mail blijft altijd werken.',
            'field' => 'Nieuw wachtwoord',
            'requirements_label' => 'Eisen aan je wachtwoord',
            'requirements' => [
                'minimum_length' => 'Minstens :min tekens',
                'not_name_or_email' => 'Niet je naam of e-mailadres',
                'not_breached' => 'Niet in een bekend datalek',
            ],
            'met' => 'gehaald',
            'missed' => 'niet gehaald',
            'no_rules' => 'Verder geen regels: geen verplichte cijfers of tekens. Lang en uniek is wat telt.',
            'devices' => 'Andere apparaten worden uitgelogd; dit apparaat blijft ingelogd.',
            'cancel' => 'Annuleren',
            'errors' => [
                'required' => 'Vul een wachtwoord in.',
                'minimum_length' => 'Je wachtwoord is te kort: minstens :min tekens.',
                'maximum_length' => 'Je wachtwoord is te lang. Kies er een van hoogstens 72 gewone tekens; letters met accenten en emoji tellen dubbel of meer.',
                'not_name_or_email' => 'Je wachtwoord mag niet je naam of e-mailadres zijn.',
                'not_breached' => 'Dit wachtwoord staat in een bekend datalek. Kies iets wat nergens anders gebruikt is; een zin van een paar woorden werkt goed.',
            ],
        ],
    ],
];
