<?php

declare(strict_types=1);

return [
    // Why a redirect is refused, under the field it is about (design 17.6).
    'refused' => [
        'page' => ':path is a page of your site. A redirect would make that page unreachable. Hide or delete the page first, or choose another address.',
        'redirect' => ':path already sends visitors on to :to. Edit that redirect, or choose another address.',
        'too_long' => 'This address is too long: an address holds at most :max characters.',
        'same' => 'From and to are the same address. A redirect to itself goes round in circles; choose another destination.',
        'loop' => 'This makes a loop. :to already sends visitors on to :from; sending :from back to :to bounces visitors back and forth. Choose a destination that sends nobody on.',
        'target' => 'A redirect sends visitors on to a page or an address, not to an email address, a phone number or an anchor.',
        'page_gone' => 'That page no longer exists. Choose another destination.',
        'past' => 'This day has passed. Choose today or later, or leave the date empty.',
    ],
];
