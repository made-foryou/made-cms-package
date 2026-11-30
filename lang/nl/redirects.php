<?php

declare(strict_types=1);

return [
    // Why a redirect is refused, under the field it is about (design 17.6).
    'refused' => [
        'page' => ':path is een pagina van je site. Een redirect zou die pagina onbereikbaar maken. Verberg of verwijder eerst de pagina, of kies een ander adres.',
        'redirect' => ':path stuurt al door naar :to. Bewerk die redirect, of kies een ander adres.',
        'too_long' => 'Dit adres is te lang: een adres heeft hooguit :max tekens.',
        'same' => 'Van en naar zijn hetzelfde adres. Een redirect naar zichzelf blijft rondjes draaien; kies een andere bestemming.',
        'loop' => 'Dit maakt een lus. :to stuurt al door naar :from; :from terugsturen naar :to laat bezoekers heen en weer stuiteren. Kies een bestemming die nergens heen doorstuurt.',
        'target' => 'Een redirect stuurt door naar een pagina of een adres, niet naar een e-mailadres, een telefoonnummer of een anker.',
        'page_gone' => 'Die pagina bestaat niet meer. Kies een andere bestemming.',
        'past' => 'Deze dag is al voorbij. Kies vandaag of later, of laat de datum leeg.',
    ],
];
