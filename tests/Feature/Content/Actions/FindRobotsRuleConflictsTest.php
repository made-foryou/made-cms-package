<?php

declare(strict_types=1);

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Made\CmsPackage\Content\Actions\FindRobotsRuleConflicts;
use Made\CmsPackage\Content\Data\RobotsRule;
use Made\CmsPackage\Content\Data\RobotsRuleConflict;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Enums\RobotsRuleConflictReason;
use Made\CmsPackage\Content\Enums\RobotsRuleOrigin;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    app()->instance(SitePrefixes::class, new SitePrefixes(['']));

    Page::factory()->published()->at('/')->create(['title' => 'Home']);
    Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden']);
    Page::factory()->published()->at('/lid-worden/kosten')->create(['title' => 'Kosten']);
    Page::factory()->at('/lid-worden/proefles')->create(['title' => 'Proefles']);
    Page::factory()->published()->at('/teams')->create(['title' => 'Onze teams']);
});

function conflictOf(string $userAgent, string $path): ?RobotsRuleConflict
{
    return FindRobotsRuleConflicts::run([new RobotsRule($userAgent, $path, RobotsRuleOrigin::Cms)])[0] ?? null;
}

it('refuses a rule for Google that keeps it away from the whole site', function (string $path): void {
    expect(conflictOf('*', $path)?->reason)->toBe(RobotsRuleConflictReason::WholeSite)
        ->and(conflictOf('Googlebot', $path)?->reason)->toBe(RobotsRuleConflictReason::WholeSite);
})->with(['/', '*', '/*']);

it('names the pages, a draft too, a rule for Google keeps it away from', function (): void {
    $conflict = conflictOf('*', '/lid-worden');

    expect($conflict?->reason)->toBe(RobotsRuleConflictReason::Pages)
        ->and($conflict?->pages)->toBe(['Lid worden', 'Kosten', 'Proefles'])
        ->and($conflict?->paths)->toBe(['/lid-worden', '/lid-worden/kosten', '/lid-worden/proefles'])
        ->and(conflictOf('*', '/$')?->pages)->toBe(['Home']);
});

it('refuses a rule for Google that keeps it away from the sitemap or robots.txt', function (string $path, array $files): void {
    $conflict = conflictOf('*', $path);

    expect($conflict?->reason)->toBe(RobotsRuleConflictReason::SiteFiles)
        ->and($conflict?->paths)->toBe($files);
})->with([
    'the sitemap' => ['/sitemap', ['/sitemap.xml']],
    'robots.txt' => ['/robots', ['/robots.txt']],
    'an extension' => ['/*.xml', ['/sitemap.xml']],
]);

it('finds nothing against a rule that keeps Google away from what is no page', function (string $path): void {
    expect(conflictOf('*', $path))->toBeNull();
})->with(['/zoeken', '/*?sort=', '/api/', '/Teams']);

it('lets a rule for another robot keep it away from everything', function (string $path): void {
    expect(conflictOf('GPTBot', $path))->toBeNull()
        ->and(conflictOf('Bingbot', $path))->toBeNull();
})->with(['/', '/lid-worden', '/sitemap.xml']);

it('reads the pages and the sitemaps in every route group', function (): void {
    app()->instance(SitePrefixes::class, new SitePrefixes(['', 'nl']));

    expect(conflictOf('*', '/nl/teams')?->pages)->toBe(['Onze teams'])
        ->and(conflictOf('*', '/nl/sitemap')?->paths)->toBe(['/nl/sitemap.xml']);
});

it('reads the root without route groups', function (): void {
    app()->instance(SitePrefixes::class, new SitePrefixes([]));

    expect(conflictOf('*', '/teams')?->pages)->toBe(['Onze teams'])
        ->and(conflictOf('*', '/sitemap')?->reason)->toBe(RobotsRuleConflictReason::SiteFiles);
});

it('hands each rule with a conflict back with it, and leaves the others out', function (): void {
    $search = new RobotsRule('*', '/zoeken', RobotsRuleOrigin::Config);
    $teams = new RobotsRule('*', '/teams', RobotsRuleOrigin::Config);

    $conflicts = FindRobotsRuleConflicts::run([$search, $teams]);

    expect($conflicts)->toHaveCount(1)
        ->and($conflicts[0]->rule)->toBe($teams);
});

it('reads the pages once however many rules there are, and not at all without a rule for Google', function (): void {
    $queries = 0;
    DB::listen(static function (QueryExecuted $query) use (&$queries): void {
        $queries++;
    });

    FindRobotsRuleConflicts::run([new RobotsRule('GPTBot', '/', RobotsRuleOrigin::Cms)]);
    expect($queries)->toBe(0);

    FindRobotsRuleConflicts::run(array_map(
        static fn (int $index): RobotsRule => new RobotsRule('*', '/pad-'.$index, RobotsRuleOrigin::Cms),
        range(1, 20),
    ));
    expect($queries)->toBe(2);
});

it('names a page once, also when the rule hits it in more than one route group, and two pages of one name twice', function (): void {
    app()->instance(SitePrefixes::class, new SitePrefixes(['', 'nl']));
    Page::factory()->published()->at('/teams/kosten')->create(['title' => 'Kosten']);

    expect(conflictOf('*', '/*kosten')?->pages)->toBe(['Kosten', 'Kosten'])
        ->and(conflictOf('*', '/*kosten')?->paths)->toBe(['/lid-worden/kosten', '/nl/lid-worden/kosten', '/nl/teams/kosten', '/teams/kosten'])
        ->and(conflictOf('*', '/*teams$')?->pages)->toBe(['Onze teams']);
});
