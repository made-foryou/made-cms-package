<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DeletePage;
use Made\CmsPackage\Content\Actions\OpenRedirectsOverview;
use Made\CmsPackage\Content\Actions\UpdatePage;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\NotFoundDoor;
use Made\CmsPackage\Content\Data\PageChanges;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectRow;
use Made\CmsPackage\Content\Data\RedirectSearch;
use Made\CmsPackage\Content\Data\RedirectsOverview;
use Made\CmsPackage\Content\Data\ReferringPage;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Enums\RedirectFilter;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectStanding;
use Made\CmsPackage\Content\Enums\RedirectSuggestionReason;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    app()->instance(SitePrefixes::class, new SitePrefixes(['']));
    $this->travelTo(CarbonImmutable::parse('2026-10-03 12:00:00'));

    Page::factory()->published()->at('/')->create(['title' => 'Home', 'slug' => '']);
    $this->joining = Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden', 'slug' => 'lid-worden']);
    $this->times = Page::factory()->published()->at('/trainingstijden')->create(['title' => 'Trainingstijden', 'slug' => 'trainingstijden']);
    Page::factory()->published()->at('/contact')->create(['title' => 'Contact', 'slug' => 'contact']);
    $teams = Page::factory()->published()->at('/teams')->create(['title' => 'Onze teams', 'slug' => 'teams']);
    $draft = Page::factory()->at('/jeugd')->create(['title' => 'Jeugd', 'slug' => 'jeugd']);
    $old = Page::factory()->published()->at('/lid-worden-oud-pagina')->create(['title' => 'Lid worden (oud)', 'slug' => 'lid-worden-oud-pagina']);
    $binned = Page::factory()->published()->at('/weg')->create(['title' => 'Weg', 'slug' => 'weg']);

    Redirect::factory()->at('/trainingen')->toPage($this->times)->origin(RedirectOrigin::Moved)->fromPage($this->times)->create(['last_used_at' => '2026-11-27 18:00:00']);
    Redirect::factory()->at('/over')->toUrl('https://www.nttb.nl')->origin(RedirectOrigin::Imported)->create();
    $this->travelTo(CarbonImmutable::parse('2026-10-20 12:00:00'));
    DeletePage::run($old, $this->joining->id);
    $this->editor = Editor::factory()->create();
    Redirect::factory()->at('/inschrijven')->toUrl('/lid-worden-oud-pagina')->create(['created_by' => $this->editor->id]);
    Redirect::factory()->at('/zomeractie')->toPage($this->joining)->temporary('2026-08-31')->create();
    Redirect::factory()->at('/jeugd-oud')->toPage($draft)->create();
    Redirect::factory()->at('/heen')->toUrl('/terug')->create();
    Redirect::factory()->at('/terug')->toUrl('/heen')->create();
    Redirect::factory()->at('/naar-weg')->toPage($binned)->create();
    $this->travelTo(CarbonImmutable::parse('2025-01-01 12:00:00'));
    Redirect::factory()->at('/poster')->toPage($teams)->create();
    $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00:00'));
    $binned->delete();
    $binned->route()->delete();

    $hit = static fn (string $path, HitOutcome $outcome, int $daysAgo, VisitSource $source, int $hits, string $referrer = '') => AddressHit::factory()->at($path)->outcome($outcome)->daysAgo($daysAgo)->from($source, $referrer)->hits($hits)->create();
    $hit('/trainingen', HitOutcome::Redirected, 3, VisitSource::Google, 58);
    $hit('/trainingen', HitOutcome::Redirected, 40, VisitSource::Google, 9);
    $hit('/zomeractie', HitOutcome::NotFound, 2, VisitSource::Direct, 41);

    NotFoundPath::factory()->at('/contact.html')->seen(CarbonImmutable::parse('2026-11-01 10:00:00'), CarbonImmutable::parse('2026-11-27 10:00:00'))->create();
    $hit('/contact.html', HitOutcome::NotFound, 1, VisitSource::Google, 2);
    $hit('/contact.html', HitOutcome::NotFound, 2, VisitSource::Internal, 3, '/trainingstijden');
    NotFoundPath::factory()->at('/wp-admin')->seen(CarbonImmutable::parse('2026-11-20 10:00:00'))->create();
    $hit('/wp-admin', HitOutcome::NotFound, 8, VisitSource::Bot, 31);
    NotFoundPath::factory()->at('/teams/merwestad-3')->seen(CarbonImmutable::parse('2026-11-25 10:00:00'))->create();
    $hit('/teams/merwestad-3', HitOutcome::NotFound, 3, VisitSource::Direct, 6);
    NotFoundPath::factory()->at('/heel-oud')->seen(CarbonImmutable::parse('2026-09-01 10:00:00'))->create();
    NotFoundPath::factory()->at('/xmlrpc.php')->seen(CarbonImmutable::parse('2026-10-01 10:00:00'), CarbonImmutable::parse('2026-11-20 10:00:00'))->ignoredAt(CarbonImmutable::parse('2026-11-02 15:00:00'))->create();
    $hit('/xmlrpc.php', HitOutcome::NotFound, 27, VisitSource::Bot, 5);
    $hit('/xmlrpc.php', HitOutcome::NotFound, 26, VisitSource::Bot, 4);
    $hit('/xmlrpc.php', HitOutcome::NotFound, 8, VisitSource::Bot, 3);

    $link = Link::factory()->create(['target_key' => LinkTarget::from(['url' => '/contact.html'])?->key(), 'url' => '/contact.html']);
    LinkUsage::factory()->create(['link_id' => $link->id, 'page_id' => $this->times->id]);
});

