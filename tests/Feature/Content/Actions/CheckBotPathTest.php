<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\CheckBotPath;
use Made\CmsPackage\Content\Data\PagePath;

it('knows the addresses bots look for', function (string $path, bool $bots): void {
    expect(CheckBotPath::run(PagePath::fromString($path)))->toBe($bots);
})->with([
    'the login of wordpress' => ['/wp-admin', true],
    'under it' => ['/wp-admin/setup-config.php', true],
    'in capitals' => ['/WP-Login.php', true],
    'xmlrpc' => ['/xmlrpc.php', true],
    'the secrets of laravel' => ['/.env', true],
    'git' => ['/.git/config', true],
    'joomla' => ['/administrator', true],
    'the login of wordpress deeper in the address' => ['/blog/wp-login.php', true],
    'the admin of wordpress deeper in the address' => ['/oud/wp-admin/', true],
    'the secrets deeper in the address' => ['/api/.env', true],
    'any file or folder that starts with a dot' => ['/.aws/credentials', true],
    'another php file of wordpress' => ['/wp-signup.php', true],
    'a test tool left on a server' => ['/vendor/phpunit/phpunit/src/Util/PHP/eval-stdin.php', true],
    'a plugin of wordpress' => ['/wp-content/plugins/revslider/readme.txt', true],
    'the folder of wordpress itself' => ['/oud/wp-content', true],
    'the database tool' => ['/tools/phpMyAdmin/index.php', true],
    'scripts of an old server' => ['/cgi-bin/test.cgi', true],
    'an address that only starts the same' => ['/wp-admin-tips', false],
    'an old page of the site' => ['/contact.html', false],
    'an old php page of the site' => ['/contact.php', false],
    'a photo of a former wordpress site, which other sites may link to' => ['/wp-content/uploads/2024/05/foto.jpg', false],
    'the well-known files a site may serve' => ['/.well-known/security.txt', false],
    'a dot in the middle of a part' => ['/nieuws/versie-2.0', false],
    'a page that is called administrator' => ['/vacatures/administrator', false],
    'a page about wordpress' => ['/blog/wordpress-tips', false],
    'home' => ['/', false],
]);

it('takes the addresses the developer adds, at the start of an address', function (): void {
    config(['made-cms-package.address_hits.bot_paths' => ['/Joomla', 'geen-slash', 7, '']]);

    expect(CheckBotPath::run(PagePath::fromString('/joomla/administrator')))->toBeTrue()
        ->and(CheckBotPath::run(PagePath::fromString('/geen-slash')))->toBeTrue()
        ->and(CheckBotPath::run(PagePath::fromString('/oud/joomla')))->toBeFalse()
        ->and(CheckBotPath::run(PagePath::fromString('/wp-admin')))->toBeTrue()
        ->and(CheckBotPath::run(PagePath::fromString('/lid-worden')))->toBeFalse();
});

it('skips an address the developer adds that can be no address, and home, which would hold every address', function (): void {
    config(['made-cms-package.address_hits.bot_paths' => ["/\u{0007}bel", '/'.str_repeat('a', 300), '/', '//']]);

    expect(CheckBotPath::run(PagePath::fromString('/lid-worden')))->toBeFalse()
        ->and(CheckBotPath::run(PagePath::fromString('/')))->toBeFalse();
});
