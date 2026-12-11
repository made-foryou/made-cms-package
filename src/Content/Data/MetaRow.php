<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\PageKind;

/**
 * A page or an article in the Meta-overzicht: its name, its address and how it does in Google.
 */
final readonly class MetaRow
{
    /**
     * @param  string  $name  the stored title: an article may hold emphasis, which whoever shows it takes away
     * @param  string|null  $collection  the key of the collection of an article, null for a page of the tree
     * @param  bool  $takenOff  an article taken off the site (ArticleState::takenOff()), which Google shows no more
     */
    public function __construct(
        public int $id,
        public string $name,
        public ?PagePath $path,
        public PageMetaMeasure $measure,
        public ?string $collection = null,
        public bool $takenOff = false,
    ) {}

    public function kind(): PageKind
    {
        return PageKind::of($this->collection);
    }
}
