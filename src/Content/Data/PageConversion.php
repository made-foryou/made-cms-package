<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Enums\ConversionRefusal;

/**
 * What making a page an article would do (PreviewPageConversion), as facts for a list before anyone agrees.
 */
final readonly class PageConversion
{
    /**
     * @param  string  $title  the stored title, emphasis included
     * @param  PagePath  $from  the address of the page now
     * @param  PagePath  $to  its address as an article, also when it is refused (a taken one); the same as $from when
     *                        it lies right under the overview page
     * @param  CarbonImmutable|null  $datedAt  the date it gets; null for a draft, which gets one when it is published
     * @param  list<string>  $menus  the keys of the menus it leaves, the main menu first, then those the site names
     * @param  list<string>  $tags  the names of the tags it loses, by name
     * @param  list<string>  $disallowedStrips  the keys of the strip types it holds that the collection does not take,
     *                                          once each in their order: they stay, but cannot be added again
     * @param  ConversionRefusal|null  $refusal  why it cannot become an article; null when it can
     */
    public function __construct(
        public int $pageId,
        public string $title,
        public PagePath $from,
        public PagePath $to,
        public ?CarbonImmutable $datedAt,
        public array $menus,
        public array $tags,
        public array $disallowedStrips,
        public ?ConversionRefusal $refusal,
    ) {}

    /**
     * Whether the page gets another address, which leaves a redirect where a published page was.
     */
    public function moves(): bool
    {
        return $this->refusal === null && $this->from->value !== $this->to->value;
    }
}
