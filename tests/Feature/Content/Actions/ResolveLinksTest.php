<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Actions\ResolveLinks;
use Made\CmsPackage\Content\Data\LinkReplacement;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Tests\Fixtures\Strips\Questions;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Hero;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    useStripTypes();
});

it('makes every link of both versions of a page a destination, with how it opens there only where that differs', function (): void {
    $target = Page::factory()->published()->at('/over-ons')->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Bond', 'link' => ['url' => 'https://www.nttb.nl', 'new_tab' => true]]], id: 'a')])
        ->withDraft([storedStrip('hero', ['knoppen' => [['id' => 'k1', 'tekst' => 'Over ons', 'gaat_naar' => ['page' => $target->id, 'new_tab' => true, 'rel' => []]]]], id: 'a')])
        ->create();

    ResolveLinks::run($page);

    $bond = Link::query()->where('url', 'https://www.nttb.nl')->sole();
    $about = Link::query()->where('page_id', $target->id)->sole();

    expect($page->strips[0]['values']['actie'])->toBe(['text' => 'Bond', 'link' => ['link' => $bond->id]])
        ->and($page->draft_strips[0]['values']['knoppen'][0]['gaat_naar'])->toBe(['link' => $about->id, 'new_tab' => true])
        ->and($page->isDirty(['strips', 'draft_strips']))->toBeTrue();
});

it('leaves a destination, a link it cannot make one, and a strip whose type left the catalogue as they are', function (): void {
    $link = Link::factory()->create();
    $strips = [
        storedStrip('hero', ['knoppen' => [['id' => 'k1', 'tekst' => 'Een', 'gaat_naar' => ['link' => $link->id]], ['id' => 'k2', 'tekst' => 'Weg', 'gaat_naar' => ['page' => missingId()]]]], id: 'a'),
        storedStrip('oud', ['knop' => ['url' => '/oud']], id: 'b'),
    ];
    $page = Page::factory()->published()->withStrips($strips)->create();

    ResolveLinks::run($page);

    expect($page->isDirty())->toBeFalse()
        ->and(Link::query()->count())->toBe(1);
});

it('replaces a destination by another in both versions, in a button and in the items of a list', function (): void {
    $gone = Page::factory()->published()->at('/locatie')->create();
    $home = Page::factory()->published()->at('/')->create();
    $from = Link::factory()->toPage($gone)->create()->refresh();
    $to = Link::factory()->toPage($home)->create()->refresh();
    $other = Link::factory()->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Route', 'link' => ['link' => $from->id]], 'knoppen' => [['id' => 'k1', 'tekst' => 'Bond', 'gaat_naar' => ['link' => $other->id]]]], id: 'a')])
        ->withDraft([storedStrip('hero', ['knoppen' => [['id' => 'k1', 'tekst' => 'Route', 'gaat_naar' => ['link' => $from->id]], ['id' => 'k2', 'tekst' => 'Bond', 'gaat_naar' => ['link' => $other->id]]]], id: 'a')])
        ->create();

    ResolveLinks::run($page, new LinkReplacement([$from], $to));

    expect($page->strips[0]['values']['actie'])->toBe(['text' => 'Route', 'link' => ['link' => $to->id]])
        ->and($page->strips[0]['values']['knoppen'][0]['gaat_naar'])->toBe(['link' => $other->id])
        ->and($page->draft_strips[0]['values']['knoppen'][0]['gaat_naar'])->toBe(['link' => $to->id])
        ->and($page->draft_strips[0]['values']['knoppen'][1]['gaat_naar'])->toBe(['link' => $other->id]);
});

it('keeps how a link opens at its place, as a difference from the destination that replaces it only where it differs', function (): void {
    $from = Link::factory()->create(['new_tab' => true])->refresh();
    $to = Link::factory()->toPage(Page::factory()->published()->at('/')->create())->create()->refresh();
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['knoppen' => [
        ['id' => 'k1', 'tekst' => 'Zoals de bestemming', 'gaat_naar' => ['link' => $from->id]],
        ['id' => 'k2', 'tekst' => 'Eigen keuze', 'gaat_naar' => ['link' => $from->id, 'new_tab' => false, 'rel' => ['nofollow']]],
    ]], id: 'a')])->create();

    ResolveLinks::run($page, new LinkReplacement([$from], $to));

    expect($page->strips[0]['values']['knoppen'][0]['gaat_naar'])->toBe(['link' => $to->id, 'new_tab' => true])
        ->and($page->strips[0]['values']['knoppen'][1]['gaat_naar'])->toBe(['link' => $to->id, 'rel' => ['nofollow']]);
});

it('lets a place follow the default of the destination that replaces it and keeps what the place chose, when asked', function (): void {
    $from = Link::factory()->create(['url' => 'https://old.example.org', 'new_tab' => true, 'sponsored' => true])->refresh();
    $to = Link::factory()->create(['url' => 'https://new.example.org', 'new_tab' => false])->refresh();
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['knoppen' => [
        ['id' => 'k1', 'tekst' => 'Zoals de bestemming', 'gaat_naar' => ['link' => $from->id]],
        ['id' => 'k2', 'tekst' => 'Eigen keuze', 'gaat_naar' => ['link' => $from->id, 'new_tab' => false, 'rel' => ['nofollow']]],
        ['id' => 'k3', 'tekst' => 'Eigen keuze, nu gelijk', 'gaat_naar' => ['link' => $from->id, 'new_tab' => false]],
    ]], id: 'a')])->create();

    ResolveLinks::run($page, new LinkReplacement([$from], $to, keepsOpening: false));

    expect(array_column($page->strips[0]['values']['knoppen'], 'gaat_naar'))->toBe([
        ['link' => $to->id],
        ['link' => $to->id, 'new_tab' => false, 'rel' => ['nofollow']],
        ['link' => $to->id, 'new_tab' => false],
    ]);
});

