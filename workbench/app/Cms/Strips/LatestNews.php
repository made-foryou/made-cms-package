<?php

declare(strict_types=1);

namespace Workbench\App\Cms\Strips;

use Made\CmsPackage\Content\Strips\Fields\Choice;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\StripType;
use Made\CmsPackage\Http\Site\Article;

/**
 * The newest articles of the news, on another page than the overview, such as the home: the strip holds only its
 * heading and how many; the articles come from the site (Article::newest()) when the strip is rendered.
 */
final class LatestNews extends StripType
{
    public function key(): string
    {
        return 'laatste-nieuws';
    }

    public function label(): string
    {
        return 'Laatste nieuws';
    }

    public function description(): string
    {
        return 'De nieuwste berichten, met een link naar elk bericht.';
    }

    public function fields(): array
    {
        return [
            Heading::make('kop')->default('Laatste nieuws'),
            Choice::make('aantal', ['3' => 'Drie berichten', '6' => 'Zes berichten'])->label('Hoeveel')->default('3')->required(),
        ];
    }

    public function with(array $values): array
    {
        return ['berichten' => Article::newest(is_string($values['aantal'] ?? null) ? (int) $values['aantal'] : 3)];
    }
}
