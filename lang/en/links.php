<?php

declare(strict_types=1);

return [
    // Why a visitor does not reach the destination of a link (LinkProblem, LinkStanding), for the attention point of a
    // page, the screen Redirects and the screen Links. :target is the address, or the name of the page.
    'problems' => [
        'not_found' => ':target no longer exists',
        'removed' => ':target was removed',
        'server_error' => ':target gives a server error',
        'dns' => 'the domain of :target no longer exists',
        'timeout' => ':target does not answer',
        'connection' => ':target refuses the connection',
        'tls' => ':target has an invalid certificate',
        'redirects' => ':target redirects without end',
        'refused' => ':target does not allow the check',
        'blocked' => ':target is on a private network and is not checked',
        'in_bin' => 'the page :target is in the bin',
        'gone' => 'the page is gone',
        'file_gone' => 'the file is gone',
        'strip_hidden' => 'the strip on :target is hidden',
        'strip_gone' => 'the strip on :target is gone',
        'broken' => ':target does not work',
    ],
];
