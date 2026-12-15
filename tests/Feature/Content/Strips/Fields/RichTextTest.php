<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Fields\RichText;

/** The messages for a text, labelled as an editor sees the field. */
function refusalsOfText(mixed $html): array
{
    $field = RichText::make('tekst');

    return Validator::make(['tekst' => $html], $field->rules('tekst'), [], $field->attributes('tekst'))->errors()->all();
}

it('takes a text whose links go to a page, a strip or a destination there is, or to an address', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->withStrips([storedStrip('hero', id: 'a')])->create();
    $link = Link::factory()->create();
    $file = Media::factory()->document()->create();

    expect(refusalsOfText("<p><a data-cms-page=\"{$page->id}\">Een</a> <a data-cms-link=\"{$link->id}\">Twee</a> <a href=\"https://example.org\">Drie</a> <a data-cms-file=\"{$file->id}\">Vier</a> <a data-cms-page=\"{$page->id}\" data-cms-strip-id=\"a\">Vijf</a></p>"))->toBe([])
        ->and(refusalsOfText('<p><a href="lid-worden">Een</a> <a href="javascript:alert(1)">Twee</a> <a>Drie</a></p>'))->toBe([])
        ->and(refusalsOfText('<p>Geen link</p>'))->toBe([])
        ->and(refusalsOfText(null))->toBe([]);
});

it('refuses a link to a page or a destination that is not there, once', function (Closure $html, string $message): void {
    app()->setLocale('nl');

    expect(refusalsOfText($html()))->toBe([$message]);
})->with([
    'a page' => [fn (): string => '<p><a data-cms-page="'.missingId().'">Een</a> <a data-cms-page="'.(missingId() + 1).'">Twee</a></p>', 'De gekozen pagina bij Tekst bestaat niet.'],
    'a destination' => [fn (): string => '<p><a data-cms-link="'.missingId().'">Een</a></p>', 'De gekozen bestemming bij Tekst bestaat niet.'],
    'a file' => [fn (): string => '<p><a data-cms-file="'.missingId().'">Een</a></p>', 'Het gekozen bestand bij Tekst staat niet meer bij de documenten in Media.'],
    'a photo' => [fn (): string => '<p><a data-cms-file="'.Media::factory()->create()->id.'">Een</a></p>', 'Het gekozen bestand bij Tekst staat niet meer bij de documenten in Media.'],
    'a strip' => [fn (): string => '<p><a data-cms-page="'.Page::factory()->create()->id.'" data-cms-strip-id="x">Een</a></p>', 'De gekozen strook bij Tekst staat niet meer op die pagina.'],
]);

it('looks a destination of several links up once', function (): void {
    $link = Link::factory()->create();

    DB::enableQueryLog();
    refusalsOfText(str_repeat("<p><a data-cms-link=\"{$link->id}\">Meer</a></p>", 5));

    expect(DB::getQueryLog())->toHaveCount(1);
});
