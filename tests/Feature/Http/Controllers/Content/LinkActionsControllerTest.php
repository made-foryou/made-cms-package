<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\StartLinkCheck;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
    config(['app.url' => 'https://site.example']);
    Http::preventStrayRequests();
    $this->travelTo(CarbonImmutable::parse('2026-12-16 12:00:00'));
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    $this->link = address('https://example.org/club');
    $this->page = pageLinking('Teams', [heroTo($this->link, 'a')]);
});

function linksAfter(string $location): string
{
    return html_entity_decode(strip_tags((string) test()->get(strtok($location, '#') ?: '')->assertOk()->getContent()));
}

it('saves how a destination opens, without a change to the pages, and says so once in its panel', function (): void {
    $before = Page::query()->findOrFail($this->page->id)->updated_at;
    $this->travel(5)->minutes();

    $location = (string) $this->put('made-cms/links/'.$this->link->id, ['new_tab' => '1', 'rel' => ['sponsored', 'nofollow', 'follow', ['x']], 'filter' => 'external', 'shown' => '100'])
        ->assertRedirect('/made-cms/links?filter=external&link='.$this->link->id.'&shown=100#made-cms-afwerken')
        ->headers->get('Location');

    expect($this->link->refresh()->new_tab)->toBeTrue()
        ->and([$this->link->nofollow, $this->link->sponsored, $this->link->ugc])->toBe([true, true, false])
        ->and(Page::query()->findOrFail($this->page->id)->updated_at)->toEqual($before)
        ->and(linksAfter($location))->toContain('Opgeslagen. Zo opent de link nu op elke plek die niet zelf kiest.')
        ->and(linksAfter($location))->not->toContain('Opgeslagen.');
});

it('turns everything off that is not ticked', function (): void {
    $this->link->update(['new_tab' => true, 'ugc' => true]);

    $this->put('made-cms/links/'.$this->link->id, [])->assertRedirect();

    expect($this->link->refresh()->new_tab)->toBeFalse()
        ->and($this->link->ugc)->toBeFalse();
});

it('checks one address at once and says what it found', function (mixed $answer, string $said, LinkCheckStatus $status): void {
    Http::fake(['*' => $answer instanceof Closure ? $answer : Http::response('', $answer)]);

    $location = (string) $this->post('made-cms/links/'.$this->link->id.'/check', ['filter' => 'all'])
        ->assertRedirect('/made-cms/links?filter=all&link='.$this->link->id.'#made-cms-afwerken')
        ->headers->get('Location');

    expect(linksAfter($location))->toContain($said)
        ->and($this->link->refresh()->check_status)->toBe($status);
})->with([
    'an answer' => [200, 'Net gecontroleerd: dit adres werkt.', LinkCheckStatus::Works],
    'a first failure' => [404, 'het adres gaf nu een fout: bestaat niet meer (404). Mislukt de volgende controle ook, dan telt de link als gebroken.', LinkCheckStatus::Works],
    'a site that shuts the check out' => [403, 'Net gecontroleerd: laat de controle niet toe. Een bezoeker kan er misschien wel bij.', LinkCheckStatus::CannotCheck],
    'a silent site' => [static fn () => throw new ConnectionException('cURL error 28: Operation timed out'), 'het adres gaf nu een fout: antwoordt niet', LinkCheckStatus::Works],
]);

it('calls a link broken after the second failure in a row', function (): void {
    Http::fake(['*' => Http::response('', 404)]);

    $this->post('made-cms/links/'.$this->link->id.'/check');
    $location = (string) $this->post('made-cms/links/'.$this->link->id.'/check')->headers->get('Location');

    expect(linksAfter($location))->toContain('Net gecontroleerd, en deze link is gebroken: bestaat niet meer (404).')
        ->and($this->link->refresh()->check_status)->toBe(LinkCheckStatus::Broken);
});

it('marks what a check found with the colour of how it came out', function (int $answer, int $checks, string $tone): void {
    Http::fake(['*' => Http::response('', $answer)]);

    $location = '';

    foreach (range(1, $checks) as $check) {
        $location = (string) $this->post('made-cms/links/'.$this->link->id.'/check')->headers->get('Location');
    }

    expect((string) $this->get(strtok($location, '#') ?: '')->getContent())
        ->toMatch('~<span class="bol '.$tone.'" aria-hidden="true"></span>\s*<span class="melding-tekst">Net gecontroleerd~');
})->with([
    'an answer' => [200, 1, 'goed'],
    'a first failure' => [404, 1, 'let'],
    'a broken link' => [404, 2, 'alarm'],
    'a site that shuts the check out' => [403, 1, 'let'],
]);

it('starts a round over every address and goes back to the view it came from', function (): void {
    Http::fake(['*' => Http::response()]);
    $this->link->forceFill(['checked_at' => null, 'check_status' => null])->save();

    $location = (string) $this->post('made-cms/links/check', ['view' => 'pages', 'page' => (string) $this->page->id])
        ->assertRedirect('/made-cms/links?view=pages&page='.$this->page->id)
        ->headers->get('Location');

    expect(linksAfter($location))->toContain('De controle van alle links is gestart.')
        ->and(linksAfter($location))->not->toContain('De controle van alle links is gestart.')
        ->and($this->link->refresh()->check_status)->toBe(LinkCheckStatus::Works);
});

it('starts no second round while one runs, and says so', function (): void {
    StartLinkCheck::claim();

    $location = (string) $this->post('made-cms/links/check')->assertRedirect('/made-cms/links')->headers->get('Location');

    expect(linksAfter($location))->toContain('Er loopt al een controle van alle links.');
    Http::assertNothingSent();
});

it('keeps every action for who opens Links', function (string $method, string $path): void {
    $path = str_replace('{link}', (string) $this->link->id, $path);

    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms')->call($method, $path)->assertForbidden();
    auth('made-cms')->logout();
    $this->call($method, $path)->assertRedirect();

    expect($this->link->refresh()->new_tab)->toBe(address('https://example.net')->new_tab);
    Http::assertNothingSent();
})->with([
    ['PUT', 'made-cms/links/{link}'],
    ['POST', 'made-cms/links/{link}/check'],
    ['POST', 'made-cms/links/check'],
]);

it('knows no destination that is gone', function (): void {
    $this->put('made-cms/links/999999', [])->assertNotFound();
    $this->post('made-cms/links/999999/check')->assertNotFound();
});
