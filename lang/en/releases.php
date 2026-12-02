<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| What's new
|--------------------------------------------------------------------------
|
| Per version what MADE tells the editors, in their own words: the day of
| the release (the same as in CHANGELOG.md), a title and one paragraph, the
| announcement on Start and the half sentence in the edit bar, and what is
| new, improved and fixed. An item of New may name the screen where it is
| (the value of a Screen). Items and lines have a key of their own, so a
| published copy never mixes them up.
|
*/

return [
    '0.2.0' => [
        'date' => '2026-12-02',
        'title' => 'Your site is easier to find',
        'lead' => 'This version is about being found. The CMS does the heavy lifting itself: it keeps track of the addresses visitors still try, checks your links every night and builds the sitemap again on every publication.',
        'announcement' => 'Four new work lists for being found: titles and descriptions, alt texts, redirects and the sitemap.',
        'bar' => 'Among other things the meta overview, alt texts and redirects',
        'new' => [
            'meta-tags' => [
                'title' => 'Meta overview',
                'text' => 'All your pages in a row, with their title and description as Google shows them. You go through them one by one and get a proposal from the text of the page.',
                'screen' => 'meta-tags',
            ],
            'alt-texts' => [
                'title' => 'Alt texts',
                'text' => 'Every image without a good description, the most used first. Is an image only decoration, tick it as decorative.',
                'screen' => 'alt-texts',
            ],
            'redirects' => [
                'title' => 'Redirects',
                'text' => 'The CMS sees which addresses visitors still try that no longer exist, and proposes where they should go. Forwarding takes one click.',
                'screen' => 'redirects',
            ],
            'sitemap' => [
                'title' => 'Sitemap',
                'text' => 'For every page you see whether it is in the sitemap, and if not, why not. You also choose which parts of your site Google skips.',
                'screen' => 'sitemap',
            ],
            'links' => [
                'title' => 'Links from and to a page',
                'text' => 'Every night the CMS checks every link on your site. When one no longer works, its page asks for attention. The screen of a page shows the links on it and what points to it.',
                'screen' => 'pages',
            ],
        ],
        'improved' => [
            'moved-page' => 'Rename or move a published page, and its old address sends visitors on by itself.',
            'removed-page' => 'Remove a page, and the CMS asks where its visitors should go.',
            'link-follows-page' => 'A link to a page follows that page, also when its address changes.',
            'new-tab' => 'A link to another site now opens in a new tab.',
            'google-seen' => 'Below “In the sitemap” you see when Google last looked at the page.',
            'strip-catalogue' => 'When you add a strip, the kinds are grouped by category, so you find what you need sooner.',
        ],
        'fixed' => [],
    ],

    '0.1.0' => [
        'date' => '2026-11-27',
        'title' => 'The first version',
        'lead' => 'Logging in from your own site and editing on the page itself.',
        'announcement' => 'Made CMS is on your site: you edit your pages where you see them.',
        'bar' => 'Among other things editing on the page itself',
        'new' => [
            'edit-on-site' => [
                'title' => 'Editing on your own site',
                'text' => 'Log in from your site: the page you are on becomes editable. What you change, you see on the page at once.',
            ],
            'pages' => [
                'title' => 'Pages',
                'text' => 'Create pages, put them in the order of the menu, hide them or publish them at a moment you choose. Every publication is a version you can put back.',
                'screen' => 'pages',
            ],
            'media' => [
                'title' => 'Media',
                'text' => 'A library with folders, cropping, alt texts and new versions of a file.',
                'screen' => 'media',
            ],
            'google' => [
                'title' => 'How Google and a shared link show your page',
                'text' => 'Per page the title and description in Google, and the image people see when someone shares the link.',
            ],
        ],
        'improved' => [],
        'fixed' => [],
    ],
];
