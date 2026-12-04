<?php

declare(strict_types=1);

namespace Workbench\App\Cms\Strips;

use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Fields\Button;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\Fields\Image;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripType;

/**
 * The opening strip of a page: a heading, an introduction, up to two buttons and a photo from the media library.
 */
final class Hero extends StripType
{
    public function key(): string
    {
        return 'hero';
    }

    public function description(): string
    {
        return 'Grote kop met een korte introductie en knoppen.';
    }

    public function category(): string
    {
        return 'Kop van de pagina';
    }

    public function preview(): string
    {
        return 'cms/strips/hero.webp';
    }

    /**
     * The breadcrumb above the heading: the pages above the page the hero is on, from the top down. A page above it
     * that is no longer published keeps its name but links nowhere.
     */
    public function withPage(array $values, Page $page): array
    {
        $trail = [];

        for ($parent = $page->parent; $parent !== null; $parent = $parent->parent) {
            $trail[] = [
                'titel' => $parent->title,
                'href' => $parent->status === PageStatus::Published ? $parent->route?->path : null,
            ];
        }

        return ['kruimelpad' => array_reverse($trail)];
    }

    public function fields(): array
    {
        return [
            Text::make('label')->emphasis()->hint('Korte regel boven de kop.'),
            Heading::make('kop')->emphasis()->required(),
            RichText::make('intro')->hint('Twee zinnen is genoeg.'),
            Items::make('knoppen', [Button::make('knop')->required()])->max(2),
            Image::make('foto')->hint('Minimaal 1600 px breed.'),
        ];
    }
}
