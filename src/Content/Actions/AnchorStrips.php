<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Data\Strip;
use Made\CmsPackage\Content\Data\StripAnchors;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\StripTypes;

final class AnchorStrips
{
    use AsAction;

    /** The anchor of a strip whose type has no key an address can hold. */
    public const string FALLBACK = 'strook';

    /**
     * The one rule for the anchor of a strip: the key of its strip type ("over-ons"), and for the next strip of that
     * type on the page "-2", "-3", and so on. An anchor is fixed the first time the page changes (FixStripAnchors) and
     * then stays with its strip, also when the strip moves or a strip of its type comes before it, so an address with
     * it keeps landing there. A strip keeps the same anchor in both versions; the published strips come first, then the
     * strips only the draft holds, each version in its order. A strip that left both versions frees its anchor.
     *
     * Until the anchors of a page are fixed this works out the same ones, so fixing them changes nothing a visitor sees.
     */
    public function handle(Page $page): StripAnchors
    {
        $strips = $this->stripsOf($page);
        $fixed = is_array($page->strip_anchors) ? $page->strip_anchors : [];
        $anchors = [];
        $taken = [];

        foreach ($strips as $strip) {
            $anchor = $fixed[$strip->id] ?? null;

            if (is_string($anchor) && $this->isAnchor($anchor) && ! isset($taken[$anchor])) {
                $anchors[$strip->id] = $anchor;
                $taken[$anchor] = true;
            }
        }

        foreach ($strips as $strip) {
            if (isset($anchors[$strip->id])) {
                continue;
            }

            $base = $this->isAnchor($strip->type) ? $strip->type : self::FALLBACK;
            $anchor = $base;

            for ($n = 2; isset($taken[$anchor]); $n++) {
                $anchor = $base.'-'.$n;
            }

            $anchors[$strip->id] = $anchor;
            $taken[$anchor] = true;
        }

        $ordered = [];

        foreach ($strips as $strip) {
            $ordered[$strip->id] = $anchors[$strip->id];
        }

        return new StripAnchors($ordered);
    }

    /**
     * Every strip of the page once: the published ones in their order, then those only the draft holds.
     *
     * @return list<Strip>
     */
    private function stripsOf(Page $page): array
    {
        $strips = [];

        foreach ([PageStrips::fromArray($page->strips), PageStrips::fromArray($page->draft_strips ?? [])] as $version) {
            foreach ($version->strips as $strip) {
                if ($strip->id !== '' && ! isset($strips[$strip->id])) {
                    $strips[$strip->id] = $strip;
                }
            }
        }

        return array_values($strips);
    }

    private function isAnchor(string $value): bool
    {
        return preg_match(StripTypes::KEY_PATTERN, $value) === 1;
    }
}
