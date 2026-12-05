<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\Menu;
use Made\CmsPackage\Content\Exceptions\InvalidMenu;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Menus\Menus;

it('lists the menus of the site in the order the config gives them', function (): void {
    $menus = Menus::fromConfig(['footer' => 'Footermenu', 'top-bar' => 'Topbalk']);

    expect($menus->all())->toEqual([new Menu('footer', 'Footermenu'), new Menu('top-bar', 'Topbalk')]);
});

it('knows the main menu, which every site has, and the menus of the config', function (): void {
    $menus = Menus::fromConfig(['footer' => 'Footermenu']);

    expect($menus->has(Menus::MAIN))->toBeTrue()
        ->and($menus->has('footer'))->toBeTrue()
        ->and($menus->has('top-bar'))->toBeFalse()
        ->and(Menus::fromConfig([])->all())->toBe([]);
});

it('finds a menu of the config by its key', function (): void {
    expect(Menus::fromConfig(['footer' => 'Footermenu'])->find('footer'))->toEqual(new Menu('footer', 'Footermenu'));
});

it('refuses a key it does not know, the main menu too: that one follows the tree', function (string $key): void {
    expect(fn () => Menus::fromConfig(['footer' => 'Footermenu'])->find($key))
        ->toThrow(UnknownMenu::class, "Menu [{$key}] is not one of the menus in made-cms-package.menus.");
})->with(['top-bar', Menus::MAIN]);

it('refuses a definition that breaks the rules', function (array $config, string $message): void {
    expect(fn () => Menus::fromConfig($config))->toThrow(InvalidMenu::class, $message);
})->with([
    'a list without keys' => [['Footermenu'], 'The menu [0] in made-cms-package.menus has an invalid key; use lowercase letters, digits and dashes.'],
    'a key with capitals' => [['Footer' => 'Footermenu'], 'The menu [Footer] in made-cms-package.menus has an invalid key'],
    'a key that is too long' => [[str_repeat('a', 101) => 'Lang'], 'has an invalid key'],
    'the key of the main menu' => [['main' => 'Hoofdmenu'], 'The menu [main] in made-cms-package.menus takes the key of the main menu, which every site has already.'],
    'an empty name' => [['footer' => ' '], 'The menu [footer] in made-cms-package.menus has no name.'],
    'a name that is no text' => [['footer' => ['Footermenu']], 'The menu [footer] in made-cms-package.menus has no name.'],
]);
