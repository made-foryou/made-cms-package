<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\ChangeArticleDate;
use Made\CmsPackage\Content\Actions\CreateArticle;
use Made\CmsPackage\Content\Actions\CreateCategory;
use Made\CmsPackage\Content\Actions\PublishPage;
use Made\CmsPackage\Content\Actions\UpdateArticleBasics;
use Made\CmsPackage\Content\Actions\UpdateStrip;
use Made\CmsPackage\Content\Data\ArticleBasics;
use Made\CmsPackage\Content\Data\ArticleDate;
use Made\CmsPackage\Content\Data\NewArticle;
use Made\CmsPackage\Content\Data\NewCategory;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-14 10:00:00'));
    useCollections();
    newsOverview();
});

it('reads an article in from outside the CMS as the README shows, ending as a published article of an old day with an author and a category', function (): void {
    $writer = Editor::factory()->create();
    $category = CreateCategory::run(new NewCategory('nieuws', 'Jeugd'));

    // 1. The article, without an editor: its address under the overview page, the strips of defaults() in its draft.
    $article = CreateArticle::run(new NewArticle(collection: 'nieuws', title: 'Kampioen!', summary: 'Het eerste team werd kampioen.'));

    // 2. The strips: fill the one the collection started with (or add more with AddStrip).
    $strip = $article->draft_strips[0];
    UpdateStrip::run($article, $strip['id'], [
        'kop' => 'Kampioen!',
        'intro' => 'Het eerste team werd kampioen.',
        'knoppen' => [['tekst' => 'Alle uitslagen', 'gaat_naar' => ['url' => 'https://example.com/uitslagen']]],
    ], chooseLevels: false);

    // 3. Publish; the article is dated today.
    PublishPage::run($article);

    // 4. The day it appeared on the old site: today or earlier, the time of day stays that of the import.
    ChangeArticleDate::run($article, new ArticleDate(CarbonImmutable::parse('2024-05-04')));

    // 5. The author and the category.
    UpdateArticleBasics::run($article, new ArticleBasics(title: 'Kampioen!', slug: null, authorId: $writer->id, authorShown: true, categoryId: $category->id));

    $stored = Page::query()->with('route')->findOrFail($article->id);

    expect($stored->status)->toBe(PageStatus::Published)
        ->and($stored->route?->path)->toBe('/nieuws/kampioen')
        ->and($stored->dated_at?->toDateTimeString())->toBe('2024-05-04 10:00:00')
        ->and($stored->author_id)->toBe($writer->id)
        ->and($stored->category_id)->toBe($category->id)
        ->and($stored->strips[0]['values']['kop'] ?? null)->toBe('Kampioen!');
});