function openRedirects(?RedirectFilter $filter = null, ?int $door = null, ?int $redirect = null, bool $new = false): RedirectsOverview
{
    return OpenRedirectsOverview::run(new RedirectSearch($filter, $door, $redirect, $new));
}

function redirectRowAt(string $path, ?RedirectsOverview $overview = null): RedirectRow
{
    foreach (($overview ?? openRedirects(RedirectFilter::Redirects))->redirects as $row) {
        if ($row->from->value === $path) {
            return $row;
        }
    }

    throw new LogicException("No redirect at [{$path}].");
}

it('lists the dead doors of the last 30 days, the urgent and the most visited first, each with a proposal, and those only bots tried apart', function (): void {
    $overview = openRedirects();
    $rows = static fn (array $doors): array => array_map(static fn (NotFoundDoor $door): array => [$door->path->value, $door->severity, $door->hits(), $door->people(), $door->suggestion?->reason], $doors);

    expect($rows($overview->doors))->toBe([
        ['/contact.html', AttentionSeverity::High, 5, 5, RedirectSuggestionReason::SameName],
        ['/teams/merwestad-3', AttentionSeverity::Medium, 6, 6, RedirectSuggestionReason::Above],
    ])->and($overview->doors[0]->suggestion?->page?->path?->value)->toBe('/contact')
        ->and($rows($overview->botDoors))->toBe([
            ['/wp-admin', AttentionSeverity::Low, 31, 0, RedirectSuggestionReason::BotPath],
        ]);
});

it('never opens a dead door only bots tried by itself, only when it is asked for', function (): void {
    NotFoundPath::query()->whereIn('path', ['/contact.html', '/teams/merwestad-3'])->delete();
    $wordpress = NotFoundPath::query()->where('path', '/wp-admin')->sole();

    expect(openRedirects()->door)->toBeNull()
        ->and(openRedirects()->doorCount)->toBe(0)
        ->and(openRedirects()->botDoors)->toHaveCount(1)
        ->and(openRedirects(door: $wordpress->id)->door?->door->path->value)->toBe('/wp-admin');
});

it('shows no dead doors only bots tried when the filter shows only redirects', function (): void {
    expect(openRedirects(RedirectFilter::Redirects)->botDoors)->toBe([])
        ->and(openRedirects(RedirectFilter::Chains)->botDoors)->toBe([]);
});

