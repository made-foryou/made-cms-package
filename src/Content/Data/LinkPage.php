<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * A page on the screen Links with its links, counted as the card of the page counts them (PageLinkOverview): a broken
 * one only as broken, a file, an email and a phone number that work not at all. Both versions of the page count, a
 * place in both once.
 */
final readonly class LinkPage
{
    /**
     * @param  string  $title  as it is stored, with the asterisks of its emphasis
     */
    public function __construct(
        public int $id,
        public string $title,
        public ?PagePath $path,
        public ?string $collection,
        public int $site,
        public int $elsewhere,
        public int $broken,
    ) {}
}
