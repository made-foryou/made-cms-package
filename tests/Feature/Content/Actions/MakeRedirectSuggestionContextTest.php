<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\ListDeletedPages;
use Made\CmsPackage\Content\Actions\ListPages;
use Made\CmsPackage\Content\Actions\MakeRedirectSuggestionContext;
use Made\CmsPackage\Content\Data\FormerAddress;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

it('knows the published pages, also under a draft, and the addresses pages left, without reading anything', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-01 10:00:00'));
    $draft = Page::factory()->at('/jeugd')->create(['slug' => 'jeugd']);
    $team = Page::factory()->published()->under($draft)->at('/jeugd/a1')->create(['slug' => 'a1']);
    $removed = Page::factory()->published()->at('/aanmelden')->create(['title' => 'Lid worden (oud)', 'slug' => 'aanmelden']);
    Redirect::factory()->at('/a1-oud')->toPage($team)->origin(RedirectOrigin::Moved)->fromPage($team)->create();
    Redirect::factory()->at('/poster')->toPage($team)->create();
    DeletePage::run($removed);

    $tree = ListPages::run();
    $deleted = ListDeletedPages::run();
    $redirects = Redirect::query()->with(['route', 'link', 'fromPage'])->get();
    DB::enableQueryLog();

    $context = MakeRedirectSuggestionContext::run($tree, $deleted, $redirects);

    expect(DB::getQueryLog())->toBe([])
        ->and(array_keys($context->pages))->toBe(['/jeugd/a1'])
        ->and(array_map(static fn (FormerAddress $former): array => [$former->path->value, $former->origin, $former->page?->id, $former->title], $context->formerAddressesAt(PagePath::fromString('/a1-oud'))))
        ->toBe([['/a1-oud', RedirectOrigin::Moved, $team->id, $team->title]])
        ->and($context->formerAddressesAt(PagePath::fromString('/poster')))->toBe([])
        ->and($context->formerAddressesAt(PagePath::fromString('/aanmelden/x'))[0]->title)->toBe('Lid worden (oud)');
});

it('keeps the published articles apart from the pages, and leads a former address to an article', function (): void {
    useCollections();
    $overview = newsOverview();
    $article = Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);
    Page::factory()->article($overview)->at('/nieuws/concept')->create(['slug' => 'concept']);
    Redirect::factory()->at('/open-dag-oud')->toPage($article)->origin(RedirectOrigin::Moved)->fromPage($article)->create();

    $context = MakeRedirectSuggestionContext::run(
        ListPages::run(articles: true),
        ListDeletedPages::run(),
        Redirect::query()->with(['route', 'link', 'fromPage'])->get(),
    );

    expect(array_keys($context->pages))->toBe(['/nieuws'])
        ->and(array_keys($context->articles))->toBe(['/nieuws/open-dag'])
        ->and($context->page(PagePath::fromString('/nieuws/open-dag'))?->id)->toBe($article->id)
        ->and($context->page(PagePath::fromString('/nieuws'))?->id)->toBe($overview->id)
        ->and($context->publishedAbove(PagePath::fromString('/nieuws/open-dag/fotos'))?->id)->toBe($overview->id)
        ->and($context->formerAddressesAt(PagePath::fromString('/open-dag-oud'))[0]->page?->id)->toBe($article->id);
});
