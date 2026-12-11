<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DescribePageMeta;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Site\PageHead;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl', 'app.name' => 'TTV Merwestad Dordrecht', 'app.timezone' => 'Europe/Amsterdam']);
});

it('gives the meta of a page of the tree as a website, without the tags of an article', function (): void {
    $page = Page::factory()->published()->withMeta('Onze teams', 'Van de jeugd tot de eredivisie.')->at('/teams')->create();

    expect(PageHead::of($page)->toArray())->toBe([
        ...DescribePageMeta::run($page)->toArray(),
        'type' => 'website',
        'robots' => null,
        'article' => null,
        'structured_data' => null,
    ]);
});

it('gives an inertia page of an article its moments, category, author and structured data', function (): void {
    $writer = Editor::factory()->create(['name' => 'Muriël de Graaf']);
    $article = Page::factory()->article(newsOverview())->published()->datedAt(CarbonImmutable::parse('2026-10-15 08:12:00', 'UTC'))
        ->byAuthor($writer)->inCategory(Category::factory()->create(['name' => 'Jeugd']))->at('/nieuws/open-dag')
        ->create(['title' => 'De *open* dag', 'published_at' => CarbonImmutable::parse('2026-10-20 06:30:00', 'UTC')]);

    $head = PageHead::of($article)->toArray();

    expect($head)->toMatchArray([
        'type' => 'article',
        'robots' => 'max-image-preview:large',
        'article' => [
            'published_time' => '2026-10-15T10:12:00+02:00',
            'modified_time' => '2026-10-20T08:30:00+02:00',
            'section' => 'Jeugd',
            'author' => 'Muriël de Graaf',
        ],
    ])
        ->and($head['structured_data'])->toMatchArray([
            '@type' => 'Article',
            'headline' => 'De open dag',
            'author' => [['@type' => 'Person', 'name' => 'Muriël de Graaf']],
        ])
        ->and(json_decode((string) json_encode(PageHead::of($article)), true))->toBe($head);
});

it('says noindex for an article google may not show, and leaves out an author that is gone', function (): void {
    $writer = Editor::factory()->create();
    $article = Page::factory()->article(newsOverview())->published()->noindex()->byAuthor($writer)->at('/nieuws/intern')->create();
    $writer->delete();

    $head = PageHead::of($article)->toArray();

    expect($head['robots'])->toBe('noindex')
        ->and($head['article'])->toHaveKey('author', null)
        ->and($head['structured_data'])->not->toHaveKey('author');
});
