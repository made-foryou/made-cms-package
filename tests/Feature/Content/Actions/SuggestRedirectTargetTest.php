<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\ListDeletedPages;
use Made\CmsPackage\Content\Actions\ListPages;
use Made\CmsPackage\Content\Actions\MakeRedirectSuggestionContext;
use Made\CmsPackage\Content\Actions\SuggestRedirectTarget;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectSuggestion;
use Made\CmsPackage\Content\Data\RedirectSuggestionContext;
use Made\CmsPackage\Content\Data\RedirectSuggestions;
use Made\CmsPackage\Content\Data\RedirectTargetSources;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectSuggestionReason;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Suggestions\RedirectTargetSource;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00:00'));

    $home = Page::factory()->published()->at('/')->create(['title' => 'Home', 'slug' => '']);
    $teams = Page::factory()->published()->at('/teams')->create(['title' => 'Onze teams', 'slug' => 'teams']);
    Page::factory()->published()->under($teams)->at('/teams/merwestad-1')->create(['title' => 'Merwestad 1', 'slug' => 'merwestad-1']);
    Page::factory()->published()->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);
    Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden', 'slug' => 'lid-worden']);
    Page::factory()->at('/jeugd')->create(['title' => 'Jeugd', 'slug' => 'jeugd']);
    $news = Page::factory()->published()->at('/nieuws')->create(['title' => 'Nieuws', 'slug' => 'nieuws']);
    Page::factory()->published()->under($news)->at('/nieuws/clubkampioenschappen-2024')->create(['title' => 'Clubkampioenschappen 2024', 'slug' => 'clubkampioenschappen-2024']);
    Page::factory()->published()->under($news)->at('/nieuws/najaarscompetitie')->create(['title' => 'Najaarscompetitie', 'slug' => 'najaarscompetitie']);

    $this->travelTo(CarbonImmutable::parse('2026-10-03 12:00:00'));
    Redirect::factory()->at('/teams-overzicht')->toPage($teams)->origin(RedirectOrigin::Moved)->fromPage($teams)->create();
    Redirect::factory()->at('/oude-site')->toUrl('https://archief.ttvmerwestad.nl')->origin(RedirectOrigin::Imported)->create();
    Redirect::factory()->at('/handmatig')->toPage($home)->create();

    $this->travelTo(CarbonImmutable::parse('2026-10-20 12:00:00'));
    $old = Page::factory()->published()->under($home)->at('/aanmelden')->create(['title' => 'Lid worden (oud)', 'slug' => 'aanmelden']);
    DeletePage::run($old);

    $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00:00'));
});

function redirectContext(): RedirectSuggestionContext
{
    return MakeRedirectSuggestionContext::run(
        ListPages::run(articles: true),
        ListDeletedPages::run(),
        Redirect::query()->with(['route', 'link', 'fromPage'])->get(),
    );
}

function suggested(string $path, int $choices = 0, ?RedirectSuggestionContext $context = null): RedirectSuggestions
{
    return SuggestRedirectTarget::run(PagePath::fromString($path), $context ?? redirectContext(), $choices);
}

/**
 * @return array{0: string|null, 1: string|null}
 */
function suggestedTarget(string $path): array
{
    $suggestion = suggested($path)->suggestion;

    return [$suggestion?->reason->value, $suggestion?->page?->path?->value ?? $suggestion?->url];
}

it('proposes the page an address above moved to, with the rest of the path when that page is there', function (): void {
    expect(suggestedTarget('/teams-overzicht/merwestad-1'))->toBe(['former_address', '/teams/merwestad-1'])
        ->and(suggestedTarget('/teams-overzicht/merwestad-3'))->toBe(['former_address', '/teams']);

    $former = suggested('/teams-overzicht/merwestad-3')->suggestion?->former;

    expect($former?->path->value)->toBe('/teams-overzicht')
        ->and($former?->origin)->toBe(RedirectOrigin::Moved)
        ->and($former?->until->toDateString())->toBe('2026-10-03');
});

