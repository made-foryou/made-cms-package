<?php

declare(strict_types=1);

return [
    // The news screen: every article of the site in one list.
    'index' => [
        'intro' => 'Alle berichten van je site, het nieuwste bovenaan. Wat je publiceert, staat vanzelf op :path. De tekst schrijf je op de site zelf; hier zie je hoe je berichten ervoor staan.',
        'intro_no_page' => 'Alle berichten van je site, het nieuwste bovenaan. De tekst schrijf je op de site zelf; hier zie je hoe je berichten ervoor staan.',
        'on_site' => 'Nieuws op de site',
        'on_site_label' => 'Nieuws op de site, :path, opent in een nieuw tabblad',
        'heading' => 'Alle berichten',
        'search' => 'Zoek een bericht',
        'search_placeholder' => 'Zoek op titel of adres',
        'empty' => 'Er zijn nog geen berichten.',
        'edit_label' => ':title bewerken op de site',
        'when' => 'Verschenen of gewijzigd:',
        'more' => 'Meer tonen',
        'shown' => ':shown van :total getoond',
        // The cards above the list.
        'state' => [
            'label' => 'Stand van zaken',
            'live' => '{1} bericht live|[0,*] berichten live',
            'live_last' => 'het laatste op :day',
            'live_none' => 'nog niets gepubliceerd',
            'planned' => 'ingepland',
            'planned_next' => 'verschijnt :moment',
            'planned_none' => 'niets ingepland',
            'changes' => 'met wijzigingen in concept',
            'changes_never' => '{1} 1 nog nooit gepubliceerd|[0,*] :count nog nooit gepubliceerd',
            'changes_live' => '{1} 1 live met wijzigingen|[0,*] :count live met wijzigingen',
            'changes_none' => 'alles is gepubliceerd',
            'attention' => '{1} vraagt aandacht|[0,*] vragen aandacht',
            'attention_none' => 'niets vraagt aandacht',
        ],
    ],
    // The word of the pill of an article (ArticleState), also the options of the list Status.
    'state' => [
        'live' => 'Live',
        'planned' => 'Ingepland',
        'draft' => 'Concept',
    ],
    'groups' => [
        'upcoming' => 'Nog niet op de site',
        'upcoming_hint' => 'Wat klaarstaat en waar je aan werkt. Bezoekers zien dit nog niet.',
        'upcoming_empty' => 'Alles staat op de site.',
        'live' => 'Op de site',
        'live_hint' => 'Het nieuwste bovenaan, zoals op :path.',
        'live_hint_no_page' => 'Het nieuwste bovenaan.',
        'live_empty' => 'Nog geen bericht op de site.',
        'found' => 'Gevonden',
        'found_hint' => 'Eerst wat nog niet op de site staat, dan het nieuwste bovenaan.',
        'articles' => '{1} bericht|[0,*] berichten',
    ],
    // The search and the filters; the words they share with the pages screen are in pages.filters.
    'filters' => [
        'lists' => [
            'status' => 'Status',
        ],
        'notes' => [
            'status' => 'Concept: nog nooit gepubliceerd.',
        ],
        'count' => '{1} :found van 1 bericht|[0,*] :found van :total berichten',
        // Only for a screen reader, without a search.
        'all' => '{1} 1 bericht|[0,*] Alle :total berichten',
        'none' => 'Geen berichten met deze filters.',
        'none_hint' => 'Er is geen bericht waar alles tegelijk voor geldt. Haal een filter weg, of begin opnieuw.',
    ],
    // What a row says of an article that is not on the site, or whose changes are planned.
    'notes' => [
        'planned' => 'verschijnt :moment',
        'changes_planned' => 'wijzigingen verschijnen :moment',
    ],
    // Before a page lists the articles.
    'setup' => [
        'heading' => 'Eerst een pagina voor je nieuws',
        'text' => 'Je berichten staan op de site onder één pagina, zoals /nieuws. Die pagina heeft de soort :type. Maak hem nu, of geef een pagina die er al is die soort bij De basis.',
        'create' => 'Nieuwe pagina',
        'pages' => 'Naar Pagina’s',
    ],
];
