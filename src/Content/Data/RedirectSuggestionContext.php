<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What the sources of a proposed destination may know of the site, made once from what was read already
 * (MakeRedirectSuggestionContext): a source never reads the site itself.
 */
final readonly class RedirectSuggestionContext
{
    /**
     * @param  array<string, PageNode>  $pages  the published pages of the tree with an address, by their path, in the
     *                                          order of the tree: a name or an address above leads only to them
     * @param  list<FormerAddress>  $formerAddresses
     * @param  array<string, PageNode>  $articles  the published articles with an address, by their path: only a former
     *                                             address leads to them, so hundreds of articles never crowd the names
     */
    public function __construct(
        public array $pages,
        public array $formerAddresses,
        public array $articles = [],
    ) {}

    /**
     * The published page or article at the address.
     */
    public function page(PagePath $path): ?PageNode
    {
        return $this->pages[$path->value] ?? $this->articles[$path->value] ?? null;
    }

    public function home(): ?PageNode
    {
        return $this->pages[PagePath::HOME] ?? null;
    }

    /**
     * The nearest published page at an address above it, never the home page.
     */
    public function publishedAbove(PagePath $path): ?PageNode
    {
        $value = $path->value;

        while (($slash = strrpos($value, '/')) !== false && $slash > 0) {
            $value = substr($value, 0, $slash);

            if (isset($this->pages[$value])) {
                return $this->pages[$value];
            }
        }

        return null;
    }

    /**
     * The former addresses at the address or above it: the nearest first, then the newest.
     *
     * @return list<FormerAddress>
     */
    public function formerAddressesAt(PagePath $path): array
    {
        $at = array_values(array_filter(
            $this->formerAddresses,
            static fn (FormerAddress $former): bool => $former->path->value === $path->value || str_starts_with($path->value, $former->path->value.'/'),
        ));

        usort($at, static fn (FormerAddress $a, FormerAddress $b): int => strlen($b->path->value) <=> strlen($a->path->value)
            ?: $b->until->getTimestamp() <=> $a->until->getTimestamp());

        return $at;
    }
}