it('proposes an article an address above moved to, but never an article by its name or as the page above', function (): void {
    useCollections();
    $overview = Page::factory()->published()->at('/actueel')->create(['title' => 'Actueel', 'slug' => 'actueel', 'type' => 'nieuwsoverzicht']);
    $article = Page::factory()->article($overview)->published()->at('/actueel/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);
    Redirect::factory()->at('/actueel-oud')->toPage($overview)->origin(RedirectOrigin::Moved)->fromPage($overview)->create();
    Redirect::factory()->at('/open-dag-2025')->toPage($article)->origin(RedirectOrigin::Moved)->fromPage($article)->create();

    expect(suggestedTarget('/actueel-oud/open-dag'))->toBe(['former_address', '/actueel/open-dag'])
        ->and(suggestedTarget('/open-dag-2025/fotos'))->toBe(['former_address', '/actueel/open-dag'])
        ->and(suggestedTarget('/open-dag'))->toBe(['home', '/'])
        ->and(suggestedTarget('/actueel/open-dag/fotos'))->toBe(['above', '/actueel']);
});

it('proposes the address of the former site an address above went to', function (): void {
    expect(suggestedTarget('/oude-site/agenda'))->toBe(['former_address', 'https://archief.ttvmerwestad.nl']);
});

it('proposes the page above a page in the bin that had the address, naming it', function (): void {
    $suggestion = suggested('/aanmelden/formulier')->suggestion;

    expect($suggestion?->reason)->toBe(RedirectSuggestionReason::FormerAddress)
        ->and($suggestion?->page?->path?->value)->toBe('/')
        ->and($suggestion?->former?->title)->toBe('Lid worden (oud)')
        ->and($suggestion?->former?->origin)->toBeNull()
        ->and($suggestion?->former?->until->toDateString())->toBe('2026-10-20');
});

it('passes a redirect made by hand and a former address whose page no visitor opens by', function (): void {
    Redirect::factory()->at('/jeugd-oud')->toPage(Page::query()->where('slug', 'jeugd')->sole())->origin(RedirectOrigin::Moved)->create();

    expect(suggestedTarget('/handmatig/iets'))->toBe(['home', '/'])
        ->and(suggestedTarget('/jeugd-oud/teams'))->toBe(['same_name', '/teams']);
});

it('proposes to ignore an address bots look for, unless the address has a history', function (string $path): void {
    $suggestion = suggested($path)->suggestion;

    expect($suggestion?->reason)->toBe(RedirectSuggestionReason::BotPath)
        ->and($suggestion?->ignores())->toBeTrue()
        ->and($suggestion?->page)->toBeNull();
})->with(['/wp-admin', '/wp-admin/install.php', '/.env']);

it('proposes to ignore an address the site adds to the ones bots look for', function (): void {
    config(['made-cms-package.address_hits.bot_paths' => ['/oude-feed']]);

    expect(suggestedTarget('/oude-feed'))->toBe(['bot_path', null]);
});

it('proposes a published page with the same name, also without the extension of a former site', function (string $path, string $target): void {
    expect(suggestedTarget($path))->toBe(['same_name', $target]);
})->with([
    'an old page of the former site' => ['/contact.html', '/contact'],
    'elsewhere on the site' => ['/info/contact', '/contact'],
    'an index page' => ['/lid-worden/index.php', '/lid-worden'],
    'capitals and dashes' => ['/Lid_Worden', '/lid-worden'],
]);

it('proposes a published page whose name looks like it, with the same numbers', function (): void {
    expect(suggestedTarget('/nieuws/2024/clubkampioenschappen'))->toBe(['similar_name', '/nieuws/clubkampioenschappen-2024'])
        ->and(suggestedTarget('/najaarscompetitei'))->toBe(['similar_name', '/nieuws/najaarscompetitie']);
});

it('proposes no page whose name differs in its numbers, more than a fifth, a draft or the home page', function (string $path, string $reason, string $target): void {
    expect(suggestedTarget($path))->toBe([$reason, $target]);
})->with([
    'another number' => ['/teams/merwestad-3', 'above', '/teams'],
    'too different' => ['/lid-worden-oud', 'home', '/'],
    'a draft' => ['/jeugd.html', 'home', '/'],
    'short names' => ['/con', 'home', '/'],
]);

it('proposes the published page above the address, else the home page', function (): void {
    expect(suggestedTarget('/teams/heren/merwestad-9'))->toBe(['above', '/teams'])
        ->and(suggestedTarget('/jeugd/a1'))->toBe(['home', '/'])
        ->and(suggestedTarget('/iets-heel-anders'))->toBe(['home', '/']);
});

it('proposes nothing without a published home page', function (): void {
    Page::query()->where('slug', '')->update(['status' => 'draft']);

    expect(suggested('/iets-heel-anders')->suggestion)->toBeNull();
});

it('offers other pages to choose, each once, without the proposal and with the home page last', function (): void {
    $suggestions = suggested('/teams-overzicht/merwestad-1', choices: 3);

    expect($suggestions->suggestion?->page?->path?->value)->toBe('/teams/merwestad-1')
        ->and(array_map(static fn (PageNode $page): ?string => $page->path?->value, $suggestions->choices))->toBe(['/teams', '/']);
});

it('offers at most as many pages as it is asked', function (): void {
    expect(suggested('/nieuws/2024/contact.html', choices: 1)->choices)->toHaveCount(1)
        ->and(suggested('/teams-overzicht/merwestad-1')->choices)->toBe([]);
});

it('passes by a proposal of any source that no visitor opens, or that is the address itself', function (): void {
    $teams = redirectContext()->page(PagePath::fromString('/teams'));

    app()->bind(RedirectTargetSources::class, static fn (): RedirectTargetSources => new RedirectTargetSources([
        new readonly class implements RedirectTargetSource
        {
            public function suggest(PagePath $path, RedirectSuggestionContext $context): ?RedirectSuggestion
            {
                return new RedirectSuggestion(RedirectSuggestionReason::SameName, url: 'mailto:info@example.com');
            }
        },
        new readonly class implements RedirectTargetSource
        {
            public function suggest(PagePath $path, RedirectSuggestionContext $context): ?RedirectSuggestion
            {
                return new RedirectSuggestion(RedirectSuggestionReason::SameName, url: $path->value);
            }
        },
        new readonly class($teams) implements RedirectTargetSource
        {
            public function __construct(private ?PageNode $teams) {}

            public function suggest(PagePath $path, RedirectSuggestionContext $context): ?RedirectSuggestion
            {
                return new RedirectSuggestion(RedirectSuggestionReason::Above, page: $this->teams);
            }
        },
    ]));

    expect(suggestedTarget('/iets'))->toBe(['above', '/teams']);
});

it('reads nothing once it has its context', function (): void {
    $context = redirectContext();
    DB::enableQueryLog();

    suggested('/teams-overzicht/merwestad-1', 3, $context);
    suggested('/contact.html', 3, $context);
    suggested('/wp-admin', 3, $context);

    expect(DB::getQueryLog())->toBe([]);
});
