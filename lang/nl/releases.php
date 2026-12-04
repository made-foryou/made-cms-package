<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Wat is er nieuw
|--------------------------------------------------------------------------
|
| Per versie wat MADE de redacteuren vertelt, in hun eigen woorden: de dag
| van de release (gelijk aan CHANGELOG.md), een titel en één alinea, de
| aankondiging op Start en de halve zin in de bewerkbalk, en wat er nieuw,
| verbeterd en opgelost is. Een item van Nieuw mag het scherm noemen waar
| het staat (de waarde van een Screen). Items en regels hebben een eigen
| sleutel, zodat een gepubliceerde kopie ze niet door elkaar haalt.
|
*/

return [
    '0.3.0' => [
        'date' => '2026-12-03',
        'title' => 'Je ziet zelf wat er nieuw is',
        'lead' => 'Vanaf nu vertelt het CMS je na elke update wat er veranderd is, in gewone taal. En rechtsboven staat je eigen accountmenu, met een thema dat bij je past.',
        'announcement' => 'Je ziet voortaan zelf wat er nieuw is, en je hebt een eigen accountmenu.',
        'bar' => 'Onder meer je eigen accountmenu en een donker thema',
        'new' => [
            'whats-new' => [
                'title' => 'Wat is er nieuw',
                'text' => 'Na elke update zie je één keer wat er veranderd is, op Start, bovenaan elk scherm en in de bewerkbalk. Daarna vind je het altijd terug onder het menu.',
            ],
            'account-menu' => [
                'title' => 'Accountmenu',
                'text' => 'Rechtsboven op elk scherm en in de bewerkbalk op je site staan je naam, je rollen, Wat is er nieuw en Uitloggen.',
            ],
            'theme' => [
                'title' => 'Licht of donker',
                'text' => 'Kies in het accountmenu Systeem, Licht of Donker. Je keuze geldt voor je account, op elk apparaat.',
            ],
        ],
        'improved' => [
            'update-mail' => 'Ben je eigenaar van de site, dan krijg je na een update met iets nieuws een mail, ook als je niet inlogt. Tot nu toe stuurde MADE die met de hand.',
        ],
        'fixed' => [],
    ],

    '0.2.0' => [
        'date' => '2026-12-02',
        'title' => 'Je site wordt beter gevonden',
        'lead' => 'Deze versie draait om vindbaarheid. Het CMS doet het zware werk zelf: het houdt bij welke adressen bezoekers nog proberen, controleert elke nacht je links en maakt de sitemap bij elke publicatie opnieuw.',
        'announcement' => 'Vier nieuwe werklijsten voor je vindbaarheid: titels en omschrijvingen, alt-teksten, redirects en de sitemap.',
        'bar' => 'Onder meer het Meta-overzicht, alt-teksten en redirects',
        'new' => [
            'meta-tags' => [
                'title' => 'Meta-overzicht',
                'text' => 'Al je pagina’s op een rij, met hun titel en omschrijving zoals Google ze toont. Je loopt ze één voor één langs en krijgt een voorstel uit de tekst van de pagina.',
                'screen' => 'meta-tags',
            ],
            'alt-texts' => [
                'title' => 'Alt-teksten',
                'text' => 'Elke afbeelding zonder goede omschrijving, de meest gebruikte eerst. Is een plaatje alleen versiering, dan vink je het aan als decoratief.',
                'screen' => 'alt-texts',
            ],
            'redirects' => [
                'title' => 'Redirects',
                'text' => 'Het CMS ziet welke adressen bezoekers nog proberen die niet meer bestaan, en stelt voor waar ze heen moeten. Doorsturen kost één klik.',
                'screen' => 'redirects',
            ],
            'sitemap' => [
                'title' => 'Sitemap',
                'text' => 'Per pagina zie je of hij in de sitemap staat, en zo niet, waarom niet. Je stelt ook zelf in welke delen van je site Google overslaat.',
                'screen' => 'sitemap',
            ],
            'links' => [
                'title' => 'Links van en naar een pagina',
                'text' => 'Elke nacht loopt het CMS alle links op je site na. Werkt er een niet meer, dan vraagt die pagina om aandacht. Op het scherm van een pagina zie je welke links erop staan en wat ernaar verwijst.',
                'screen' => 'pages',
            ],
        ],
        'improved' => [
            'moved-page' => 'Geef je een gepubliceerde pagina een nieuwe naam of verplaats je hem, dan stuurt het oude adres bezoekers vanzelf door.',
            'removed-page' => 'Haal je een pagina weg, dan vraagt het CMS waar de bezoekers heen moeten.',
            'link-follows-page' => 'Een link naar een pagina volgt die pagina, ook als het adres verandert.',
            'new-tab' => 'Een link naar een andere site opent voortaan in een nieuw tabblad.',
            'google-seen' => 'Onder “Staat in de sitemap” zie je wanneer Google de pagina voor het laatst bekeek.',
            'strip-catalogue' => 'Bij een nieuwe strook staan de soorten per categorie, zodat je sneller vindt wat je zoekt.',
        ],
        'fixed' => [],
    ],

    '0.1.0' => [
        'date' => '2026-11-27',
        'title' => 'De eerste versie',
        'lead' => 'Inloggen vanaf je eigen site en bewerken op de pagina zelf.',
        'announcement' => 'Made CMS staat op je site: je bewerkt je pagina’s waar je ze ziet.',
        'bar' => 'Onder meer bewerken op de pagina zelf',
        'new' => [
            'edit-on-site' => [
                'title' => 'Bewerken op je eigen site',
                'text' => 'Log in vanaf je site: de pagina waar je bent, wordt bewerkbaar. Wat je aanpast, zie je meteen op de pagina.',
            ],
            'pages' => [
                'title' => 'Pagina’s',
                'text' => 'Maak pagina’s aan, zet ze in de volgorde van het menu, verberg ze of publiceer ze op een moment dat jij kiest. Elke publicatie is een versie die je kunt terugzetten.',
                'screen' => 'pages',
            ],
            'media' => [
                'title' => 'Media',
                'text' => 'Een bibliotheek met mappen, bijsnijden, alt-teksten en nieuwe versies van een bestand.',
                'screen' => 'media',
            ],
            'google' => [
                'title' => 'Hoe Google en een gedeelde link je pagina tonen',
                'text' => 'Per pagina de titel en omschrijving in Google, en de afbeelding die je ziet als iemand de link deelt.',
            ],
        ],
        'improved' => [],
        'fixed' => [],
    ],
];
