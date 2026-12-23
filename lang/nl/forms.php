<?php

declare(strict_types=1);

return [
    // What a visitor reads right under a field whose answer does not fit; it never names the field.
    'answers' => [
        'empty' => 'Vul dit veld in.',
        'nothing_selected' => 'Maak een keuze.',
        'nothing_chosen' => 'Kies een van de mogelijkheden.',
        'not_ticked' => 'Zet het vinkje om verder te gaan.',
        'too_long' => 'Gebruik hoogstens :max tekens.',
        'postcode_invalid' => 'Vul een postcode in, zoals 1234 AB.',
        'url_invalid' => 'Vul een webadres in, zoals https://example.org.',
        'email_invalid' => 'Vul een geldig e-mailadres in, zoals naam@example.org.',
        'emails_differ' => 'De twee e-mailadressen zijn niet gelijk.',
        'phone_invalid' => 'Vul een telefoonnummer in, met alleen cijfers, spaties of een plus.',
        'dutch_phone_invalid' => 'Vul een Nederlands telefoonnummer in, zoals 06 12345678.',
        'not_a_number' => 'Vul een getal in.',
        'not_whole' => 'Vul een heel getal in.',
        'thousands_separator' => 'Vul het getal in zonder punt, zoals 1000.',
        'out_of_range' => [
            'between' => 'Vul een getal in van :min tot en met :max.',
            'from' => 'Vul een getal in van :min of hoger.',
            'until' => 'Vul een getal in van :max of lager.',
        ],
        'date_invalid' => 'Vul een geldige datum in.',
        'too_early' => [
            'today' => 'Kies vandaag of een latere dag.',
            'tomorrow' => 'Kies morgen of een latere dag.',
            'week' => 'Kies een dag over een week of later.',
        ],
        'too_late' => [
            'today' => 'Kies vandaag of een eerdere dag.',
            'month' => 'Kies een dag binnen een maand.',
            'year' => 'Kies een dag binnen een jaar.',
        ],
        'other_missing' => 'Vul in wat je bedoelt bij Anders.',
        'too_few_chosen' => 'Kies er minstens :min.',
        'too_many_chosen' => 'Kies er hoogstens :max.',
        // The sign before the decimals of a number in a sentence.
        'decimal' => ',',
    ],
    // How an answer reads in the mail of a submission, where the kind of the field needs a word.
    'answer_texts' => [
        'yes' => 'Ja',
        'no' => 'Nee',
        'other' => 'Anders: :answer',
    ],
    // The kind of a field, as an editor reads it.
    'kinds' => [
        'short_text' => 'Korte tekst',
        'long_text' => 'Lange tekst',
        'email' => 'E-mailadres',
        'phone' => 'Telefoonnummer',
        'number' => 'Getal',
        'date' => 'Datum',
        'choice' => 'Eén keuze',
        'choices' => 'Meer keuzes',
        'select' => 'Keuzelijst',
        'checkbox' => 'Vinkje',
    ],
    // What an editor begins a new form with (design Formulieren 9.1). Visitors read the labels of the fields.
    'starts' => [
        'question' => [
            'name' => 'Een vraag of bericht',
            'text' => 'Voor contact en losse vragen.',
            'fields' => [
                'name' => 'Naam',
                'email' => 'E-mailadres',
                'message' => 'Bericht',
            ],
        ],
        'application' => [
            'name' => 'Een aanmelding of aanvraag',
            'text' => 'Om iets aan te vragen of mee te doen.',
            'fields' => [
                'name' => 'Naam',
                'email' => 'E-mailadres',
                'phone' => 'Telefoonnummer',
                'remark' => 'Opmerking',
            ],
        ],
    ],

    // The form on the site, as a visitor reads it.
    'visitor' => [
        'optional' => '(niet verplicht)',
        'again' => ':label, nog een keer',
        'other' => 'Anders, namelijk',
        'select' => 'Maak een keuze',
        'link' => '(lees meer)',
        'counter' => [
            // Without a script; with one the text below, which puts the number of characters in :count.
            'limit' => 'Hoogstens :max tekens.',
            'text' => ':count van :max tekens',
        ],
        'submit' => 'Versturen',
        'thanks' => 'Bedankt! Je formulier is verstuurd.',
        'refused' => 'Niet alles is goed ingevuld. Kijk de velden na.',
        'closed' => 'Dit formulier is gesloten.',
        // Above what the visitor filled in, as text.
        'just_closed' => 'Dit formulier is net gesloten. Wat je invulde, is niet verstuurd:',
        'just_closed_empty' => 'Dit formulier is net gesloten. Er is niets verstuurd.',
        'expired' => 'Deze pagina stond te lang open. Verstuur het formulier nog een keer.',
        'throttled' => '{1} Dit formulier is net te vaak verstuurd. Probeer het over 1 minuut nog een keer.|[2,*] Dit formulier is net te vaak verstuurd. Probeer het over :count minuten nog een keer.',
    ],

    // The screen Formulieren in the CMS (design Formulieren 1.1).
    'screen' => [
        'title' => 'Formulieren',
        'intro' => 'Wat bezoekers via je site insturen, en wat er daarna mee gebeurt.',
        'list' => 'Alle formulieren',
        'empty' => [
            'heading' => 'Nog geen formulieren',
            'what' => 'Met een formulier sturen bezoekers je iets via je site, zoals een vraag of een aanmelding.',
            'who' => 'Een formulier zet de bouwer van je site klaar; daarna zie je hier hoe het ervoor staat.',
        ],
        'cards' => [
            'label' => 'Stand van zaken',
            'open' => '{1} formulier open|[0,*] formulieren open',
            'all_open' => 'niets gesloten of in concept',
            'closed' => ':count gesloten',
            'drafts' => '{1} 1 concept|[2,*] :count concepten',
            'received' => '{1} inzending in :month|[0,*] inzendingen in :month',
            'received_by' => '{0} nog niets binnengekomen|{1} van 1 formulier|[2,*] van :count formulieren',
            'attention' => '{1} vraagt aandacht|[0,*] vragen aandacht',
            'no_attention' => 'geen mail wacht',
            'reasons' => [
                'held' => 'mail wacht',
                'no_address' => 'mailt naar niemand',
            ],
        ],
        'groups' => [
            'noun' => '{1} formulier|[0,*] formulieren',
            'none_open' => 'Er staat geen formulier open.',
            'open' => [
                'name' => 'Open',
                'hint' => 'Bezoekers kunnen deze nu invullen. Wat het laatst iets binnenkreeg, staat bovenaan.',
            ],
            'rest' => [
                'name' => 'Gesloten of concept',
                'hint' => 'Deze nemen nu niets aan.',
            ],
        ],
        'states' => [
            'open' => 'Open',
            'closed' => 'Gesloten',
            'draft' => 'Concept',
        ],
        'fields' => '{0} geen velden|{1} 1 veld|[2,*] :count velden',
        'from_code' => 'uit de code van je site',
        'made_by' => 'gemaakt door :name op :date',
        'made_on' => 'gemaakt op :date',
        'closed_since' => 'gesloten sinds :date',
        'received' => '{0} Nog geen inzendingen|{1} 1 inzending|[2,*] :count inzendingen',
        'last' => 'laatste :date',
        'steps' => [
            'then' => 'Daarna',
            'mail' => 'Mail naar :address',
            'confirmation' => 'Bevestiging naar de inzender',
        ],
        'held' => [
            'waiting' => '{1} 1 inzending wacht op verzending.|[2,*] :count inzendingen wachten op verzending.',
            'last_attempt' => 'De laatste poging was :moment.',
            'not_tried' => 'Er is nog niet geprobeerd te mailen.',
            'tries_again' => 'Het CMS probeert het vanzelf opnieuw.',
            'scheduler_stopped' => 'De planner van je site draait niet, dus vanzelf gaat het niet opnieuw. Vraag de bouwer van je site om ernaar te kijken.',
            'reasons' => [
                'no_address' => 'Er was geen adres om naar te mailen.',
                'no_connection' => 'De mailserver was niet te bereiken.',
                'refused' => 'De mailserver weigerde de mail.',
                'other' => 'Het mailen mislukte.',
            ],
        ],
        'no_recipient' => [
            'heading' => 'Dit formulier mailt naar niemand.',
            'text' => 'Het heeft geen eigen adres en er is geen standaardadres. Wat nu binnenkomt, blijft wachten.',
            'held' => 'Zonder adres kan het CMS ze niet sturen.',
        ],
        'resend' => 'Opnieuw sturen',
        'resend_label' => 'De wachtende inzendingen van :form opnieuw sturen',
        'done' => [
            'sent' => '{1} 1 inzending verstuurd.|[2,*] :count inzendingen verstuurd.',
            'failed' => 'Versturen lukte niet.',
            'rest_failed' => 'De rest lukte niet.',
            'busy' => 'Het CMS is al bezig met versturen. Kijk over een paar minuten nog eens.',
            'nothing' => 'Er was niets meer om te versturen.',
        ],
        'mail_stays' => [
            'heading' => 'Je site verstuurt geen mail.',
            'text' => 'Wat bezoekers insturen, komt bij niemand aan en blijft ook niet bewaard. Vraag de bouwer van je site om de mail in te stellen.',
        ],
        'default_address' => 'Een formulier zonder eigen adres mailt naar :address.',
        'default_address_none' => 'Er is geen standaardadres ingesteld: een formulier kan alleen open met een eigen adres.',
    ],
];
