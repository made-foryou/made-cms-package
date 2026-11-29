<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\AddRobotsRule;
use Made\CmsPackage\Content\Data\NewRobotsRule;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Enums\SitemapCause;
use Made\CmsPackage\Content\Events\RobotsRuleAdded;
use Made\CmsPackage\Content\Exceptions\RobotsRuleRefused;
use Made\CmsPackage\Content\Models\CmsRobotsRule;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Sitemap;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl', 'made-cms-package.sitemap.robots' => ['*' => ['/api/']]]);
    app()->instance(SitePrefixes::class, new SitePrefixes(['']));
    Page::factory()->published()->at('/')->create(['title' => 'Home']);
});

/**
 * The message an attempt to add the rule is refused with.
 */
function robotsRefusal(string $path, string $userAgent = '*'): string
{
    try {
        AddRobotsRule::run(new NewRobotsRule($userAgent, $path));
    } catch (RobotsRuleRefused $refusal) {
        return $refusal->errors()['path'][0];
    }

    return 'niet geweigerd';
}

it('adds a rule, tells so and builds the sitemaps at once', function (): void {
    Event::fake([RobotsRuleAdded::class]);
    $editor = Editor::factory()->create();

    $rule = AddRobotsRule::run(new NewRobotsRule(' Googlebot ', ' /*?sort= ', '  Sorteervarianten   van de teamlijst. ', $editor->id));

    expect($rule->only(['user_agent', 'path', 'note', 'created_by']))->toBe([
        'user_agent' => 'Googlebot',
        'path' => '/*?sort=',
        'note' => 'Sorteervarianten van de teamlijst.',
        'created_by' => $editor->id,
    ]);

    $sitemap = Sitemap::query()->sole();
    expect($sitemap->cause)->toBe(SitemapCause::Robots)
        ->and($sitemap->editor_id)->toBe($editor->id);
    Event::assertDispatched(RobotsRuleAdded::class, fn (RobotsRuleAdded $event): bool => $event->rule->is($rule));
});

it('keeps no note that is empty', function (): void {
    expect(AddRobotsRule::run(new NewRobotsRule('*', '/zoeken', '   '))->note)->toBeNull();
});

it('refuses a rule for Google that takes the whole site out of Google', function (string $userAgent): void {
    expect(robotsRefusal('/', $userAgent))->toBe('Dit haalt de hele site uit Google. Dat kan niet als regel; wil je de site tijdelijk uit Google, vraag het MADE.')
        ->and(CmsRobotsRule::query()->exists())->toBeFalse();
})->with(['*', 'Googlebot']);

it('refuses a rule for Google that blocks pages, and names them', function (): void {
    Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden']);

    expect(robotsRefusal('/lid-worden'))->toBe('Deze regel blokkeert Lid worden (/lid-worden). Wil je die pagina uit Google, zet dan “Mag Google hem tonen” uit bij die pagina.');

    Page::factory()->published()->at('/lid-worden/kosten')->create(['title' => 'Kosten']);
    Page::factory()->at('/lid-worden/proefles')->create(['title' => 'Proefles']);

    expect(robotsRefusal('/lid-worden'))->toBe('Deze regel blokkeert Lid worden en 2 andere pagina’s (/lid-worden/kosten, /lid-worden/proefles). Wil je ze uit Google, zet dan “Mag Google hem tonen” uit bij die pagina’s.');
});

it('names at most three other addresses of the pages a rule blocks', function (): void {
    foreach (['a', 'b', 'c', 'd', 'e'] as $slug) {
        Page::factory()->published()->at('/teams/'.$slug)->create(['title' => 'Team '.$slug]);
    }

    expect(robotsRefusal('/teams/'))->toBe('Deze regel blokkeert Team a en 4 andere pagina’s (/teams/b, /teams/c, /teams/d, …). Wil je ze uit Google, zet dan “Mag Google hem tonen” uit bij die pagina’s.');
});

it('refuses a rule for Google that keeps it away from the sitemap or robots.txt', function (): void {
    expect(robotsRefusal('/sitemap'))->toBe('Deze regel houdt zoekmachines weg bij /sitemap.xml, en die hebben ze nodig om de site te lezen.');
});

it('refuses a rule that is there already, in config or in the CMS, whatever the capitals of its robot', function (): void {
    CmsRobotsRule::factory()->create(['user_agent' => 'Googlebot', 'path' => '/zoeken']);

    expect(robotsRefusal('/api/'))->toBe('Deze regel staat er al.')
        ->and(robotsRefusal('/zoeken', 'googlebot'))->toBe('Deze regel staat er al.')
        ->and(robotsRefusal('/zoeken'))->toBe('niet geweigerd');
});

it('lets a rule for another robot keep it away from the whole site', function (): void {
    expect(AddRobotsRule::run(new NewRobotsRule('GPTBot', '/'))->path)->toBe('/');
});
