<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\CmsRobotsRule;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl', 'made-cms-package.sitemap.robots' => []]);
    usePublicFolder();
    servePages();
    $this->editor = Editor::factory()->withRoles(Role::SeoSpecialist)->create();
    $this->actingAs($this->editor, 'made-cms');
});

it('adds a rule and comes back at the rules, saying once that it did', function (): void {
    $this->post('made-cms/sitemap/robots', ['path' => '/zoeken', 'user_agent' => '*', 'note' => 'Zoekresultaten: dubbele inhoud.'])
        ->assertRedirect('/made-cms/sitemap#made-cms-sitemap-robots');

    expect(CmsRobotsRule::query()->sole()->only(['user_agent', 'path', 'note', 'created_by']))->toBe([
        'user_agent' => '*',
        'path' => '/zoeken',
        'note' => 'Zoekresultaten: dubbele inhoud.',
        'created_by' => $this->editor->id,
    ]);

    expect((string) $this->get('made-cms/sitemap')->getContent())->toContain('<div class="melding" role="status"><span class="bol goed" aria-hidden="true"></span><span class="melding-tekst">Regel /zoeken toegevoegd. robots.txt is meteen bijgewerkt.</span></div>')
        ->and((string) $this->get('made-cms/sitemap')->getContent())->not->toContain('Regel /zoeken toegevoegd.');
});

it('adds a rule for a robot of its own name', function (): void {
    $this->post('made-cms/sitemap/robots', ['path' => '/', 'user_agent' => 'eigen', 'user_agent_name' => 'GPTBot'])->assertRedirect();

    expect(CmsRobotsRule::query()->sole()->user_agent)->toBe('GPTBot');
});

it('refuses a rule that does harm under the field of the path, with what was typed', function (): void {
    Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden']);

    $this->post('made-cms/sitemap/robots', ['path' => '/lid-worden', 'user_agent' => '*', 'note' => 'Even weg'])
        ->assertRedirect('/made-cms/sitemap#made-cms-sitemap-robots')
        ->assertSessionHasErrors(['path' => 'Deze regel blokkeert Lid worden (/lid-worden). Wil je die pagina uit Google, zet dan “Mag Google hem tonen” uit bij die pagina.']);

    $screen = (string) $this->get('made-cms/sitemap')->getContent();

    expect($screen)
        ->toContain('value="/lid-worden"')
        ->toContain('aria-invalid="true"')
        ->toContain('<p class="veld-fout" id="made-cms-robots-path-fout">Deze regel blokkeert Lid worden (/lid-worden).')
        ->toContain('value="Even weg"')
        ->and(CmsRobotsRule::query()->exists())->toBeFalse();
});

it('refuses what cannot be a rule of robots.txt', function (array $input, string $field, string $message): void {
    $this->post('made-cms/sitemap/robots', [...['path' => '/zoeken', 'user_agent' => '*'], ...$input])
        ->assertSessionHasErrors([$field => $message]);

    expect(CmsRobotsRule::query()->exists())->toBeFalse();
})->with([
    'no path' => [['path' => ''], 'path', 'Vul een pad in, bijvoorbeeld /zoeken.'],
    'a path without a slash' => [['path' => 'zoeken'], 'path', 'Een pad begint met / of * en heeft geen spaties of #.'],
    'a space' => [['path' => '/zoeken resultaten'], 'path', 'Een pad begint met / of * en heeft geen spaties of #.'],
    'a comment' => [['path' => '/zoeken#boven'], 'path', 'Een pad begint met / of * en heeft geen spaties of #.'],
    'a line break' => [['path' => "/zoeken\nDisallow: /"], 'path', 'Een pad begint met / of * en heeft geen spaties of #.'],
    'too long' => [['path' => '/'.str_repeat('a', 255)], 'path', 'Een pad is hooguit 255 tekens.'],
    'a robot not offered' => [['user_agent' => 'Yandex'], 'user_agent', 'Kies voor wie de regel is.'],
    'no own name' => [['user_agent' => 'eigen', 'user_agent_name' => ''], 'user_agent_name', 'Vul de naam van de bot in.'],
    'an own name with a space' => [['user_agent' => 'eigen', 'user_agent_name' => 'Mijn bot'], 'user_agent_name', 'De naam van een bot bestaat uit letters, cijfers, -, _ en . en is hooguit 64 tekens.'],
    'a note of two lines' => [['note' => "Regel een\nRegel twee"], 'note', 'Een notitie is één regel van hooguit 255 tekens.'],
]);

it('takes a rule away and comes back at the rules, saying so once', function (): void {
    $rule = CmsRobotsRule::factory()->create(['path' => '/zoeken']);

    $this->delete('made-cms/sitemap/robots/'.$rule->id)->assertRedirect('/made-cms/sitemap#made-cms-sitemap-robots');

    expect(CmsRobotsRule::query()->exists())->toBeFalse()
        ->and((string) $this->get('made-cms/sitemap')->getContent())->toContain('Regel /zoeken weggehaald. robots.txt is meteen bijgewerkt.');
});

it('opens only for whoever opens the screen of the sitemap', function (): void {
    $rule = CmsRobotsRule::factory()->create(['path' => '/zoeken']);
    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms');

    $this->post('made-cms/sitemap/robots', ['path' => '/api/', 'user_agent' => '*'])->assertForbidden();
    $this->delete('made-cms/sitemap/robots/'.$rule->id)->assertForbidden();

    expect(CmsRobotsRule::query()->pluck('path')->all())->toBe(['/zoeken']);
});
