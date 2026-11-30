<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\LinkRel;

/**
 * How a link opens: in a new tab or not, and what its rel tells a search engine. A destination has them as its
 * default; a place may differ from it.
 */
final readonly class LinkOptions
{
    /**
     * @param  list<LinkRel>  $rel  each once, in the order of LinkRel
     */
    public function __construct(
        public bool $newTab,
        public array $rel,
    ) {}

    /**
     * The options as a destination stores them, a column per rel (cms_links).
     */
    public static function fromColumns(bool $newTab, bool $nofollow, bool $sponsored, bool $ugc): self
    {
        $given = [LinkRel::Nofollow->value => $nofollow, LinkRel::Sponsored->value => $sponsored, LinkRel::Ugc->value => $ugc];

        return new self($newTab, array_values(array_filter(LinkRel::cases(), static fn (LinkRel $rel): bool => $given[$rel->value])));
    }

    /**
     * The rel as a field stores it: its values in the order of LinkRel.
     *
     * @return list<string>
     */
    public function relValues(): array
    {
        return array_map(static fn (LinkRel $rel): string => $rel->value, $this->rel);
    }
}
