<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\NewsSearch;
use Made\CmsPackage\Content\Enums\ArticleState;

it('shows every article without a text, a status or a switch', function (): void {
    expect((new NewsSearch)->isFiltered())->toBeFalse();
});

it('shows less than every article with a text, a status or a switch', function (NewsSearch $search): void {
    expect($search->isFiltered())->toBeTrue();
})->with([
    'a text' => fn (): NewsSearch => new NewsSearch(text: 'open dag'),
    'a status' => fn (): NewsSearch => new NewsSearch(states: [ArticleState::Planned]),
    'what asks attention' => fn (): NewsSearch => new NewsSearch(attention: true),
    'changes in a draft' => fn (): NewsSearch => new NewsSearch(changes: true),
    'the featured articles' => fn (): NewsSearch => new NewsSearch(featured: true),
    'a category' => fn (): NewsSearch => new NewsSearch(categories: ['jeugd']),
    'no category' => fn (): NewsSearch => new NewsSearch(categories: [NewsSearch::NO_CATEGORY]),
]);