it('drops what a place chose that the destination replacing it cannot do', function (string $kind, array $after): void {
    $from = Link::factory()->create(['url' => 'https://old.example.org'])->refresh();
    $to = ResolveLink::run(LinkTarget::from(match ($kind) {
        'page' => ['page' => Page::factory()->published()->at('/contact')->create()->id],
        default => ['email' => 'info@example.org'],
    }));
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['knoppen' => [
        ['id' => 'k1', 'tekst' => 'Eigen keuze', 'gaat_naar' => ['link' => $from->id, 'new_tab' => true, 'rel' => ['nofollow']]],
    ]], id: 'a')])->create();

    ResolveLinks::run($page, new LinkReplacement([$from], $to, keepsOpening: false));

    expect($page->strips[0]['values']['knoppen'][0]['gaat_naar'])->toBe(['link' => $to->id, ...$after]);
})->with([
    'a page has no rel' => ['page', ['new_tab' => true]],
    'an email address opens no tab' => ['email', []],
]);

it('leaves a strip whose type left the catalogue as it is when it replaces a destination', function (): void {
    $from = Link::factory()->create()->refresh();
    $to = Link::factory()->create()->refresh();
    $page = Page::factory()->published()->withStrips([storedStrip('oud', ['knop' => ['link' => $from->id]], id: 'b')])->create();

    ResolveLinks::run($page, new LinkReplacement([$from], $to));

    expect($page->isDirty())->toBeFalse();
});

it('makes every link in a text a destination, in both versions and in a list, and leaves the words around it alone', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Hero, new Questions]));
    $target = Page::factory()->published()->at('/over-ons')->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['tekst' => '<p>Lees <a href="/over-ons">wie <em>we</em> zijn</a> of <a href="https://www.nttb.nl">de bond</a>.</p>'], id: 'a')])
        ->withDraft([storedStrip('vragen', ['vragen' => [['id' => 'v1', 'vraag' => 'Wie?', 'antwoord' => "<p><a data-cms-page=\"{$target->id}\" data-cms-new-tab=\"true\" data-cms-rel=\"\">Over ons</a></p>"]]], id: 'b')])
        ->create();

    ResolveLinks::run($page);

    $about = Link::query()->where('page_id', $target->id)->sole();
    $bond = Link::query()->where('url', 'https://www.nttb.nl')->sole();

    expect($page->strips[0]['values']['tekst'])->toBe("<p>Lees <a data-cms-link=\"{$about->id}\">wie <em>we</em> zijn</a> of <a data-cms-link=\"{$bond->id}\">de bond</a>.</p>")
        ->and($page->draft_strips[0]['values']['vragen'][0]['antwoord'])->toBe("<p><a data-cms-link=\"{$about->id}\" data-cms-new-tab=\"true\">Over ons</a></p>");
});

it('leaves a text as it is when none of its links can be a destination', function (): void {
    $link = Link::factory()->create();
    $page = Page::factory()->published()->withStrips([storedStrip('hero', [
        'tekst' => "<p class=\"intro\"><a data-cms-link=\"{$link->id}\">Een</a> <a href=\"lid-worden\">Twee</a> <a name=\"top\">Drie</a></p>",
    ], id: 'a')])->create();

    ResolveLinks::run($page);

    expect($page->isDirty())->toBeFalse();
});

it('replaces a destination in a text by another', function (): void {
    $from = Link::factory()->create(['new_tab' => true])->refresh();
    $to = Link::factory()->create(['new_tab' => false])->refresh();
    $page = Page::factory()->published()->withStrips([storedStrip('hero', [
        'tekst' => "<p><a data-cms-link=\"{$from->id}\">Een</a> <a data-cms-link=\"{$to->id}\">Twee</a></p>",
    ], id: 'a')])->create();

    ResolveLinks::run($page, new LinkReplacement([$from], $to));

    expect($page->strips[0]['values']['tekst'])->toBe("<p><a data-cms-link=\"{$to->id}\" data-cms-new-tab=\"true\">Een</a> <a data-cms-link=\"{$to->id}\">Twee</a></p>");
});

it('makes a strip, an address with its anchor and a bare anchor on the page itself a destination of that strip', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Hero, new Questions]));
    $target = Page::factory()->published()->at('/lid-worden')->withStrips([storedStrip('vragen', id: 'v')])->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', [
            'actie' => ['text' => 'Aanmelden', 'link' => ['page' => $target->id, 'strip' => 'v']],
            'tekst' => '<p><a href="https://ttvmerwestad.nl/lid-worden#vragen">Vragen</a> en <a href="#hero">naar boven</a> of <a href="#elders">elders</a>.</p>',
        ], id: 'a')])
        ->create();

    ResolveLinks::run($page);

    $questions = Link::query()->where('strip_id', 'v')->sole();
    $top = Link::query()->where('strip_id', 'a')->sole();
    $elsewhere = Link::query()->where('url', '#elders')->sole();

    expect([$questions->page_id, $top->page_id])->toBe([$target->id, $page->id])
        ->and($page->strips[0]['values']['actie'])->toBe(['text' => 'Aanmelden', 'link' => ['link' => $questions->id]])
        ->and($page->strips[0]['values']['tekst'])->toBe("<p><a data-cms-link=\"{$questions->id}\">Vragen</a> en <a data-cms-link=\"{$top->id}\">naar boven</a> of <a data-cms-link=\"{$elsewhere->id}\">elders</a>.</p>");
});
