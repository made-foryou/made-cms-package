<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Attention\BrokenLinkSource;
use Made\CmsPackage\Content\Data\AttentionContext;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
});

/**
 * A page whose working copy holds a hero "Competitie" (strip c) and a hero "Teams" (strip t).
 */
function pageWithTwoHeroes(bool $draft = false): Page
{
    $strips = [storedStrip('hero', ['kop' => 'Competitie'], id: 'c'), storedStrip('hero', ['kop' => 'Teams'], id: 't')];
    $factory = Page::factory()->published()->withStrips($draft ? [] : $strips);

    return ($draft ? $factory->withDraft($strips) : $factory)->create();
}

function brokenAddress(string $url = '/competitie-2024', LinkProblem $problem = LinkProblem::NotFound): Link
{
    return Link::factory()->checked(LinkCheckStatus::Broken, $problem, failures: 2)->create([
        'url' => $url,
        'target_key' => LinkTarget::from(['url' => $url])?->key(),
    ]);
}

function placeOf(Page $page, Link $link, string $strip, UsageVersion $version = UsageVersion::Published, string $field = 'actie.link'): void
{
    LinkUsage::factory()->create(['page_id' => $page->id, 'link_id' => $link->id, 'strip_id' => $strip, 'version' => $version, 'field' => $field]);
}

function brokenLinks(Page $page): array
{
    return app(BrokenLinkSource::class)->items($page->fresh() ?? $page, new AttentionContext);
}

it('says a link on the page is broken, which, why and in which strip', function (): void {
    $page = pageWithTwoHeroes();
    placeOf($page, brokenAddress(), 'c');

    expect(brokenLinks($page))->toEqual([
        new AttentionItem(AttentionReason::BrokenLink, AttentionSeverity::High, [
            'count' => 1,
            'target' => '/competitie-2024',
            'problem' => 'not_found',
            'strip' => 'c',
        ], ['Competitie']),
    ]);
});

it('counts every broken place, names the first in the order of the page and every strip once', function (): void {
    $page = pageWithTwoHeroes();
    $forum = brokenAddress('https://oud-forum.example', LinkProblem::Dns);
    placeOf($page, brokenAddress(), 't');
    placeOf($page, $forum, 'c');
    placeOf($page, $forum, 'c', field: 'knoppen.k1.gaat_naar');

    $item = brokenLinks($page)[0];

    expect($item->details)->toBe(['count' => 3, 'target' => 'https://oud-forum.example', 'problem' => 'dns', 'strip' => 'c'])
        ->and($item->names)->toBe(['Competitie', 'Teams']);
});

it('reads the working copy: the draft while there is one', function (): void {
    $page = pageWithTwoHeroes(draft: true);
    placeOf($page, brokenAddress(), 'c', UsageVersion::Published);

    expect(brokenLinks($page))->toBe([]);

    placeOf($page, brokenAddress('/lid-worden-oud'), 't', UsageVersion::Draft);

    expect(brokenLinks($page)[0]->details['target'] ?? null)->toBe('/lid-worden-oud');
});

it('counts a page in the bin and a page gone for good as broken', function (): void {
    $page = pageWithTwoHeroes();
    $binned = Page::factory()->published()->create(['title' => 'Competitie 2024', 'deleted_at' => now()]);
    placeOf($page, Link::factory()->toPage($binned)->create(), 'c');

    expect(brokenLinks($page)[0]->details)->toBe(['count' => 1, 'target' => 'Competitie 2024', 'problem' => 'in_bin', 'strip' => 'c']);

    $other = pageWithTwoHeroes();
    $gone = Link::factory()->create(['kind' => LinkKind::Page, 'url' => null, 'page_id' => null, 'target_key' => LinkTarget::page(999_999)->key()]);
    placeOf($other, $gone, 't');

    expect(brokenLinks($other)[0]->details)->toBe(['count' => 1, 'target' => '', 'problem' => 'gone', 'strip' => 't']);
});

it('leaves out a link a visitor still gets, or that is not known to be broken yet', function (Closure $link): void {
    $page = pageWithTwoHeroes();
    placeOf($page, $link(), 'c');

    expect(brokenLinks($page))->toBe([]);
})->with([
    'a published page' => [fn (): Link => Link::factory()->toPage(Page::factory()->published()->create())->create()],
    'a draft' => [fn (): Link => Link::factory()->toPage(Page::factory()->create())->create()],
    'an address never checked' => [fn (): Link => Link::factory()->create()],
    'an address that works' => [fn (): Link => Link::factory()->checked(LinkCheckStatus::Works, status: 200)->create()],
    'an address that failed once' => [fn (): Link => Link::factory()->checked(LinkCheckStatus::Works, LinkProblem::ServerError, status: 503, failures: 1)->create()],
    'an address that cannot be checked' => [fn (): Link => Link::factory()->checked(LinkCheckStatus::CannotCheck, LinkProblem::Refused, status: 403)->create()],
]);
