<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Data\DeletedPage;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectDestination;
use Made\CmsPackage\Content\Data\RedirectTrace;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Enums\RedirectStanding;
use Made\CmsPackage\Content\Models\Link;

function standingNode(PageStatus $status): PageNode
{
    return new PageNode(
        id: 7, title: 'Lid worden', slug: 'lid-worden', path: PagePath::fromString('/lid-worden'), status: $status,
        inMenu: true, hidden: false, position: 1, parentId: null, depth: 0, hasDraft: false, isEmpty: false,
        updatedAt: CarbonImmutable::parse('2026-11-01'),
    );
}

function standingTrace(int $hops = 0, bool $loops = false): RedirectTrace
{
    return new RedirectTrace(array_fill(0, $hops, PagePath::fromString('/tussen')), new Link, $loops);
}

function standingDestination(string $what): RedirectDestination
{
    return match ($what) {
        'published' => new RedirectDestination(LinkKind::Page, page: standingNode(PageStatus::Published)),
        'draft' => new RedirectDestination(LinkKind::Page, page: standingNode(PageStatus::Draft)),
        'bin' => new RedirectDestination(LinkKind::Page, deleted: new DeletedPage(7, 'Lid worden', 'lid-worden', PagePath::fromString('/lid-worden'), PageStatus::Published, CarbonImmutable::parse('2026-11-20'), null, false)),
        'gone' => new RedirectDestination(LinkKind::Page),
        'address' => new RedirectDestination(LinkKind::Address, url: 'https://www.nttb.nl'),
        'broken' => new RedirectDestination(LinkKind::Address, url: 'https://oud-forum.example', check: LinkCheckStatus::Broken, problem: LinkProblem::Dns),
        'refusing' => new RedirectDestination(LinkKind::Address, url: 'https://facebook.example', check: LinkCheckStatus::CannotCheck, problem: LinkProblem::Refused),
        'failed once' => new RedirectDestination(LinkKind::Address, url: 'https://nttb.example', check: LinkCheckStatus::Works, problem: LinkProblem::ServerError),
    };
}

it('says whether a redirect sends its visitors on, and else why not', function (bool $active, RedirectTrace $trace, string $end, RedirectStanding $standing): void {
    expect(RedirectStanding::of($active, $trace, standingDestination($end)))->toBe($standing);
})->with([
    'to a published page' => [true, standingTrace(), 'published', RedirectStanding::Works],
    'to an address' => [true, standingTrace(), 'address', RedirectStanding::Works],
    'through another redirect' => [true, standingTrace(1), 'published', RedirectStanding::Chain],
    'to a draft' => [true, standingTrace(), 'draft', RedirectStanding::Draft],
    'to a page in the bin' => [true, standingTrace(), 'bin', RedirectStanding::InBin],
    'to a page that is gone' => [true, standingTrace(), 'gone', RedirectStanding::Gone],
    'to an address the check found broken' => [true, standingTrace(), 'broken', RedirectStanding::Broken],
    'through another redirect to a broken address' => [true, standingTrace(1), 'broken', RedirectStanding::Broken],
    'to an address that refuses the check' => [true, standingTrace(), 'refusing', RedirectStanding::Works],
    'to an address that failed once' => [true, standingTrace(), 'failed once', RedirectStanding::Works],
    'through another redirect to a draft' => [true, standingTrace(2), 'draft', RedirectStanding::Draft],
    'in a loop' => [true, standingTrace(1, loops: true), 'gone', RedirectStanding::Loops],
    'past its last day, whatever else' => [false, standingTrace(1, loops: true), 'gone', RedirectStanding::Expired],
]);

it('knows which standings send visitors on', function (RedirectStanding $standing, bool $sends): void {
    expect($standing->sendsVisitors())->toBe($sends);
})->with([
    [RedirectStanding::Works, true],
    [RedirectStanding::Chain, true],
    [RedirectStanding::Expired, false],
    [RedirectStanding::Loops, false],
    [RedirectStanding::Draft, false],
    [RedirectStanding::InBin, false],
    [RedirectStanding::Gone, false],
    [RedirectStanding::Broken, false],
]);
