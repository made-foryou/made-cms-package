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
    '0.7.0' => [
        'date' => '2026-12-19',
        'title' => 'Je links op orde en je account in eigen hand',
        'lead' => 'Waar een link heen gaat, kies je voortaan in één venster, ook in een tekst, en gebroken links herstel je op het nieuwe scherm Links. En je regelt je eigen account: je naam, je e-mailadres, je wachtwoord, tweestapsverificatie en passkeys.',
        'announcement' => 'Elke link kies je nu in één venster, en je account regel je voortaan zelf.',
        'bar' => 'Onder meer de linkkiezer, het scherm Links en Je account',
        'new' => [
            'link-picker' => [
                'title' => 'Linkkiezer',
                'text' => 'Bij een link kies je in één venster waar hij heen gaat: een pagina, een bericht, een adres op een andere site, een e-mailadres of een telefoonnummer. Dat werkt ook voor een link in een tekst. Krijgt een pagina een ander adres, dan gaan je links mee.',
            ],
            'files' => [
                'title' => 'Linken naar een bestand',
                'text' => 'Kies in de linkkiezer Bestand uit Media om naar een document te linken, zoals een folder of een reglement. Vervang je het bestand in Media, dan wijst de link naar de nieuwe versie.',
            ],
            'anchors' => [
                'title' => 'Naar een plek op een pagina',
                'text' => 'Ondersteunt je site het, dan link je ook naar een strook op een pagina, zoals het contactformulier. De link volgt de strook, ook als je hem verplaatst.',
            ],
            'links' => [
                'title' => 'Scherm Links',
                'text' => 'Alle links van je site op één scherm, per bestemming en per pagina. Je ziet welke links niet meer werken, en met Vervang stuur je alle plekken tegelijk naar een nieuwe bestemming.',
                'screen' => 'links',
            ],
            'account' => [
                'title' => 'Je account',
                'text' => 'Onder je naam rechtsboven open je Je account. Daar wijzig je je naam en je e-mailadres, stel je een wachtwoord in en zet je tweestapsverificatie aan of uit. Na elke wijziging krijg je een mail, zodat je het merkt als iemand anders het deed.',
            ],
            'passkeys' => [
                'title' => 'Inloggen met een passkey',
                'text' => 'Voeg op Je account een passkey toe. Daarna log je in met Touch ID, Face ID of je wachtwoordmanager, zonder code en zonder wachtwoord.',
            ],
        ],
        'improved' => [
            'new-tab' => 'Een link in een tekst naar een andere site opent nu in een nieuw tabblad, net als een losse link. Per link zet je dat uit.',
            'dead-doors' => 'Bij Redirects staan alleen nog de adressen waar mensen of Google op stuiten. Adressen die alleen bots proberen, staan ingeklapt onder de lijst.',
            'speed' => 'Pagina’s en Nieuws laden sneller op een site met veel pagina’s en berichten.',
            'continue' => 'Log je in op de loginpagina, dan staan bij Verder waar je was de pagina’s en berichten die jij het laatst wijzigde.',
            'examples' => 'Een blok op Start dat nog geen gegevens van je site toont, heeft het label Voorbeeld.',
        ],
        'fixed' => [
            'card-header' => 'Opent een scherm bij een kaart, na het opslaan of via een link, dan staat die kaart nu helemaal onder de bovenbalk, niet meer half erachter.',
            'dark-notice' => 'Een melding in een kaart, zoals Opgeslagen bij Redirects, heeft in het donkere thema weer een zichtbare rand.',
        ],
    ],

    '0.6.0' => [
        'date' => '2026-12-14',
        'title' => 'Je schrijft je eigen nieuws',
        'lead' => 'Heeft je site nieuws of een blog, dan schrijf, plan en publiceer je je berichten voortaan zelf in het CMS. Elk bericht krijgt een foto, een samenvatting en een categorie, en Google ziet het als artikel, met de datum erbij.',
        'announcement' => 'Heeft je site nieuws of een blog, dan schrijf en publiceer je je berichten nu zelf in het CMS.',
        'bar' => 'Onder meer nieuwsberichten schrijven, inplannen en uitlichten',
        'new' => [
            'articles' => [
                'title' => 'Berichten schrijven',
                'text' => 'Een bericht maak je in twee stappen: eerst de titel en de categorie, dan een foto en een samenvatting voor de lijst op je site. De tekst schrijf je op de site zelf, net als bij een pagina. Daarna publiceer je het meteen of plan je het in, en je haalt het van de site als dat nodig is.',
                'screen' => 'news',
            ],
            'featured' => [
                'title' => 'Uitlichten',
                'text' => 'Met de ster in de rij van een bericht zet je het bovenaan het nieuws op je site, boven nieuwere berichten. Zo blijft een belangrijk bericht in beeld.',
                'screen' => 'news',
            ],
            'categories' => [
                'title' => 'Categorieën',
                'text' => 'Geef een bericht een categorie, zoals Jeugd of Clubnieuws. Je vindt je berichten dan per categorie terug, en je site kan het nieuws per categorie tonen. Bij Categorieën voeg je ze toe, hernoem je ze en zet je ze in volgorde.',
                'screen' => 'news',
            ],
        ],
        'improved' => [
            'overviews' => 'Het Meta-overzicht, de Sitemap, Alt-teksten en Media tonen ook je berichten, met de naam van je nieuws ervoor. In het Meta-overzicht kies je of je pagina’s of berichten afwerkt.',
            'free-address' => 'Is het adres van een nieuwe pagina al bezet, dan stelt het CMS een vrij adres voor, zoals jeugd-2.',
        ],
        'fixed' => [
            'restore' => 'Lukt het terugzetten van een verwijderde pagina niet, dan staat de reden nu bij Verwijderde pagina’s, met de naam van de pagina. Eerst stond hij bovenaan het scherm, buiten beeld.',
            'svg' => 'Een svg die niet in UTF-8 staat, kon een script verbergen voor de controle bij het uploaden. Het CMS weigert zo’n svg nu. Sla hem op als UTF-8 en upload hem opnieuw.',
        ],
    ],

    '0.5.0' => [
        'date' => '2026-12-06',
        'title' => 'Overzicht, ook bij veel pagina’s',
        'lead' => 'Het scherm Pagina’s is klaar voor een grote site. De lijst klapt in, elk menu van je site krijgt een eigen blok, en met tags en filters vind je snel de pagina die je zoekt.',
        'announcement' => 'Op het scherm Pagina’s vind je nu snel elke pagina terug, ook op een grote site.',
        'bar' => 'Onder meer tags en filters op het scherm Pagina’s',
        'new' => [
            'tags' => [
                'title' => 'Tags',
                'text' => 'Geef een pagina labels, zoals Actie of Nakijken, in haar rij of in De basis. Tags zie je alleen in het CMS, niet op je site. Op het scherm Tags hernoem je een tag, voeg je twee tags samen of haal je er een weg.',
                'screen' => 'pages',
            ],
            'filters' => [
                'title' => 'Filters',
                'text' => 'Combineer filters op status, menu, soort en tags, zoals alle pagina’s met de tag Actie die in geen menu staan. Je ziet ze meteen in één lijst. Het adres onthoudt je filters, dus je kunt een gefilterde lijst delen.',
                'screen' => 'pages',
            ],
            'menus' => [
                'title' => 'Meerdere menu’s',
                'text' => 'Heeft je site naast het hoofdmenu andere menu’s, zoals een footermenu, dan krijgt elk menu een eigen blok op het scherm Pagina’s. Daar zet je een pagina in een menu en kies je de volgorde. Een pagina kan in meer menu’s staan.',
                'screen' => 'pages',
            ],
        ],
        'improved' => [
            'collapse' => 'Een pagina met pagina’s eronder klap je in en uit, of je klapt alles tegelijk in. Een site met 20 pagina’s of meer begint ingeklapt, en je browser onthoudt wat je koos.',
            'compact-rows' => 'De rijen op het scherm Pagina’s zijn compacter, zodat je meer pagina’s tegelijk ziet. Klik op de naam van een pagina voor haar overzicht.',
            'search-tags' => 'Het zoekveld op het scherm Pagina’s vindt een pagina ook op haar tags.',
        ],
        'fixed' => [],
    ],

    '0.4.0' => [
        'date' => '2026-12-05',
        'title' => 'Meer ruimte bij het bewerken',
        'lead' => 'Een lange tekst bewerk je voortaan in een groot venster, en het zijpaneel kan meer: tussenkoppen, tabellen, getallen en bedragen, en velden die alleen verschijnen als ze bij je keuze horen. En de bovenbalk en het menu blijven staan als je scrolt.',
        'announcement' => 'Een lange tekst bewerk je nu in een groot venster, en het zijpaneel kan meer.',
        'bar' => 'Onder meer een groot venster voor lange teksten en tabellen',
        'new' => [
            'expand' => [
                'title' => 'Vergroten',
                'text' => 'Klik bij een lange of opgemaakte tekst op Vergroten naast de naam van het veld. Je bewerkt de tekst dan in een groot venster in plaats van in het smalle zijpaneel.',
            ],
            'tables' => [
                'title' => 'Tabellen',
                'text' => 'Laat een tekst op je site tabellen toe, dan voeg je er een in met Tabel en voeg je rijen en kolommen toe of haal je ze weg. Een tabel die je uit Excel of Word plakt, blijft een tabel.',
            ],
            'subheadings' => [
                'title' => 'Tussenkoppen',
                'text' => 'Laat een tekst op je site tussenkoppen toe, dan kies je met de eerste knop van de werkbalk of je een alinea, een tussenkop of een kleine tussenkop schrijft. Een kop die je uit Word of Google Docs plakt, blijft een tussenkop.',
            ],
            'heading-style' => [
                'title' => 'Opmaak van een kop',
                'text' => 'Heeft een kop op je site meer dan één opmaak, dan kies je in het zijpaneel met Opmaak hoe hij eruitziet. Het niveau van de kop, voor Google en schermlezers, blijft zoals het is.',
            ],
            'numbers' => [
                'title' => 'Getallen en bedragen',
                'text' => 'Vraagt een veld om een getal of een bedrag, dan neemt het zijpaneel alleen een geldig getal aan, met de eenheid ernaast, zoals € of per jaar.',
            ],
            'variants' => [
                'title' => 'Velden die bij je keuze horen',
                'text' => 'Heeft een strook varianten, zoals één, twee of drie kolommen, dan toont het zijpaneel alleen de velden van de variant die je kiest.',
            ],
        ],
        'improved' => [
            'sticky-header' => 'De bovenbalk en het menu blijven staan als je door een scherm scrolt. Is het menu langer dan je scherm, dan scrolt het los van de rest.',
            'whats-new-folded' => 'Op de pagina Wat is er nieuw staat alleen de versie open waarmee je nu werkt. Een eerdere versie klap je zelf uit.',
            'rich-text-toolbar' => 'In de werkbalk van een opgemaakte tekst heet Lijst nu Opsomming, met Genummerde lijst ernaast. Cursief heet voortaan Nadruk: je site bepaalt hoe nadruk eruitziet.',
        ],
        'fixed' => [],
    ],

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
