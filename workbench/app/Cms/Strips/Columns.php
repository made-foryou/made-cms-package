<?php

declare(strict_types=1);

namespace Workbench\App\Cms\Strips;

use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Strips\Fields\Choice;
use Made\CmsPackage\Content\Strips\Fields\File;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\Link;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripType;

/**
 * Text in one, two or three columns, with buttons to a page or to a document: the variants of one strip, chosen by a
 * choice that shows the fields each variant needs.
 */
final class Columns extends StripType
{
    public function key(): string
    {
        return 'kolommen';
    }

    public function label(): string
    {
        return 'Kolommen';
    }

    public function description(): string
    {
        return 'Tekst in één, twee of drie kolommen, met knoppen naar een pagina of een document.';
    }

    public function fields(): array
    {
        return [
            Heading::make('kop'),
            Choice::make('aantal', ['1' => 'Eén kolom', '2' => 'Twee kolommen', '3' => 'Drie kolommen'])->label('Kolommen')->default('2')->required(),
            RichText::make('kolom_1')->label('Kolom 1'),
            RichText::make('kolom_2')->label('Kolom 2')->showWhen('aantal', ['2', '3']),
            RichText::make('kolom_3')->label('Kolom 3')->showWhen('aantal', '3')->required(),
            Items::make('knoppen', [
                Text::make('tekst')->required(),
                Choice::make('soort', ['pagina' => 'Naar een pagina', 'bestand' => 'Een document downloaden'])->label('Gaat naar')->default('pagina')->required(),
                Link::make('link')->label('Pagina of adres')->showWhen('soort', 'pagina')->required(),
                File::make('bestand')->label('Document')->kinds(MediaKind::Document)->showWhen('soort', 'bestand')->required(),
            ])->itemLabel('Knop')->max(2),
        ];
    }
}
