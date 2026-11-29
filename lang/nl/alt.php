<?php

declare(strict_types=1);

// The screen Alt-teksten (design 9.2, 17.4, 17.5, 17.14).
return [
    'intro' => [
        'lead' => 'Een alt-tekst zegt wat er op een afbeelding staat voor wie hem niet ziet: bezoekers met een schermlezer, en Google.',
        'missing' => '{1} Eén afbeelding heeft er nog geen.|[2,*] :count afbeeldingen hebben er nog geen.',
        'file_name' => '{1} Eén afbeelding heeft alleen zijn bestandsnaam.|[2,*] :count afbeeldingen hebben alleen hun bestandsnaam.',
        'work' => 'Je loopt ze hier één voor één af; wat je invult geldt overal waar de afbeelding staat.',
        'finished' => '{1} De afbeelding heeft er een, of is bewust gemarkeerd als decoratief. Er is niets te doen.|[2,*] Alle :count afbeeldingen hebben er een, of zijn bewust gemarkeerd als decoratief. Er is niets te doen.',
        'none' => 'Er staan nog geen afbeeldingen in Media. Upload je er een, dan vragen we de alt-tekst meteen.',
    ],
    'filters_label' => 'Welke afbeeldingen je afloopt',
    'filters' => [
        'missing' => ':count zonder alt-tekst',
        'file_name' => ':count met alleen de bestandsnaam',
        'described' => ':count met alt-tekst',
        'decorative' => ':count decoratief',
        'all' => '{1} 1 afbeelding|[2,*] Alle :count afbeeldingen',
    ],
    'progress' => [
        'place' => 'Afbeelding :position van :total',
        'done' => ':done van :total gedaan',
        'single' => 'Buiten deze ronde',
    ],
    'image' => [
        'places' => 'Staat op',
        'around' => 'Tekst eromheen',
        'orphan' => [
            'title' => 'Geen enkele pagina.',
            'folder' => 'Hij staat in Media, in de map :folder, maar wordt nergens gebruikt.',
            'no_folder' => 'Hij staat in Media, maar wordt nergens gebruikt.',
            'text' => 'Er is dus ook geen tekst eromheen om uit te putten. Een alt-tekst is pas nodig zodra hij ergens komt te staan; je kunt hem nu alvast beschrijven, of overslaan.',
            'media' => 'Bekijk in Media',
            'media_hint' => 'Daar kun je hem ook weghalen als hij niet meer nodig is.',
        ],
    ],
    'panel' => [
        'heading' => 'Wat staat hierop?',
        'alt' => 'Alt-tekst',
        'placeholder' => 'Beschrijf wat je ziet, alsof je het aan de telefoon vertelt. Begin niet met ‘afbeelding van’.',
        'count' => ':count / :limit',
        'meter' => [
            'empty' => 'Nog leeg.',
            'fits' => ':count van de :limit tekens.',
            'long' => ':count tekens: lang. Een schermlezer leest hem helemaal voor; houd het bij :limit.',
            'too_long' => ':count tekens: te lang. Een alt-tekst mag hoogstens :max tekens zijn.',
            'decorative' => 'Decoratief: schermlezers slaan hem over.',
        ],
        'suggestion' => [
            'file_name' => 'Voorstel uit de bestandsnaam',
            'use' => 'Gebruik dit voorstel',
            'thin' => ':count tekens — mager; zeg liever wie er staat en wat er gebeurt.',
            'fits' => ':count tekens — past.',
        ],
        'none' => 'Geen voorstel: de bestandsnaam (:name) zegt niets over wat erop staat. Kijk naar de foto en de tekst eromheen, en schrijf op wat je iemand aan de telefoon zou vertellen.',
        'decorative' => 'Deze afbeelding is decoratief',
        'decorative_hint' => 'Een sfeerbeeld of patroon zonder informatie. Schermlezers slaan hem dan over; dat is net zo goed als een beschrijving.',
        'save_next' => 'Opslaan en volgende',
        'save' => 'Opslaan',
        'skip' => 'Overslaan',
        'saved' => 'De alt-tekst van :name staat live.',
        'saved_decorative' => 'Afbeelding :name staat nu als decoratief op de site.',
        'saved_missing' => 'Afbeelding :name heeft nu geen alt-tekst.',
        'note' => [
            'none' => 'Geldt zodra hij ergens op de site staat.',
            'one' => 'Geldt op :page, de enige plek waar hij staat.',
            'many' => '{2} Geldt op beide pagina’s waar hij staat.|[3,*] Geldt op alle :count pagina’s waar hij staat.',
        ],
    ],
    'next' => [
        'heading' => 'Hierna',
        'left' => '{1} Nog 1, op de meeste pagina’s eerst|[2,*] Nog :count, op de meeste pagina’s eerst',
        'orphans' => '; afbeeldingen die nergens staan als laatste',
        'nowhere' => 'nergens',
    ],
    'finished' => [
        'badge' => 'Alles in orde',
        'heading' => 'Elke afbeelding is beschreven, of bewust overgeslagen.',
        'described' => '{0} Geen afbeelding heeft een alt-tekst|{1} 1 afbeelding heeft een alt-tekst|[2,*] :count afbeeldingen hebben een alt-tekst',
        'decorative' => '{0} geen enkele is decoratief.|{1} 1 is decoratief.|[2,*] :count zijn decoratief.',
        'hint' => 'Upload je een nieuwe foto, dan vragen we de alt-tekst meteen; vergeet je hem, dan staat hij hier weer bovenaan.',
        'media' => 'Naar Media',
    ],
    'review' => [
        'heading' => 'Wil je er een nakijken?',
        'text' => '{1} De laatste, met zijn alt-tekst|[2,*] De laatste :count, met hun alt-tekst',
        'decorative' => 'Decoratief — schermlezers slaan hem over',
        'edit' => 'Aanpassen',
        'edit_label' => ':name aanpassen',
    ],
];
