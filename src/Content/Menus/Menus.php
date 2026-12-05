<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Menus;

use Made\CmsPackage\Content\Data\Menu;
use Made\CmsPackage\Content\Exceptions\InvalidMenu;
use Made\CmsPackage\Content\Exceptions\UnknownMenu;
use Made\CmsPackage\Content\Strips\StripTypes;

/**
 * The menus of the site: the main menu, which every site has and which follows the tree of the pages (in_menu), and
 * the menus the site names in made-cms-package.menus, each a list of pages in an order of its own (cms_menu_items).
 *
 * Every definition is checked when the catalogue is built, so a mistake in the config shows up at once.
 */
final class Menus
{
    /**
     * The key of the main menu.
     */
    public const string MAIN = 'main';

    /**
     * The longest key cms_menu_items holds.
     */
    public const int KEY_MAX_LENGTH = 100;

    /**
     * @var array<string, Menu>
     */
    private array $menus = [];

    /**
     * @param  list<Menu>  $menus
     */
    public function __construct(array $menus)
    {
        foreach ($menus as $menu) {
            $this->menus[$menu->key] = $menu;
        }
    }

    /**
     * Builds the catalogue from the config: a name per key, in the order the site wants them.
     *
     * @param  array<array-key, mixed>  $config
     *
     * @throws InvalidMenu
     */
    public static function fromConfig(array $config): self
    {
        $menus = [];

        foreach ($config as $key => $name) {
            if (! is_string($key) || preg_match(StripTypes::KEY_PATTERN, $key) !== 1 || strlen($key) > self::KEY_MAX_LENGTH) {
                throw InvalidMenu::key($key);
            }

            if ($key === self::MAIN) {
                throw InvalidMenu::main();
            }

            if (! is_string($name) || trim($name) === '') {
                throw InvalidMenu::name($key);
            }

            $menus[] = new Menu($key, trim($name));
        }

        return new self($menus);
    }

    /**
     * The menus next to the main menu, in the order of the config.
     *
     * @return list<Menu>
     */
    public function all(): array
    {
        return array_values($this->menus);
    }

    /**
     * Whether the site has this menu: the main menu or one of the config.
     */
    public function has(string $key): bool
    {
        return $key === self::MAIN || isset($this->menus[$key]);
    }

    /**
     * A menu of the config; the main menu is none, because it follows the tree.
     *
     * @throws UnknownMenu
     */
    public function find(string $key): Menu
    {
        return $this->menus[$key] ?? throw UnknownMenu::key($key);
    }
}
