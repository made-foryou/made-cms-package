<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ListArticleChoices;
use Made\CmsPackage\Content\Data\ArticleChoice;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Tests\Fixtures\Collections\Valid\News;

beforeEach(function (): void {
    config(['app.url' => 'https://example.test']);
    useCollections();
});

/**
 * @param  list<ArticleChoice>  $choices
 * @return list<string>
 */
function choiceTitles(array $choices): array
{
    return array_map(static fn (ArticleChoice $choice): string => $choice->title, $choices);
}

it('lists the articles newest first, the drafts without a date last, with their address, word and date', function (): void {
    $overview = newsOverview();
    Page::factory()->article($overview)->published()->at('/nieuws/oud')->datedAt(now()->subMonth())->create(['title' => 'Oud']);
    Page::factory()->article($overview)->at('/nieuws/concept')->create(['title' => 'Concept']);
    $new = Page::factory()->article($overview)->published()->at('/nieuws/nieuw')->datedAt(now()->subDay())->create(['title' => 'Nieuw']);
    Page::factory()->published()->at('/over-ons')->create(['title' => 'Over ons']);

    $choices = ListArticleChoices::run(new News, '');

    expect(choiceTitles($choices))->toBe(['Nieuw', 'Oud', 'Concept'])
        ->and($choices[0]->id)->toBe($new->id)
        ->and($choices[0]->path?->value)->toBe('/nieuws/nieuw')
        ->and($choices[0]->state)->toBe(ArticleState::Live)
        ->and($choices[0]->datedAt?->toDateString())->toBe(now()->subDay()->toDateString())
        ->and($choices[2]->state)->toBe(ArticleState::Draft)
        ->and($choices[2]->datedAt)->toBeNull();
});

it('finds an article by its title or its address, whatever the capitals', function (): void {
    $overview = newsOverview();
    Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->datedAt(now()->subDay())->create(['title' => 'De *open* dag']);
    Page::factory()->article($overview)->published()->at('/nieuws/jeugd-kampioen')->datedAt(now()->subWeek())->create(['title' => 'Kampioen']);
    Page::factory()->article($overview)->published()->at('/nieuws/zomer')->datedAt(now()->subMonth())->create(['title' => 'Zomerstop']);

    expect(choiceTitles(ListArticleChoices::run(new News, 'OPEN')))->toBe(['De *open* dag'])
        ->and(choiceTitles(ListArticleChoices::run(new News, 'jeugd')))->toBe(['Kampioen'])
        ->and(ListArticleChoices::run(new News, 'tafeltennis'))->toBe([]);
});

it('lists at most the number it is asked for, and never a deleted article or one of another collection', function (): void {
    $overview = newsOverview();

    foreach (range(1, 4) as $day) {
        Page::factory()->article($overview)->published()->at('/nieuws/bericht-'.$day)->datedAt(now()->subDays($day))->create(['title' => 'Bericht '.$day]);
    }

    Page::factory()->article($overview)->published()->at('/nieuws/weg')->datedAt(now())->create(['title' => 'Weg'])->delete();
    Page::factory()->article($overview, 'blog')->published()->at('/nieuws/blog')->datedAt(now())->create(['title' => 'Blog']);

    expect(choiceTitles(ListArticleChoices::run(new News, '', limit: 3)))->toBe(['Bericht 1', 'Bericht 2', 'Bericht 3'])
        ->and(ListArticleChoices::run(new News, ''))->toHaveCount(4);
});
