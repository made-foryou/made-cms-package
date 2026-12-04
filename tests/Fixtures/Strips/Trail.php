<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Strips;

use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\StripType;

/**
 * A strip type that knows the page it is on, as the README shows it: its breadcrumb is the pages above it, from the
 * top down, and the name of the page itself. A page above it that is no longer published keeps its name but links
 * nowhere.
 */
final class Trail extends StripType
{
    public function key(): string
    {
        return 'kruimelpad';
    }

    public function withPage(array $values, Page $page): array
    {
        $trail = [];

        for ($parent = $page->parent; $parent !== null; $parent = $parent->parent) {
            $trail[] = [
                'titel' => $parent->title,
                'href' => $parent->status === PageStatus::Published ? $parent->route?->path : null,
            ];
        }

        return ['kruimelpad' => array_reverse($trail), 'pagina' => $page->title];
    }

    public function fields(): array
    {
        return [
            Heading::make('kop')->tag('h1'),
        ];
    }
}
