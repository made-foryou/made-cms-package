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
    '0.7.0' => [
        'date' => '2026-12-19',
        'title' => 'Your links in order and your account in your own hands',
        'lead' => 'You now choose where a link goes in one window, also in a text, and you repair broken links on the new Links screen. And you manage your own account: your name, your email address, your password, two-step verification and passkeys.',
        'announcement' => 'You now choose every link in one window, and you manage your account yourself.',
        'bar' => 'Among other things the link picker, the Links screen and Your account',
        'new' => [
            'link-picker' => [
                'title' => 'Link picker',
                'text' => 'For a link you choose in one window where it goes: a page, an article, an address on another site, an email address or a phone number. That works for a link in a text too. When a page gets another address, your links move along.',
            ],
            'files' => [
                'title' => 'Linking to a file',
                'text' => 'Choose File from Media in the link picker to link to a document, such as a leaflet or a set of rules. When you replace the file in Media, the link points to the new version.',
            ],
            'anchors' => [
                'title' => 'To a place on a page',
                'text' => 'When your site supports it, you also link to a strip on a page, such as the contact form. The link follows the strip, also when you move it.',
            ],
            'links' => [
                'title' => 'Links screen',
                'text' => 'Every link of your site on one screen, per destination and per page. You see which links no longer work, and with Replace you send every place to a new destination at once.',
                'screen' => 'links',
            ],
            'account' => [
                'title' => 'Your account',
                'text' => 'Under your name at the top right you open Your account. There you change your name and your email address, set a password and turn two-step verification on or off. After every change you get a mail, so you notice when someone else did it.',
            ],
            'passkeys' => [
                'title' => 'Logging in with a passkey',
                'text' => 'Add a passkey on Your account. Then you log in with Touch ID, Face ID or your password manager, without a code and without a password.',
            ],
        ],
        'improved' => [
            'new-tab' => 'A link in a text to another site now opens in a new tab, as a separate link does. You turn that off per link.',
            'dead-doors' => 'Redirects only shows the addresses people or Google run into. Addresses only bots try are folded below the list.',
            'speed' => 'Pages and News load faster on a site with many pages and articles.',
            'continue' => 'When you log in on the login page, Pick up where you left off shows the pages and articles you changed last.',
            'examples' => 'A block on Start that shows no data of your site yet carries the label Example.',
        ],
        'fixed' => [
            'card-header' => 'When a screen opens at a card, after saving or through a link, that card now stands fully below the top bar, no longer half behind it.',
            'dark-notice' => 'A notice in a card, such as Saved on Redirects, has a visible line around it again in the dark theme.',
        ],
    ],

    '0.6.0' => [
        'date' => '2026-12-14',
        'title' => 'You write your own news',
        'lead' => 'When your site has news or a blog, you now write, plan and publish your articles yourself in the CMS. Every article gets a photo, a summary and a category, and Google sees it as an article, with its date.',
        'announcement' => 'When your site has news or a blog, you now write and publish your articles yourself in the CMS.',
        'bar' => 'Among other things writing, planning and featuring news articles',
        'new' => [
            'articles' => [
                'title' => 'Writing articles',
                'text' => 'You make an article in two steps: first the title and the category, then a photo and a summary for the list on your site. You write the text on the site itself, as you do for a page. Then you publish it at once or plan it, and you take it off the site when needed.',
                'screen' => 'news',
            ],
            'featured' => [
                'title' => 'Featured',
                'text' => 'With the star in the row of an article you put it at the top of the news on your site, above newer articles. So an important article stays in sight.',
                'screen' => 'news',
            ],
            'categories' => [
                'title' => 'Categories',
                'text' => 'Give an article a category, such as Youth or Club news. You then find your articles per category, and your site can show the news per category. In Categories you add them, rename them and put them in order.',
                'screen' => 'news',
            ],
        ],
        'improved' => [
            'overviews' => 'The Meta overview, the Sitemap, Alt texts and Media show your articles too, with the name of your news before them. In the Meta overview you choose whether you work through pages or articles.',
            'free-address' => 'When the address of a new page is taken, the CMS proposes a free one, such as youth-2.',
        ],
        'fixed' => [
            'restore' => 'When a deleted page cannot be restored, the reason now shows at Deleted pages, with the name of the page. Before, it stood at the top of the screen, out of sight.',
            'svg' => 'An svg that is not in UTF-8 could hide a script from the check on upload. The CMS now refuses such an svg. Save it as UTF-8 and upload it again.',
        ],
    ],

    '0.5.0' => [
        'date' => '2026-12-06',
        'title' => 'Overview, even with many pages',
        'lead' => 'The screen Pages is ready for a large site. The list collapses, every menu of your site gets a block of its own, and with tags and filters you quickly find the page you look for.',
        'announcement' => 'On the screen Pages you now quickly find every page, even on a large site.',
        'bar' => 'Among other things tags and filters on the screen Pages',
        'new' => [
            'tags' => [
                'title' => 'Tags',
                'text' => 'Give a page labels, such as Action or Check, in its row or in The basics. You only see tags in the CMS, not on your site. On the screen Tags you rename a tag, merge two tags or remove one.',
                'screen' => 'pages',
            ],
            'filters' => [
                'title' => 'Filters',
                'text' => 'Combine filters on status, menu, kind and tags, such as every page with the tag Action that is in no menu. You see them at once in one list. The address remembers your filters, so you can share a filtered list.',
                'screen' => 'pages',
            ],
            'menus' => [
                'title' => 'More than one menu',
                'text' => 'When your site has other menus next to the main menu, such as a footer menu, every menu gets a block of its own on the screen Pages. There you put a page in a menu and choose the order. A page can be in more than one menu.',
                'screen' => 'pages',
            ],
        ],
        'improved' => [
            'collapse' => 'You collapse and expand a page with pages under it, or collapse everything at once. A site of 20 pages or more starts collapsed, and your browser remembers what you chose.',
            'compact-rows' => 'The rows on the screen Pages are more compact, so you see more pages at once. Click the name of a page for its overview.',
            'search-tags' => 'The search field on the screen Pages also finds a page by its tags.',
        ],
        'fixed' => [],
    ],

    '0.4.0' => [
        'date' => '2026-12-05',
        'title' => 'More room to edit',
        'lead' => 'From now on you edit a long text in a large window, and the side panel can do more: sub-headings, tables, numbers and amounts, and fields that only appear when they belong to your choice. And the header and the menu stay in place while you scroll.',
        'announcement' => 'You now edit a long text in a large window, and the side panel can do more.',
        'bar' => 'Among other things a large window for long texts, and tables',
        'new' => [
            'expand' => [
                'title' => 'Enlarge',
                'text' => 'Click Enlarge beside the name of a long or formatted text. You then edit the text in a large window instead of in the narrow side panel.',
            ],
            'tables' => [
                'title' => 'Tables',
                'text' => 'When a text on your site allows tables, you insert one with Table and add or remove rows and columns. A table you paste from Excel or Word stays a table.',
            ],
            'subheadings' => [
                'title' => 'Sub-headings',
                'text' => 'When a text on your site allows sub-headings, you choose with the first button of the toolbar whether you write a paragraph, a sub-heading or a small sub-heading. A heading you paste from Word or Google Docs stays a sub-heading.',
            ],
            'heading-style' => [
                'title' => 'Style of a heading',
                'text' => 'When a heading on your site has more than one style, you choose in the side panel with Style how it looks. The level of the heading, for Google and screen readers, stays as it is.',
            ],
            'numbers' => [
                'title' => 'Numbers and amounts',
                'text' => 'When a field asks for a number or an amount, the side panel only takes a valid number, with its unit beside it, such as € or per year.',
            ],
            'variants' => [
                'title' => 'Fields that belong to your choice',
                'text' => 'When a strip has variants, such as one, two or three columns, the side panel only shows the fields of the variant you choose.',
            ],
        ],
        'improved' => [
            'sticky-header' => 'The header and the menu stay in place while you scroll through a screen. When the menu is longer than your screen, it scrolls on its own.',
            'whats-new-folded' => 'On the page What’s new only the version you work with now stands open. You unfold an earlier version yourself.',
            'rich-text-toolbar' => 'In the toolbar of a formatted text, List is now called Bulleted list, with Numbered list beside it. Italic is now called Emphasis: your site decides how emphasis looks.',
        ],
        'fixed' => [],
    ],

    '0.3.0' => [
        'date' => '2026-12-03',
        'title' => 'You see for yourself what is new',
        'lead' => 'From now on the CMS tells you after every update what changed, in plain words. And at the top right you have an account menu of your own, with a theme that suits you.',
        'announcement' => 'From now on you see for yourself what is new, and you have an account menu of your own.',
        'bar' => 'Among other things your own account menu and a dark theme',
        'new' => [
            'whats-new' => [
                'title' => 'What’s new',
                'text' => 'After every update you see once what changed, on Start, at the top of every screen and in the edit bar. After that you always find it below the menu.',
            ],
            'account-menu' => [
                'title' => 'Account menu',
                'text' => 'At the top right of every screen and in the edit bar on your site you find your name, your roles, What’s new and Log out.',
            ],
            'theme' => [
                'title' => 'Light or dark',
                'text' => 'Choose System, Light or Dark in the account menu. Your choice holds for your account, on every device.',
            ],
        ],
        'improved' => [
            'update-mail' => 'As an owner of the site you get an e-mail after an update with something new, also when you do not log in. Until now MADE sent it by hand.',
        ],
        'fixed' => [],
    ],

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
