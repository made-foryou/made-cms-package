<?php

declare(strict_types=1);

namespace Made\CmsPackage\Tests\Fixtures\Strips;

use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Strips\Fields\Choice;
use Made\CmsPackage\Content\Strips\Fields\File;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\Fields\Image;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\Link;
use Made\CmsPackage\Content\Strips\Fields\Number;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\Fields\Text;
use Made\CmsPackage\Content\Strips\StripType;

/**
 * Text in one, two or three columns, with buttons that go to a page or a file: fields a choice shows.
 */
final class Columns extends StripType
{
    public function key(): string
    {
        return 'kolommen';
    }

    public function fields(): array
    {
        return [
            Choice::make('aantal', ['1' => 'Eén kolom', '2' => 'Twee kolommen', '3' => 'Drie kolommen'])->label('Kolommen')->default('2')->required(),
            RichText::make('kolom_1'),
            RichText::make('kolom_2')->showWhen('aantal', ['2', '3']),
            Heading::make('kop_3')->tag('h1')->showWhen('aantal', '3'),
            RichText::make('kolom_3')->showWhen('aantal', '3')->required(),
            Image::make('foto_3')->showWhen('aantal', '3'),
            Number::make('leden_3')->max(500)->showWhen('aantal', '3'),
            Items::make('knoppen', [
                Text::make('tekst')->required(),
                Choice::make('soort', ['pagina' => 'Naar een pagina', 'bestand' => 'Een bestand'])->default('pagina')->required(),
                Link::make('link')->showWhen('soort', 'pagina')->required(),
                File::make('bestand')->kinds(MediaKind::Document)->showWhen('soort', 'bestand')->required(),
            ])->itemLabel('Knop'),
        ];
    }
}
