<?php

declare(strict_types=1);

return [
    // Why a visitor does not reach the destination of a link (LinkProblem, LinkStanding), for the attention point of a
    // page, the screen Redirects and the screen Links. :target is the address, or the name of the page.
    'problems' => [
        'not_found' => ':target bestaat niet meer',
        'removed' => ':target is weggehaald',
        'server_error' => ':target geeft een serverfout',
        'dns' => 'het domein van :target bestaat niet meer',
        'timeout' => ':target antwoordt niet',
        'connection' => ':target weigert de verbinding',
        'tls' => ':target heeft een ongeldig certificaat',
        'redirects' => ':target stuurt eindeloos door',
        'refused' => ':target laat de controle niet toe',
        'blocked' => ':target ligt op een eigen netwerk en wordt niet gecontroleerd',
        'in_bin' => 'de pagina :target ligt in de prullenbak',
        'gone' => 'de pagina is weg',
        'file_gone' => 'het bestand is weg',
        'strip_hidden' => 'de strook op :target staat verborgen',
        'strip_gone' => 'de strook op :target is weg',
        'broken' => ':target werkt niet',
    ],
];
