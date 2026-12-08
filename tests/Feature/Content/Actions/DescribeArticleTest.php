<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DescribeArticle;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
    $this->overview = Page::factory()->published()->at('/nieuws')->create(['slug' => 'nieuws']);
});

it('describes an article as the site shows it: its title, date, author, photo, summary and words', function (): void {
    Storage::fake('public');
    $disk = Storage::disk('public');
    $author = Editor::factory()->create();
    $photo = Media::factory()->withAlt('De sporthal')->withVariants([480])->create(['path' => 'media/01k9/sporthal.webp', 'width' => 1600, 'height' => 1000]);
    $article = Page::factory()->article($this->overview)->published()->byAuthor($author)->withPhoto($photo)
        ->datedAt(CarbonImmutable::parse('2026-12-08 09:30:00'))
        ->withStrips([storedStrip('hero', ['intro' => 'De open dag was een groot succes.'])])
        ->create(['title' => 'De *open* dag', 'summary' => 'Honderd bezoekers speelden mee.']);

    $description = DescribeArticle::run($article);

    expect($description->title)->toBe('De *open* dag')
        ->and($description->datedAt?->toDateTimeString())->toBe('2026-12-08 09:30:00')
        ->and($description->authorId)->toBe($author->id)
        ->and($description->photo)->toBe([
            'url' => $disk->url('media/01k9/sporthal.webp'),
            'alt' => 'De sporthal',
            'width' => 1600,
            'height' => 1000,
            'focal' => ['x' => 0.5, 'y' => 0.5],
            'variants' => [['url' => $disk->url('media/01k9/480w.webp'), 'width' => 480, 'height' => 300]],
            'srcset' => $disk->url('media/01k9/480w.webp').' 480w, '.$disk->url('media/01k9/sporthal.webp').' 1600w',
        ])
        ->and($description->summary)->toBe('Honderd bezoekers speelden mee.')
        ->and($description->words)->toBe(7);
});

it('leaves out an author visitors do not see', function (): void {
    $article = Page::factory()->article($this->overview)->byAuthor(Editor::factory()->create(), shown: false)->create();

    expect(DescribeArticle::run($article)->authorId)->toBeNull();
});

it('describes an article that was never published without a date, a photo or an author', function (): void {
    $article = Page::factory()->article($this->overview)->create(['author_id' => null]);

    $description = DescribeArticle::run($article);

    expect($description->datedAt)->toBeNull()
        ->and($description->photo)->toBeNull()
        ->and($description->authorId)->toBeNull()
        ->and($description->summary)->toBeNull()
        ->and($description->words)->toBe(0);
});

it('takes the opening sentences of the text for an article without a summary of its own', function (): void {
    $article = Page::factory()->article($this->overview)->published()
        ->withStrips([storedStrip('hero', ['kop' => 'Open dag', 'intro' => 'De open dag was een groot succes. Honderd bezoekers speelden mee.'])])
        ->create();

    expect(DescribeArticle::run($article)->summary)->toBe('De open dag was een groot succes. Honderd bezoekers speelden mee.');
});

it('counts the words of the running text a visitor sees, a number or a word with an apostrophe as one', function (): void {
    $article = Page::factory()->article($this->overview)->published()->withStrips([
        storedStrip('hero', ['kop' => 'Niet geteld', 'intro' => "Om 19.30 uur starten de auto's — echt waar.", 'tekst' => '<p>Nog <strong>twee</strong> woorden.</p>']),
        storedStrip('hero', ['intro' => 'Een verborgen strook telt niet mee.'], visible: false),
    ])->create();

    expect(DescribeArticle::run($article)->words)->toBe(11);
});

it('reads the published strips for a visitor and the working copy in the edit mode', function (): void {
    $article = Page::factory()->article($this->overview)->published()
        ->withStrips([storedStrip('hero', ['intro' => 'De tekst die bezoekers nu op de pagina lezen.'])])
        ->withDraft([storedStrip('hero', ['intro' => 'Een langere nieuwe tekst die nog in het concept van het bericht staat.'])])
        ->create();

    $visitor = DescribeArticle::run($article);
    app()->instance(EditMode::class, EditMode::on());
    $editor = DescribeArticle::run($article);

    expect([$visitor->summary, $visitor->words])->toBe(['De tekst die bezoekers nu op de pagina lezen.', 9])
        ->and([$editor->summary, $editor->words])->toBe(['Een langere nieuwe tekst die nog in het concept van het bericht staat.', 13]);
});

it('refuses a page of the tree', function (): void {
    DescribeArticle::run(Page::factory()->create());
})->throws(NotAnArticle::class);
