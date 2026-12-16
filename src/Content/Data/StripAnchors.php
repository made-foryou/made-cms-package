<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The anchors of the strips of a page (AnchorStrips): the part of an address after "#" that lands a visitor on a strip,
 * by the id of the strip, in the order of the strips.
 */
final readonly class StripAnchors
{
    /**
     * @param  array<string, string>  $anchors  the anchor of every strip by its id
     */
    public function __construct(
        public array $anchors,
    ) {}

    /**
     * The anchor of a strip; null for a strip that is not on the page.
     */
    public function of(string $stripId): ?string
    {
        return $this->anchors[$stripId] ?? null;
    }

    /**
     * The id of the strip with this anchor; null when no strip of the page has it.
     */
    public function stripAt(string $anchor): ?string
    {
        $id = array_search($anchor, $this->anchors, true);

        return $id === false ? null : (string) $id;
    }

    /**
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return $this->anchors;
    }
}
