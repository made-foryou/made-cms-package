<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\StartLinkCheck;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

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

it('replaces a destination by a page at once and opens the panel of that page with what moved', function (): void {
    $contact = Page::factory()->published()->at('/contact')->create();

    $location = (string) $this->post('made-cms/links/'.$this->link->id.'/replace', ['to_kind' => 'page', 'page' => (string) $contact->id, 'filter' => 'external', 'shown' => '100'])
        ->headers->get('Location');
    $to = Link::query()->where('page_id', $contact->id)->sole();

    expect($location)->toEndWith('/made-cms/links?link='.$to->id.'&shown=100#made-cms-afwerken')
        ->and($this->page->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $to->id])
        ->and(linksAfter($location))->toContain('Vervangen: de link op 1 pagina gaat nu hierheen.');
});

it('reads what is typed as an address: a path, an address elsewhere, an email address or a phone number', function (string $typed, array $expected): void {
    Http::fake(['*' => Http::response()]);

    $this->post('made-cms/links/'.$this->link->id.'/replace', ['to_kind' => 'address', 'address' => $typed])->assertRedirect();

    expect(Link::query()->findOrFail($this->page->refresh()->strips[0]['values']['actie']['link']['link']))->toMatchArray($expected);
})->with([
    'a path without its slash' => ['contact', ['kind' => 'address', 'url' => '/contact']],
    'an address elsewhere' => [' https://example.org/nieuw ', ['kind' => 'address', 'url' => 'https://example.org/nieuw']],
    'an email address' => ['Info@Example.org', ['kind' => 'email', 'email' => 'info@example.org']],
    'a phone number' => ['010 123 45 67', ['kind' => 'phone', 'phone' => '0101234567']],
    'an international phone number' => ['+31 10 1234567', ['kind' => 'phone', 'phone' => '+31101234567']],
]);

it('names the redirects that stay at the old destination', function (array $paths, string $said): void {
    foreach ($paths as $path) {
        Redirect::factory()->at($path)->create(['link_id' => $this->link->id]);
    }

    $location = (string) $this->post('made-cms/links/'.$this->link->id.'/replace', ['to_kind' => 'address', 'address' => 'info@example.org'])->headers->get('Location');

    expect(linksAfter($location))->toContain($said);
})->with([
    'one' => [['/club'], 'De redirect van /club stuurt nog naar de oude bestemming: hierheen kan hij niet.'],
    'two' => [['/club', '/vereniging'], 'De redirects van /club en /vereniging sturen nog naar de oude bestemming: hierheen kunnen ze niet.'],
]);

it('goes back to the open form with the reason when it is refused, and changes nothing', function (array $input, string $field, string $said): void {
    $draft = Page::factory()->at('/concept')->create();
    $input = array_map(static fn (string $value): string => str_replace('{draft}', (string) $draft->id, $value), $input);

    $this->post('made-cms/links/'.$this->link->id.'/replace', [...$input, 'filter' => 'external'])
        ->assertRedirect('/made-cms/links?filter=external&link='.$this->link->id.'#made-cms-vervang')
        ->assertSessionHasErrors([$field => $said]);

    expect($this->page->refresh()->strips[0]['values']['actie']['link'])->toBe(['link' => $this->link->id])
        ->and((string) $this->get('/made-cms/links?filter=external&link='.$this->link->id)->getContent())
        ->toMatch('~<details class="bevestig linkvervang" id="made-cms-vervang"\s+open\s*>~')
        ->toContain(e($said));
})->with([
    'a page never published' => [['to_kind' => 'page', 'page' => '{draft}'], 'to', 'Daar komen bezoekers nog niet: het is nog niet gepubliceerd.'],
    'the same address' => [['to_kind' => 'address', 'address' => 'https://example.org/club'], 'to', 'Dat is de bestemming die er al staat.'],
    'an anchor alone' => [['to_kind' => 'address', 'address' => '#boven'], 'to', 'Een anker alleen kan niet: zet het pad van de pagina ervoor, zoals /lid-worden#contributie.'],
    'no address' => [['to_kind' => 'address', 'address' => ''], 'address', 'Geef een adres, zoals /contact of https://…'],
    'no page' => [['to_kind' => 'page', 'page' => 'x'], 'page', 'Kies een pagina.'],
]);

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
    ['POST', 'made-cms/links/{link}/replace'],
]);

it('knows no destination that is gone', function (): void {
    $this->put('made-cms/links/999999', [])->assertNotFound();
    $this->post('made-cms/links/999999/check')->assertNotFound();
    $this->post('made-cms/links/999999/replace', ['to_kind' => 'address', 'address' => '/contact'])->assertNotFound();
});
