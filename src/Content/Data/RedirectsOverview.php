<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\RedirectFilter;

/**
 * The screen Redirects (OpenRedirectsOverview): the dead doors and the redirects the filter shows, the ignored
 * addresses, the counts of the whole site and what the panel beside the list opens.
 */
final readonly class RedirectsOverview
{
    /**
     * @param  list<NotFoundDoor>  $doors  where a person or Google came, the urgent and most visited first; none when
     *                                     the filter shows only redirects
     * @param  list<NotFoundDoor>  $botDoors  where only bots came, in the same order and with the same filter
     * @param  list<IgnoredDoor>  $ignored  by address
     * @param  list<RedirectRow>  $redirects  by address
     * @param  list<PageNode>  $destinations  the published pages with an address, in the order of the tree
     * @param  bool  $new  the form of a new redirect is open
     */
    public function __construct(
        public RedirectFilter $filter,
        public array $doors,
        public array $botDoors,
        public array $ignored,
        public array $redirects,
        public array $destinations,
        public int $doorCount,
        public int $chainCount,
        public int $brokenCount,
        public int $redirectCount,
        public ?DoorPanel $door = null,
        public ?RedirectRow $redirect = null,
        public bool $new = false,
    ) {}
}
