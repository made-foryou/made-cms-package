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
];
