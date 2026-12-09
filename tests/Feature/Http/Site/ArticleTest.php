<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Site\Article;

beforeEach(function (): void {
    useStripTypes();
    $this->overview = Page::factory()->published()->at('/nieuws')->create(['slug' => 'nieuws', 'title' => 'Nieuws']);
});

it('gives the site an article with the name of its author, its address and the page it hangs under', function (): void {
    config(['app.timezone' => 'Europe/Amsterdam']);
    $author = Editor::factory()->create(['name' => 'Sanne de Vries']);
    $article = Page::factory()->article($this->overview)->published()->byAuthor($author)->at('/nieuws/open-dag')
        ->datedAt(CarbonImmutable::parse('2026-12-08 09:30:00', 'UTC'))
        ->withStrips([storedStrip('hero', ['intro' => 'De open dag was een groot succes.'])])
        ->create(['title' => 'De *open* dag', 'summary' => 'Honderd bezoekers speelden mee.']);

    $shown = Article::of($article);

    expect($shown->title)->toBe('De *open* dag')
        ->and($shown->author)->toBe('Sanne de Vries')
        ->and($shown->date?->getTimezone()->getName())->toBe('Europe/Amsterdam')
        ->and($shown->toArray())->toBe([
            'id' => $article->id,
            'title' => 'De *open* dag',
            'href' => '/nieuws/open-dag',
            'date' => '2026-12-08T10:30:00+01:00',
            'author' => 'Sanne de Vries',
            'photo' => null,
            'summary' => 'Honderd bezoekers speelden mee.',
            'words' => 7,
            'overview' => ['id' => $this->overview->id, 'title' => 'Nieuws', 'href' => '/nieuws'],
        ]);
});

it('gives no name for an author visitors do not see or who left', function (): void {
    $hidden = Page::factory()->article($this->overview)->byAuthor(Editor::factory()->create(['name' => 'Sanne de Vries']), shown: false)->create();
    $leaving = Editor::factory()->create();
    $left = Page::factory()->article($this->overview)->byAuthor($leaving)->create();
    $leaving->delete();

    expect(Article::of($hidden)->author)->toBeNull()
        ->and(Article::of($left)->author)->toBeNull()
        ->and(Article::of($left)->toArray()['date'])->toBeNull();
});

it('gives no link to an overview page visitors cannot open', function (): void {
    $overview = Page::factory()->at('/blog')->create(['title' => 'Blog']);
    $article = Page::factory()->article($overview)->at('/blog/open-dag')->create();

    expect(Article::of($article)->overview)->toBe(['id' => $overview->id, 'title' => 'Blog', 'href' => null]);
});

it('turns into the same json as its array, for an Inertia page or a strip', function (): void {
    $article = Page::factory()->article($this->overview)->published()->at('/nieuws/open-dag')
        ->datedAt(CarbonImmutable::parse('2026-12-08 09:30:00'))->create();

    $shown = Article::of($article);

    expect(json_decode((string) json_encode($shown), true))->toBe($shown->toArray());
});
