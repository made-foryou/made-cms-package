<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | Every CMS route is registered under this prefix and middleware group.
    |
    */

    'routes' => [
        'prefix' => 'made-cms',
        'middleware' => ['web'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    |
    | Editors are CMS accounts of their own (the cms_editors table). They log
    | in through this session guard, which the package registers next to the
    | guards of the host. Logging in to the CMS never logs in to the site.
    | A remembered editor stays logged in for remember_days.
    | Something sensitive, such as a new password, asks the editor to confirm
    | it is them when the login or the last confirmation is older than
    | confirm_minutes.
    | After an editor changed their address, the old address gets a link to
    | undo it for email_undo_hours; until then it stays theirs and the
    | address cannot change again.
    |
    */

    'auth' => [
        'guard' => 'made-cms',
        'remember_days' => 30,
        'confirm_minutes' => 15,
        'email_undo_hours' => 24,
    ],

    /*
    |--------------------------------------------------------------------------
    | Passwords
    |--------------------------------------------------------------------------
    |
    | An editor's own password has at least twelve characters and is not the
    | name or e-mail address of the editor. With uncompromised on, it may not
    | be in a known breach either: only the first five characters of its
    | SHA-1 hash are sent to Have I Been Pwned (api.pwnedpasswords.com).
    |
    */

    'passwords' => [
        'uncompromised' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Login codes
    |--------------------------------------------------------------------------
    |
    | The one-time code an editor receives by e-mail to log in. After
    | max_attempts wrong tries the code stops working.
    |
    */

    'login_code' => [
        'length' => 6,
        'ttl_minutes' => 10,
        'max_attempts' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Mail
    |--------------------------------------------------------------------------
    |
    | The mails of the CMS go out through the host's mailer and from address,
    | under the sender name below. With a help_url, they link to help.
    |
    | After an update of the package, the owners of the site get one mail
    | about what is new, only in production and only for a released
    | version. Set updates to false to send none.
    |
    */

    'mail' => [
        'from_name' => 'Made CMS',
        'help_url' => env('MADE_CMS_HELP_URL'),
        'updates' => env('MADE_CMS_UPDATE_MAIL', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Two-factor authentication
    |--------------------------------------------------------------------------
    |
    | Editors who log in with a password can add an authenticator app. The
    | window is the number of 30 second periods a code may lag behind or
    | run ahead; recovery_codes is how many codes they get to save.
    |
    */

    'two_factor' => [
        'window' => 1,
        'recovery_codes' => 8,
    ],

    /*
    |--------------------------------------------------------------------------
    | Launcher
    |--------------------------------------------------------------------------
    |
    | The MADE tile in the bottom-right corner of every web page that opens
    | the CMS login panel. It is only shown to remembered editors and to
    | visitors from the allowed IP addresses (comma separated, CIDR allowed).
    | Showing the tile never grants access to the CMS.
    |
    */

    'launcher' => [
        'enabled' => filter_var(env('MADE_CMS_LAUNCHER_ENABLED', true), FILTER_VALIDATE_BOOL),
        'allowed_ips' => array_values(array_filter(array_map(
            trim(...),
            explode(',', (string) env('MADE_CMS_LAUNCHER_IPS', '')),
        ))),
        'locale' => (string) env('MADE_CMS_LOCALE', 'nl'),
        'except' => ['nova*', 'telescope*', 'horizon*', 'pulse*'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | A deleted page can be restored for keep_deleted_days. After that the
    | made-cms:prune command, which runs every day, removes it for good.
    |
    | A draft of a published page that is open longer than stale_draft_days
    | asks for attention on the screen of the page: visitors still see the
    | older text.
    |
    | Every publication of a page is a version an editor can put back as the
    | draft. made-cms:prune keeps the keep_versions newest of every page (at
    | least the one visitors see) and removes the older ones.
    |
    */

    'pages' => [
        'keep_deleted_days' => 30,
        'stale_draft_days' => 5,
        'keep_versions' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | Menus
    |--------------------------------------------------------------------------
    |
    | Every site has a main menu: it follows the tree of the pages, with the
    | pages under a page as its submenu. List the other menus of the site here,
    | a name per key, such as 'footer' => 'Footermenu'. Each holds pages in an
    | order of its own, one level deep, which editors set on the pages screen.
    | A key is lowercase letters, digits and dashes; main is the main menu.
    | The site reads a menu with ListMenuPages::run('footer').
    |
    */

    'menus' => [],

    /*
    |--------------------------------------------------------------------------
    | Meta
    |--------------------------------------------------------------------------
    |
    | share_image is the image a shared link shows (og:image) for a page
    | without one of its own: an absolute address, or an address from the
    | root of the site such as /images/share.jpg. Give its width, height and
    | alt text when you know them; apps show a link sooner with the size.
    | Without a url a page without an image of its own is shared without one.
    |
    */

    'meta' => [
        'share_image' => [
            'url' => env('MADE_CMS_SHARE_IMAGE'),
            'width' => null,
            'height' => null,
            'alt' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Sitemap and robots.txt
    |--------------------------------------------------------------------------
    |
    | Route::madeCms() serves sitemap.xml and, in a group without a prefix,
    | robots.txt. robots holds the Disallow rules of the developer, the paths
    | per user agent, as Google reads them: * for any characters, $ for the
    | end. For example ['*' => ['/api/'], 'Googlebot' => ['/zoeken$']]. A
    | page a rule for * or Googlebot keeps away stays out of the sitemap.
    | Keep a page out of Google with its own switch instead: noindex.
    |
    */

    'sitemap' => [
        'robots' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Address hits
    |--------------------------------------------------------------------------
    |
    | The CMS counts the visits of the addresses Route::madeCms() answers, per
    | day: an address without a page (a dead door), sitemap.xml, robots.txt
    | and a page for a crawler. It keeps counts only: no ip address, user
    | agent, cookie or moment of a single visit. made-cms:prune removes the
    | counts older than keep_days (at least 30, the days the screens look
    | back on) and the dead doors no one tried since.
    |
    | A bot that tries addresses adds at most new_paths_per_day dead doors a
    | day; after that only the dead doors the CMS knows are counted.
    |
    | bots adds parts of a user agent (whatever their capitals) to the bots
    | the package knows, such as curl and bingbot. bot_paths adds addresses
    | bots look for, an address under one included, to those the package
    | knows anywhere in an address, such as wp-admin and .env. The CMS notes
    | no dead door there, and made-cms:prune removes the ones it noted
    | before, also the ignored ones.
    |
    */

    'address_hits' => [
        'keep_days' => 90,
        'new_paths_per_day' => 100,
        'bots' => [],
        'bot_paths' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Links
    |--------------------------------------------------------------------------
    |
    | Every night at check.at (in the timezone of the app) the package checks
    | whether the addresses the site links to still work: the command
    | made-cms:links:check in the host's scheduler. It asks concurrency
    | addresses at a time and waits timeout seconds for each. An address on
    | another site is broken after the second failed night in a row.
    |
    | Set enabled to false (MADE_CMS_LINK_CHECK=false) to leave the nightly
    | check out; the command still checks when it is run by hand.
    |
    */

    'links' => [
        'check' => [
            'enabled' => filter_var(env('MADE_CMS_LINK_CHECK', true), FILTER_VALIDATE_BOOL),
            'at' => '03:10',
            'timeout' => 10,
            'concurrency' => 5,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Strips
    |--------------------------------------------------------------------------
    |
    | Editors build pages from the strip types the site defines: one class per
    | type that extends StripType. The catalogue finds every class in path and
    | its sub-folders; namespace is the namespace that path maps to (PSR-4).
    |
    | A type may name its category(); the catalogue shows the categories in
    | the order of categories, the others after them by name, and the types
    | without one last under "Overig".
    |
    */

    'strips' => [
        'path' => app_path('Cms/Strips'),
        'namespace' => 'App\\Cms\\Strips',
        'categories' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Page types
    |--------------------------------------------------------------------------
    |
    | Editors choose a type for a page: one class per type that extends
    | PageType, which says the strip types an editor can add and the strips
    | a new page starts with. Without classes every page is an ordinary page.
    | The catalogue finds every class in path and its sub-folders; namespace
    | is the namespace that path maps to (PSR-4).
    |
    */

    'page_types' => [
        'path' => app_path('Cms/PageTypes'),
        'namespace' => 'App\\Cms\\PageTypes',
    ],

    /*
    |--------------------------------------------------------------------------
    | Collections
    |--------------------------------------------------------------------------
    |
    | Articles, such as news or a blog, work as pages under one overview page,
    | outside the tree and the menus. One class that extends Collection says
    | its label, the page type of the overview page, the strip types an
    | article takes and the strips a new one starts with. Without a class
    | the site has no news. The catalogue finds the class in path and its
    | sub-folders; namespace is the namespace that path maps to (PSR-4).
    |
    */

    'collections' => [
        'path' => app_path('Cms/Collections'),
        'namespace' => 'App\\Cms\\Collections',
    ],

    /*
    |--------------------------------------------------------------------------
    | Forms
    |--------------------------------------------------------------------------
    |
    | A submission of a form goes to the address of that form. A form without
    | an address of its own mails to mail_to, the address it is at the moment
    | of the mail, so changing it moves every such form along. Without an
    | address of its own and without mail_to, a form cannot open; a mail_to
    | that is not an e-mail address counts as none.
    |
    */

    'forms' => [
        'mail_to' => env('MADE_CMS_FORMS_MAIL_TO'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Media
    |--------------------------------------------------------------------------
    |
    | Uploaded files are stored on disk, which must give a url (the public
    | disk after storage:link, or an S3 disk such as DigitalOcean Spaces).
    | Only the types in allowed_mimes up to max_upload_kb are accepted; the
    | type is read from the contents, never from the name. A photo is scaled
    | down to max_width and stored in format at quality with driver (gd or
    | imagick); the original is kept next to it. An svg and an animated gif
    | stay as they are. The original is written private and every other file
    | public, whatever the visibility of the disk.
    |
    */

    'media' => [
        'disk' => (string) env('MADE_CMS_MEDIA_DISK', 'public'),
        'max_upload_kb' => 25600,
        'allowed_mimes' => [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'image/svg+xml',
            'application/pdf',
            'video/mp4',
        ],
        'image' => [
            'driver' => (string) env('MADE_CMS_IMAGE_DRIVER', 'gd'),
            'max_width' => 1920,
            // The narrower sizes a photo also gets, for the srcset of the site: each width narrower than the photo.
            'variants' => [480, 960, 1440],
            'format' => 'webp',
            'quality' => 82,
        ],
    ],

];
