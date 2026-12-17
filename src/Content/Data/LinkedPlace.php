<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\LinkTextSource;

/**
 * One place on a page that links to a destination, as an editor reads it: a place in the draft and in the published
 * version is one place (ListLinkPlaces).
 */
final readonly class LinkedPlace
{
    /**
     * @param  string  $pageTitle  the title as it is stored, with the asterisks of its emphasis
     * @param  string|null  $pageCollection  the key of the collection of an article; null for a page of the tree
     * @param  string  $stripLabel  the name of the strip type, or its key when the type left the catalogue
     * @param  string  $field  the path of the link in the strip ("knop.link", "kaarten.{id}.gaat_naar")
     * @param  string|null  $text  the text of the link in the draft, else in the published version
     * @param  bool  $vague  whether that text says nothing about where the link goes (CheckLinkTextVague)
     * @param  LinkOptions  $options  how the link opens here: the default of the destination, or what the place chose
     * @param  bool  $differs  whether that is another way than the default
     * @param  bool  $pageHasDraft  so a place only in the published version is one the draft took away
     * @param  bool  $pagePublished  whether visitors get the published version now
     */
    public function __construct(
        public int $linkId,
        public int $pageId,
        public string $pageTitle,
        public ?string $pageCollection,
        public string $stripId,
        public string $stripLabel,
        public string $field,
        public ?string $text,
        public LinkTextSource $source,
        public bool $vague,
        public LinkOptions $options,
        public bool $differs,
        public bool $inDraft,
        public bool $inPublished,
        public bool $pageHasDraft,
        public bool $pagePublished,
    ) {}
}
