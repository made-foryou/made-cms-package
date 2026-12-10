<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\FindArticleOverviewPage;
use Made\CmsPackage\Content\Models\Page;

it('finds the overview page of the collection of an article', function (): void {
    useCollections();
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create();

    expect(FindArticleOverviewPage::run($article)?->id)->toBe($overview->id);
});

it('finds the overview page there is now, also when the article hung under another one', function (): void {
    useCollections();
    $former = newsOverview();
    $article = Page::factory()->article($former)->at('/nieuws/open-dag')->create();
    $former->forceFill(['type' => null])->save();
    $overview = newsOverview('/actueel');

    expect(FindArticleOverviewPage::run($article)?->id)->toBe($overview->id);
});

it('finds nothing for a page of the tree, without an overview page or for a collection the site dropped', function (): void {
    useCollections();
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->at('/nieuws/open-dag')->create();

    expect(FindArticleOverviewPage::run($overview))->toBeNull();

    useCollectionsWith();

    expect(FindArticleOverviewPage::run($article))->toBeNull();

    useCollections();
    $overview->forceFill(['type' => null])->save();

    expect(FindArticleOverviewPage::run($article))->toBeNull();
});
