<?php

declare(strict_types=1);

return [
    // The news screen: every article of the site in one list.
    'index' => [
        'intro' => 'Alle berichten van je site, het nieuwste bovenaan. Wat je publiceert, staat vanzelf op :path. De tekst schrijf je op de site zelf; hier maak je berichten aan en zie je hoe ze ervoor staan.',
        'intro_no_page' => 'Alle berichten van je site, het nieuwste bovenaan. De tekst schrijf je op de site zelf; hier zie je hoe je berichten ervoor staan.',
        'on_site' => 'Nieuws op de site',
        'on_site_label' => 'Nieuws op de site, :path, opent in een nieuw tabblad',
        'new' => 'Nieuw bericht',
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
            // The reasons that differ from those of the pages screen (pages.index.state.reasons).
            'reasons' => [
                'image_without_alt' => 'foto’s in de tekst zonder alt-tekst',
                'article_photo_without_alt' => 'foto zonder alt-tekst',
            ],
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
    // Nieuw bericht (design 5.1–5.5): the title and the address, then what visitors see in the list, then Klaar.
    'new' => [
        'title' => 'Nieuw bericht',
        'step' => 'Stap :current van :total',
        'name' => [
            'heading' => 'Hoe heet het bericht?',
            'intro' => 'De titel staat boven het bericht, in de lijst en in Google. Het adres maken we ervan.',
            'label' => 'Titel',
            'placeholder' => 'Bijvoorbeeld: Open dag op zondag 28 september',
            'address' => 'Adres wordt',
            'adjust' => 'Zelf aanpassen',
            'slug' => 'Laatste stuk van het adres',
            'slug_hint' => 'Kleine letters, cijfers en streepjes. Leeg laten maakt het van de titel.',
        ],
        'listing' => [
            'heading' => 'Wat zien bezoekers in de lijst?',
            'intro' => 'Een foto en één of twee zinnen voor de lijst met berichten op :path. Beide mogen leeg blijven.',
            'sketch' => 'Zo ongeveer staat het bericht in de lijst op :path. Hoe de lijst er precies uitziet, bepaalt de site.',
            'sketch_date' => 'Verschijnt bij publicatie',
            'sketch_no_summary' => 'Zonder samenvatting toont de lijst het begin van de tekst.',
            'summary' => 'Samenvatting',
            'summary_placeholder' => 'Eén of twee zinnen: waar gaat het bericht over?',
            'count' => ':count van :limit tekens.',
            'count_empty' => 'Leeg: de lijst toont dan het begin van de tekst.',
            'count_long' => ':count van :limit tekens. Dat is te lang: maak hem korter.',
        ],
        // The photo field (Http\Cms\PhotoField): the photo of the article in the list of the site.
        'photo' => [
            'label' => 'Foto',
            'hint' => '',
            'empty' => 'Sleep een foto hierheen, of kies er een. Liggend werkt het best.',
            'meta' => ':meta · uit map :folder',
            'alt' => 'Alt: :alt',
            'no_alt' => 'Alt: ontbreekt',
            'decorative' => 'Alt: decoratief',
            'pick' => 'Kies uit Media',
            'upload' => 'Upload een foto',
            'crop' => 'Bijsnijden',
            'remove' => 'Foto weghalen',
            'cancel' => 'Annuleren',
            'notices' => [
                'unusable_title' => 'Deze foto kan niet bij het bericht.',
                'alt_title' => 'Alt-tekst ontbreekt.',
                'alt' => 'Vul die in Media in, dan geldt hij overal.',
                'alt_crop' => 'Vul die in bij Bijsnijden, dan geldt hij overal.',
                'alt_alt_texts' => 'Vul die in bij Alt-teksten, dan geldt hij overal.',
                'alt_link' => 'Alt-tekst invullen',
                'failed_title' => 'Deze foto kan niet bij het bericht.',
                'failed' => '',
            ],
        ],
        'next' => 'Verder',
        'back' => 'Terug',
        'cancel' => 'Toch niet',
        'submit' => 'Bericht aanmaken',
        'draft' => 'Je maakt een concept. Bezoekers zien nog niets.',
        'waiting' => 'Je kunt het bericht aanmaken zodra de upload klaar is.',
    ],
    // Klaar: once, right after the steps.
    'created' => [
        'eyebrow' => 'Aangemaakt',
        'heading' => 'Je bericht staat klaar, nog zonder tekst en nog niet zichtbaar.',
        'text' => '“:title” staat als concept op :path. Bezoekers zien het pas als je het publiceert of inplant.',
        'missing' => [
            'photo' => 'Nog geen foto.',
            'summary' => 'Nog geen samenvatting.',
            'both' => 'Nog geen foto en geen samenvatting.',
            'photo_text' => 'In de lijst staat straks een leeg vlak waar de foto hoort. Je kiest een foto bij het bericht, onder In de lijst.',
            'summary_text' => 'De lijst toont straks het begin van je tekst. Schrijven kan bij het bericht, onder In de lijst.',
            'both_text' => 'In de lijst staat straks een leeg vlak waar de foto hoort, met het begin van je tekst eronder. Je vult ze aan bij het bericht, onder In de lijst.',
        ],
        'tip' => [
            'heading' => 'Wat nu het handigst is',
            'text' => 'Open het bericht op de site en vul het met stroken: tekst, foto’s en knoppen. Druk op Publiceren als het goed is. Liever op een later moment online? Kies dan Inplannen.',
            'with_strips' => 'Open het bericht op de site: het begint al met :strips. Schrijf je tekst en druk op Publiceren als het goed is. Liever op een later moment online? Kies dan Inplannen.',
        ],
        'and' => ' en ',
        'write' => 'Nu schrijven op de site',
        'open' => 'Naar het bericht',
        'later' => 'Later',
    ],
    // The screen of one article: only the words that differ from the screen of a page (pages.show), through CardWords.
    'show' => [
        'basics' => [
            'caption' => 'wat het bericht is en waar het staat',
            'unsaved' => 'Niet opgeslagen',
            'saved' => 'Opgeslagen',
        ],
        'title' => [
            'label' => 'Titel',
            'hint' => 'Staat boven het bericht, in de lijst en in Google.',
        ],
        'slug' => [
            'hint' => 'Het laatste stuk van het adres. Leeg laten maakt het van de titel.',
            'hint_published' => 'Het laatste stuk van het adres. Verander je dit, dan stuurt het oude adres vanzelf door.',
        ],
        'author' => [
            'label' => 'Schrijver',
            'hint' => 'Wie het bericht schreef. Standaard degene die het aanmaakte.',
            'choose' => 'Kies een schrijver',
            'no_access' => ':name (opent Nieuws niet meer)',
        ],
        'listing' => [
            'heading' => 'In de lijst',
            'caption' => 'zo staat het op :path',
            'planned' => 'Verschijnt op :date',
            'unsaved' => 'Niet opgeslagen',
            'saved' => 'Opgeslagen',
            'waiting' => 'Je kunt opslaan zodra de upload klaar is.',
        ],
        'author_shown' => [
            'label' => 'Schrijver tonen bij het bericht',
            'hint' => 'Staat dit aan, dan zien bezoekers de naam bij het bericht.',
        ],
        'attention' => [
            'heading' => 'Hoe het ervoor staat',
            'empty' => 'Niets vraagt aandacht. Het staat er goed voor.',
            'reasons' => [
                'publication_failed' => [
                    'meta' => 'Een strook hield het tegen; het concept staat nog klaar.',
                ],
                'publication_overdue' => [
                    'action' => 'Bekijk het bij Nieuws',
                ],
                'image_without_alt' => [
                    'title' => '{1} Foto in de tekst zonder alt-tekst|[2,*] :count foto’s in de tekst zonder alt-tekst',
                    'short' => '{1} foto in de tekst zonder alt-tekst|[2,*] :count foto’s in de tekst zonder alt-tekst',
                    'unnamed' => 'Een foto in dit bericht',
                ],
                'many_h1' => [
                    'meta' => 'In :names. Eén per bericht is genoeg; maak de andere een H2.',
                ],
                'empty' => [
                    'action' => 'Vul het op de site',
                ],
                'article_photo_missing' => [
                    'title' => 'Nog geen foto',
                    'meta' => 'De lijst met berichten en het bericht zelf tonen er een.',
                    'action' => 'Kies er een hieronder',
                    'short' => 'nog geen foto',
                ],
                'article_photo_without_alt' => [
                    'title' => 'Foto zonder alt-tekst',
                    'meta' => 'De foto van het bericht. Google en een schermlezer weten niet wat erop staat.',
                    'action' => 'Vul in bij Media',
                    'action_alt_texts' => 'Vul in bij Alt-teksten',
                    'action_list' => 'Bekijk de foto hieronder',
                    'short' => 'foto zonder alt-tekst',
                ],
                'article_summary_missing' => [
                    'title' => 'Nog geen samenvatting',
                    'meta' => 'De lijst op de site toont dan het begin van de tekst.',
                    'action' => 'Schrijf er een hieronder',
                    'short' => 'samenvatting leeg',
                ],
                'unpublished_changes' => [
                    'title' => 'Wijzigingen in concept',
                    'meta' => 'Bezoekers zien nog de vorige versie, tot je publiceert.',
                    'action' => 'Bekijk en publiceer op de site',
                    'short' => 'wijzigingen in concept',
                ],
            ],
        ],
        'strips' => [
            'heading' => 'Wat erin staat',
            'intro' => 'De titel, de schrijver en de foto pas je hier aan, niet op de site.',
            'empty' => 'Er staan nog geen stroken in. Die voeg je toe op de site zelf.',
            'hint' => 'Teksten, foto’s en knoppen in het bericht pas je aan op de site zelf; daar zie je direct wat het doet. Stroken toevoegen of verwijderen kan ook daar.',
        ],
        'meta' => [
            'heading' => 'Hoe Google het ziet',
            'preview' => 'Zo toont Google het bericht, ongeveer',
            'preview_empty' => 'Google kiest nu zelf een stukje tekst van het bericht, omdat de omschrijving leeg is.',
            'description' => [
                'placeholder' => 'Twee zinnen over dit bericht, met de woorden waarop mensen zoeken.',
            ],
            'indexable' => [
                'label' => 'Mag Google het tonen',
                'hint' => 'Uit betekent noindex: het bericht blijft bereikbaar, maar verdwijnt uit de zoekresultaten.',
            ],
        ],
        'share' => [
            'source_link' => 'Hoe Google het ziet',
            'noindex' => 'Delen werkt ook als Google dit bericht niet toont. De schakelaar bij Hoe Google het ziet gaat alleen over zoekresultaten.',
            'notices' => [
                'default' => 'Dit bericht gebruikt de standaardafbeelding van de site. Kies een eigen afbeelding om dat te veranderen.',
                'none' => 'Dit bericht heeft geen afbeelding en de site heeft geen standaardafbeelding. In een gedeelde link staan dan alleen de titel en de omschrijving, zonder plaatje. Kies een afbeelding om dat te veranderen.',
                'failed' => 'De afbeelding van dit bericht is niet veranderd.',
            ],
        ],
        'summary' => [
            'attention_hint' => 'Staan bovenaan onder “Hoe het ervoor staat”.',
            'empty_hint' => 'Vul het op de site en publiceer het.',
            'facts' => 'Over het bericht',
            'line' => [
                'live' => 'Live sinds :date.',
                'live_unknown' => 'Live.',
                'planned' => 'Verschijnt :moment.',
                'draft' => 'Concept: nog niet op de site.',
            ],
            'state' => 'Status',
            'dated' => 'Verschenen',
            'appears' => 'Verschijnt',
            'not_chosen' => 'nog niet gekozen',
            'unknown' => 'onbekend',
            'author' => [
                'label' => 'Schrijver',
                'hidden' => ':name (niet getoond)',
                'none' => 'niemand',
            ],
            'photo' => [
                'label' => 'Foto',
                'with_alt' => 'ja, met alt-tekst',
                'without_alt' => 'ja, zonder alt-tekst',
                'none' => 'nog geen',
            ],
            'note' => 'Velden sla je per kaart op en gelden meteen. De tekst van het bericht bewerk je op de site; die gaat pas live met “Publiceren”.',
        ],
    ],
    'errors' => [
        'title_required' => 'Geef het bericht eerst een titel. Aanpassen kan later altijd nog.',
        'title_long' => 'Houd de titel korter dan 120 tekens.',
        'slug_invalid' => 'Een adres bestaat uit kleine letters, cijfers en streepjes, zoals open-dag.',
        'slug_long' => 'Houd het adres op hooguit 120 tekens. Een letter als ß of щ telt daarin als meer tekens.',
        'path_taken' => 'Dat adres heeft al een andere pagina of een ander bericht.',
        'path_taken_free' => 'Dat adres heeft al een andere pagina of een ander bericht. We vulden een vrij adres in: maak het bericht zo aan, of pas het aan.',
        'path_long' => 'Het hele adres wordt dan langer dan 255 tekens. Kies een korter adres.',
        'photo_invalid' => 'Kies een foto uit Media.',
        'photo_gone' => 'Deze foto staat niet meer in Media. Kies een andere.',
        'photo_kind' => 'Dit bestand is geen afbeelding. Kies een foto.',
        'photo_svg' => 'Een svg kan niet bij een bericht: apps tonen hem niet bij een gedeelde link. Kies een foto, bijvoorbeeld jpg, png of webp.',
        'summary_long' => 'Houd de samenvatting op hooguit :limit tekens, zoveel als Google van een omschrijving toont.',
        'title_empty' => 'Geef het bericht een titel.',
        'path_taken_proposed' => 'Dat adres heeft al een andere pagina of een ander bericht. We vulden een vrij adres in: sla het zo op, of pas het aan.',
        'author_invalid' => 'Kies een schrijver uit de lijst.',
    ],
];
