<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Enums\LinkTextSource;

/**
 * A link in the values of a strip: the path of its place ("knop.link", "kaarten.{id}.gaat_naar"), its value as it is
 * stored there, and the text it has there with where that text comes from.
 */
final readonly class LinkPlace
{
    /**
     * @param  array<mixed>  $value  {"link": id} or a destination as a field takes it, with how it opens here
     */
    public function __construct(
        public string $path,
        public array $value,
        public ?string $text,
        public LinkTextSource $source,
    ) {}
}