it('proposes the article an address moved to for a dead door below the former address of its overview', function (): void {
    useCollections();
    $overview = Page::factory()->published()->at('/actueel')->create(['title' => 'Actueel', 'slug' => 'actueel', 'type' => 'nieuwsoverzicht']);
    $article = Page::factory()->article($overview)->published()->at('/actueel/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);
    Redirect::factory()->at('/nieuws-oud')->toPage($overview)->origin(RedirectOrigin::Moved)->fromPage($overview)->create();
    NotFoundPath::factory()->at('/nieuws-oud/open-dag')->seen(CarbonImmutable::parse('2026-11-25 10:00:00'))->create();
    AddressHit::factory()->at('/nieuws-oud/open-dag')->outcome(HitOutcome::NotFound)->daysAgo(3)->from(VisitSource::Google, '')->hits(4)->create();

    $door = collect(openRedirects()->doors)->first(static fn (NotFoundDoor $door): bool => $door->path->value === '/nieuws-oud/open-dag');

    expect($door?->suggestion?->reason)->toBe(RedirectSuggestionReason::FormerAddress)
        ->and($door?->suggestion?->page?->id)->toBe($article->id);
});

it('lists the ignored addresses with how often they were asked for since', function (): void {
    $ignored = openRedirects()->ignored;

    expect($ignored)->toHaveCount(1)
        ->and($ignored[0]->path->value)->toBe('/xmlrpc.php')
        ->and($ignored[0]->ignoredAt->toDateString())->toBe('2026-11-02')
        ->and($ignored[0]->hitsSince)->toBe(7);
});

it('says of every redirect whether it sends its visitors on, and else why not', function (string $path, RedirectStanding $standing): void {
    expect(redirectRowAt($path)->standing)->toBe($standing);
})->with([
    ['/trainingen', RedirectStanding::Works],
    ['/over', RedirectStanding::Works],
    ['/lid-worden-oud-pagina', RedirectStanding::Works],
    ['/inschrijven', RedirectStanding::Chain],
    ['/zomeractie', RedirectStanding::Expired],
    ['/jeugd-oud', RedirectStanding::Draft],
    ['/heen', RedirectStanding::Loops],
    ['/naar-weg', RedirectStanding::InBin],
    ['/poster', RedirectStanding::Works],
]);

it('says where a redirect points and where it ends, how it came about and how much it was used', function (): void {
    $moved = redirectRowAt('/trainingen');
    $deleted = redirectRowAt('/lid-worden-oud-pagina');
    $chain = redirectRowAt('/inschrijven');
    $expired = redirectRowAt('/zomeractie');

    expect([$moved->destination->page?->path?->value, $moved->origin, $moved->uses, $moved->lastUsedAt?->toDateString(), $moved->idle])->toBe(['/trainingstijden', RedirectOrigin::Moved, 58, '2026-11-27', false])
        ->and([$moved->formerTitle, $moved->createdAt->toDateString()])->toBe(['Trainingstijden', '2026-10-03'])
        ->and([$deleted->origin, $deleted->formerTitle, $deleted->destination->page?->title])->toBe([RedirectOrigin::Deleted, 'Lid worden (oud)', 'Lid worden'])
        ->and([$chain->destination->url, $chain->end->page?->path?->value, array_map(static fn (PagePath $hop): string => $hop->value, $chain->hops), $chain->createdBy])
        ->toBe(['/lid-worden-oud-pagina', '/lid-worden', ['/lid-worden-oud-pagina'], $this->editor->id])
        ->and([$expired->endsOn?->toDateString(), $expired->notFound])->toBe(['2026-08-31', 41])
        ->and(redirectRowAt('/over')->destination->url)->toBe('https://www.nttb.nl')
        ->and(redirectRowAt('/naar-weg')->destination->deleted?->title)->toBe('Weg')
        ->and(redirectRowAt('/poster')->idle)->toBeTrue();
});

it('counts the dead doors but those only bots tried, the chains, the redirects that do not work and all redirects', function (): void {
    $overview = openRedirects();

    expect([$overview->doorCount, $overview->chainCount, $overview->brokenCount, $overview->redirectCount])->toBe([2, 1, 5, 10])
        ->and($overview->filter)->toBe(RedirectFilter::Doors)
        ->and(array_map(static fn (RedirectRow $row): string => $row->from->value, $overview->redirects))
        ->toBe(['/heen', '/inschrijven', '/jeugd-oud', '/lid-worden-oud-pagina', '/naar-weg', '/over', '/poster', '/terug', '/trainingen', '/zomeractie']);
});

it('shows only the chains, the redirects that do not work, or the redirects without the dead doors', function (RedirectFilter $filter, array $paths): void {
    $overview = openRedirects($filter);

    expect($overview->filter)->toBe($filter)
        ->and($overview->doors)->toBe([])
        ->and(array_map(static fn (RedirectRow $row): string => $row->from->value, $overview->redirects))->toBe($paths);
})->with([
    'chains' => [RedirectFilter::Chains, ['/inschrijven']],
    'not working' => [RedirectFilter::Broken, ['/heen', '/jeugd-oud', '/naar-weg', '/terug', '/zomeractie']],
]);

it('counts a redirect to an address the check found broken as one that does not work', function (): void {
    $forum = Link::factory()->checked(LinkCheckStatus::Broken, LinkProblem::Dns, failures: 2)
        ->create(['url' => 'https://oud-forum.example', 'target_key' => LinkTarget::from(['url' => 'https://oud-forum.example'])?->key()]);
    Redirect::factory()->at('/forum')->create(['link_id' => $forum->id]);
    Redirect::factory()->at('/facebook')->create(['link_id' => Link::factory()->checked(LinkCheckStatus::CannotCheck, LinkProblem::Refused, status: 403)->create()->id]);

    $overview = openRedirects(RedirectFilter::Broken);
    $row = redirectRowAt('/forum', $overview);

    expect($row->standing)->toBe(RedirectStanding::Broken)
        ->and([$row->end->check, $row->end->problem])->toBe([LinkCheckStatus::Broken, LinkProblem::Dns])
        ->and($overview->brokenCount)->toBe(6)
        ->and(redirectRowAt('/facebook')->standing)->toBe(RedirectStanding::Works);
});

it('gives way to the dead doors when a filter finds nothing', function (): void {
    Redirect::query()->whereRelation('route', 'path', '/inschrijven')->delete();

    expect(openRedirects(RedirectFilter::Chains)->filter)->toBe(RedirectFilter::Doors);
});

it('opens the first dead door with where its visitors came from and the pages whose links follow', function (): void {
    $panel = openRedirects()->door;

    expect($panel?->door->path->value)->toBe('/contact.html')
        ->and(array_map(static fn ($referrer): array => [$referrer->path->value, $referrer->page?->title, $referrer->hits], $panel->referrers ?? []))->toBe([['/trainingstijden', 'Trainingstijden', 3]])
        ->and(array_map(static fn (ReferringPage $page): string => $page->title, $panel->references->pages ?? []))->toBe(['Trainingstijden'])
        ->and($panel?->suggestions->suggestion?->page?->path?->value)->toBe('/contact')
        ->and(array_map(static fn (PageNode $page): ?string => $page->path?->value, $panel->suggestions->choices ?? []))->toBe(['/']);
});

it('opens the dead door or redirect asked for, the new form, or nothing when nothing is open', function (): void {
    $wordpress = NotFoundPath::query()->where('path', '/wp-admin')->sole();
    $chain = redirectRowAt('/inschrijven');

    expect(openRedirects(door: $wordpress->id)->door?->door->path->value)->toBe('/wp-admin')
        ->and(openRedirects(redirect: $chain->id)->redirect?->from->value)->toBe('/inschrijven')
        ->and(openRedirects(redirect: $chain->id)->door)->toBeNull()
        ->and(openRedirects(new: true)->door)->toBeNull()
        ->and(openRedirects(new: true)->new)->toBeTrue()
        ->and(openRedirects(door: 999_999)->door?->door->path->value)->toBe('/contact.html')
        ->and(openRedirects(redirect: 999_999)->redirect)->toBeNull()
        ->and(openRedirects(RedirectFilter::Chains)->redirect?->from->value)->toBe('/inschrijven')
        ->and(openRedirects(RedirectFilter::Redirects)->redirect?->from->value)->toBe('/heen')
        ->and(openRedirects(RedirectFilter::Redirects)->door)->toBeNull();

    NotFoundPath::query()->delete();

    expect(openRedirects()->door)->toBeNull();
});

it('reads the screen with the same number of queries, however many doors and redirects there are', function (): void {
    $count = 0;
    DB::listen(static function (QueryExecuted $query) use (&$count): void {
        $count++;
    });

    openRedirects();
    $few = $count;

    foreach (range(1, 15) as $number) {
        NotFoundPath::factory()->at("/oud-{$number}")->create();
        Redirect::factory()->at("/kort-{$number}")->toUrl('/kort-'.($number + 1))->create();
    }

    $count = 0;
    openRedirects();

    expect($count)->toBe($few);
});

it('knows a redirect to an article of a collection as one that works', function (): void {
    $overview = newsOverview('/blog');
    Page::factory()->article($overview)->published()->at('/blog/open-dag')->create(['slug' => 'open-dag']);

    UpdatePage::run($overview, new PageChanges(title: 'Nieuws', slug: 'nieuws-en-blog', parentId: null, inMenu: true));

    $row = redirectRowAt('/blog/open-dag');

    expect($row->standing)->toBe(RedirectStanding::Works)
        ->and($row->destination->page?->path?->value)->toBe('/nieuws-en-blog/open-dag');
});
