<?php

declare(strict_types=1);

return [
    'editor' => [
        'name' => 'Name',
        'roles' => 'Roles (pick one or more, separated by commas)',
        'invalid_role' => ':role is not an existing role. Choose from: :roles.',
        'no_role' => 'An account needs at least one role.',
        'password' => 'Password (leave empty to only log in with a login code)',
        'invalid_email' => ':email is not a valid e-mail address.',
        'exists' => 'An account for :email already exists.',
        'created' => 'Account for :email created.',
    ],
    'prune' => [
        'pruned' => '{0} No pages removed for good.|{1} 1 page removed for good.|[2,*] :count pages removed for good.',
        'versions' => '{0} No older versions removed.|{1} 1 older version removed.|[2,*] :count older versions removed.',
        'address_hits' => '{0} No old counts of addresses removed.|{1} 1 old count of an address removed.|[2,*] :count old counts of addresses removed.',
        'not_found_paths' => '{0} No dead doors removed.|{1} 1 dead door no one tried any more removed.|[2,*] :count dead doors no one tried any more removed.',
    ],
    'version' => [
        'running' => 'Made CMS :version runs here since :moment.',
        'none' => 'No version with notes: there is nothing to note.',
    ],
    'publish' => [
        'published' => '{0} No planned pages published.|{1} 1 planned page published.|[2,*] :count planned pages published.',
        'refused' => '{0} No planned publications stopped.|{1} 1 planned publication stopped by a strip: that page asks for attention.|[2,*] :count planned publications stopped by a strip: those pages ask for attention.',
    ],
    'links' => [
        'rebuilt' => 'Went over the links of :pages: :converted, :places.',
        'pages' => '{0} no pages|{1} 1 page|[2,*] :count pages',
        'converted' => '{0} no pages converted|{1} 1 page converted|[2,*] :count pages converted',
        'places' => '{0} no links|{1} 1 place with a link|[2,*] :count places with a link',
    ],
    'links_check' => [
        'checked' => ':addresses checked. Works: :works · Broken: :broken · Cannot check: :cannot_check · Failed once: :failing.',
        'addresses' => '{1} 1 address|[2,*] :count addresses',
        'nothing' => 'No addresses checked: the site links to no address.',
    ],
    'media_usage' => [
        'rebuilt' => 'Rebuilt the usage of media from :pages: :places.',
        'pages' => '{0} no pages|{1} 1 page|[2,*] :count pages',
        'places' => '{0} no files in use|{1} 1 place with a file|[2,*] :count places with a file',
    ],
    'media_svgs' => [
        'passed' => ':checked; the check takes them all.',
        'refused' => ':checked; the check refuses :refused of them. Replace or delete them in Media.',
        'count' => '{0} Checked no svgs|{1} Checked 1 svg|[2,*] Checked :count svgs',
        'missing' => ':name (#:id): the file is not on the media disk.',
        'svg_encoding' => ':name (#:id): is not in UTF-8.',
        'svg_unsafe' => ':name (#:id): holds code the site does not allow.',
        'unreadable' => ':name (#:id): is no svg that can be read.',
    ],
    'media_thumbnails' => [
        'made' => ':made; :had.',
        'count' => '{0} Made no thumbnails|{1} Made 1 thumbnail|[2,*] Made :count thumbnails',
        'had' => '{0} no photo had one already|{1} 1 photo had one already|[2,*] :count photos had one already',
        'missing' => 'No thumbnail for :name (#:id): the file is not on the media disk.',
        'unreadable' => 'No thumbnail for :name (#:id): the file is no photo that can be read.',
    ],
    'media_variants' => [
        'made' => ':made; :had.',
        'count' => '{0} Made no sizes|{1} Made the sizes of 1 photo|[2,*] Made the sizes of :count photos',
        'had' => '{0} no photo had them already|{1} 1 photo had them already|[2,*] :count photos had them already',
        'missing' => 'No sizes for :name (#:id): the file is not on the media disk.',
        'unreadable' => 'No sizes for :name (#:id): the file is no photo that can be read.',
    ],
    'sitemap' => [
        'built' => ':address: :addresses, :errors.',
        'unchanged' => ':address did not change: :addresses, :errors.',
        'addresses' => '{0} no addresses|{1} 1 address|[2,*] :count addresses',
        'errors' => '{0} no errors|{1} 1 error|[2,*] :count errors',
        'no_routes' => 'No sitemap built: the routes of the site have no Route::madeCms() yet.',
    ],
];
