<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\SyncLinkUsage;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Enums\VisitSource;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    useStripTypes();
    config(['app.url' => 'https://ttvmerwestad.nl', 'app.name' => 'TTV Merwestad']);
    $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00:00'));
    $this->editor = Editor::factory()->withRoles(Role::SeoSpecialist)->create(['name' => 'Muriël']);
    $this->actingAs($this->editor, 'made-cms');
    $this->contact = Page::factory()->published()->at('/contact')->create(['title' => 'Contact']);
    $this->joining = Page::factory()->published()->at('/lid-worden')->create(['title' => 'Lid worden']);
});

function screenAfter(): string
{
    return (string) test()->get('made-cms/redirects')->getContent();
}

it('sends a dead door on, with the links to it, and says so once at the next dead door', function (): void {
    $door = NotFoundPath::factory()->at('/contact.html')->create();
    NotFoundPath::factory()->at('/lid-worden-oud')->create();
    AddressHit::factory()->at('/lid-worden-oud')->outcome(HitOutcome::NotFound)->daysAgo(1)->from(VisitSource::Direct)->create();
    $link = Link::factory()->create(['target_key' => LinkTarget::from(['url' => '/contact.html'])?->key(), 'url' => '/contact.html', 'new_tab' => false]);
    $times = Page::factory()->published()->withStrips([storedStrip('hero', ['actie' => ['text' => 'Mail ons', 'link' => ['link' => $link->id]]], id: 'a')])->create(['title' => 'Trainingstijden']);
    SyncLinkUsage::run($times);

    $this->post('made-cms/redirects/doors/'.$door->id.'/forward', ['to' => '/contact', 'type' => 'permanent', 'filter' => 'doors'])
        ->assertRedirect('/made-cms/redirects#made-cms-afwerken');

    $redirect = Redirect::query()->sole();

    expect($redirect->route?->path)->toBe('/contact.html')
        ->and($redirect->origin)->toBe(RedirectOrigin::Manual)
        ->and($redirect->created_by)->toBe($this->editor->id)
        ->and(screenAfter())
        ->toContain('/contact.html stuurt nu door naar /contact, permanent. De links op Trainingstijden wijzen er nu ook heen.')
        ->toContain('class="redirectpaneel-pad">/lid-worden-oud</h2>')
        ->and(screenAfter())->not->toContain('stuurt nu door naar');
});

it('names an article whose links follow without the asterisks of the emphasis in its title', function (): void {
    $door = NotFoundPath::factory()->at('/aanmelden.html')->create();
    $link = Link::factory()->create(['target_key' => LinkTarget::from(['url' => '/aanmelden.html'])?->key(), 'url' => '/aanmelden.html', 'new_tab' => false]);
    $overview = Page::factory()->published()->at('/nieuws')->create(['title' => 'Nieuws']);
    $article = Page::factory()->article($overview)->published()->datedAt(now()->subWeek())->at('/nieuws/open-dag')
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Meld je aan', 'link' => ['link' => $link->id]]], id: 'a')])
        ->create(['title' => 'De *open* dag']);
    SyncLinkUsage::run($article);

    $this->post('made-cms/redirects/doors/'.$door->id.'/forward', ['to' => '/contact', 'type' => 'permanent'])->assertRedirect();

    expect(screenAfter())
        ->toContain('De links op De open dag wijzen er nu ook heen.')
        ->not->toContain('*open*');
});

it('takes a path without its first slash', function (): void {
    $door = NotFoundPath::factory()->at('/contact.html')->create();

    $this->post('made-cms/redirects/doors/'.$door->id.'/forward', ['to' => 'contact', 'type' => 'temporary'])->assertRedirect();

    expect(Redirect::query()->sole()->link?->page_id)->toBe($this->contact->id)
        ->and(Redirect::query()->sole()->type)->toBe(RedirectType::Temporary);
});

it('sends a refusal of the destination back to the dead door, with what was typed', function (string $to, string $message): void {
    $door = NotFoundPath::factory()->at('/contact.html')->create();

    $this->post('made-cms/redirects/doors/'.$door->id.'/forward', ['to' => $to, 'type' => 'permanent', 'filter' => 'doors'])
        ->assertRedirect('/made-cms/redirects?door='.$door->id.'#made-cms-afwerken')
        ->assertSessionHasErrors(['to' => $message]);

    expect(Redirect::query()->exists())->toBeFalse();
})->with([
    'itself' => ['/contact.html', 'Van en naar zijn hetzelfde adres. Een redirect naar zichzelf blijft rondjes draaien; kies een andere bestemming.'],
    'an email' => ['mailto:info@example.com', 'Een redirect stuurt door naar een pagina of een adres, niet naar een e-mailadres, een telefoonnummer of een anker.'],
    'nothing' => ['', 'Vul een pad op je site of een adres buiten je site in.'],
]);

it('says on the dead door when a page took its address meanwhile', function (): void {
    $door = NotFoundPath::factory()->at('/contact.html')->create();
    Page::factory()->at('/contact.html')->create();

    $this->post('made-cms/redirects/doors/'.$door->id.'/forward', ['to' => '/contact', 'type' => 'permanent'])
        ->assertSessionHasErrors(['to' => '/contact.html is een pagina van je site. Een redirect zou die pagina onbereikbaar maken. Verberg of verwijder eerst de pagina, of kies een ander adres.']);
});

it('ignores a dead door and brings it back', function (): void {
    $door = NotFoundPath::factory()->at('/wp-admin')->create();

    $this->post('made-cms/redirects/doors/'.$door->id.'/ignore', ['filter' => 'doors'])->assertRedirect('/made-cms/redirects#made-cms-afwerken');

    expect($door->refresh()->ignored_at)->not->toBeNull()
        ->and(screenAfter())->toContain('/wp-admin genegeerd. Je vindt het onder Genegeerde adressen.');

    $this->post('made-cms/redirects/doors/'.$door->id.'/restore')->assertRedirect('/made-cms/redirects?door='.$door->id.'#made-cms-afwerken');

    expect($door->refresh()->ignored_at)->toBeNull()
        ->and(screenAfter())->toContain('/wp-admin staat weer in de lijst.');
});

it('makes a redirect by hand to a page, and opens it', function (): void {
    $this->post('made-cms/redirects', ['from' => 'poster', 'to_kind' => 'page', 'page' => $this->joining->id, 'type' => 'temporary', 'ends_on' => '2026-12-31'])
        ->assertRedirect();

    $redirect = Redirect::query()->sole();

    expect($redirect->route?->path)->toBe('/poster')
        ->and($redirect->link?->page_id)->toBe($this->joining->id)
        ->and($redirect->ends_on?->toDateString())->toBe('2026-12-31')
        ->and($redirect->created_by)->toBe($this->editor->id);

    $this->get('made-cms/redirects?redirect='.$redirect->id.'&edit=1')->assertSee('/poster stuurt nu door naar /lid-worden. Werkt direct.');
});

it('makes a redirect by hand to an address elsewhere', function (): void {
    $this->post('made-cms/redirects', ['from' => '/bond', 'to_kind' => 'address', 'address' => 'https://www.nttb.nl', 'type' => 'permanent'])
        ->assertRedirect('/made-cms/redirects?redirect='.Redirect::query()->sole()->id.'&edit=1#made-cms-afwerken');

    expect(Redirect::query()->sole()->link?->url)->toBe('https://www.nttb.nl');
});

it('sends a refusal of a new redirect back to its form, under its field', function (array $fields, string $field, string $message): void {
    $this->post('made-cms/redirects', ['from' => '/poster', 'to_kind' => 'address', 'address' => 'https://www.nttb.nl', 'type' => 'permanent', ...$fields])
        ->assertRedirect('/made-cms/redirects?new=1#made-cms-afwerken')
        ->assertSessionHasErrors([$field => $message]);

    expect(Redirect::query()->exists())->toBeFalse();
})->with([
    'a page of the site' => [['from' => '/contact'], 'from', '/contact is een pagina van je site. Een redirect zou die pagina onbereikbaar maken. Verberg of verwijder eerst de pagina, of kies een ander adres.'],
    'to itself' => [['address' => '/poster'], 'to', 'Van en naar zijn hetzelfde adres. Een redirect naar zichzelf blijft rondjes draaien; kies een andere bestemming.'],
    'no address' => [['from' => ''], 'from', 'Vul een pad op je site in, zoals /oud-adres.'],
    'no page' => [['to_kind' => 'page', 'page' => ''], 'page', 'Kies een pagina.'],
    'a day that passed' => [['type' => 'temporary', 'ends_on' => '2026-11-01'], 'ends_on', 'Deze dag is al voorbij. Kies vandaag of later, of laat de datum leeg.'],
]);

it('changes a redirect, and refuses a change the check refuses', function (): void {
    $redirect = Redirect::factory()->at('/zomeractie')->toPage($this->joining)->temporary('2026-08-31')->create();

    $this->put('made-cms/redirects/'.$redirect->id, ['from' => '/zomer', 'to_kind' => 'page', 'page' => $this->contact->id, 'type' => 'permanent'])
        ->assertRedirect('/made-cms/redirects?redirect='.$redirect->id.'&edit=1#made-cms-afwerken');

    $redirect->refresh();

    expect($redirect->route?->path)->toBe('/zomer')
        ->and($redirect->link?->page_id)->toBe($this->contact->id)
        ->and($redirect->type)->toBe(RedirectType::Permanent)
        ->and($redirect->ends_on)->toBeNull();

    $this->put('made-cms/redirects/'.$redirect->id, ['from' => '/lid-worden', 'to_kind' => 'page', 'page' => $this->contact->id, 'type' => 'permanent'])
        ->assertSessionHasErrors(['from']);
});

it('extends a redirect past its last day, makes it permanent and says so', function (): void {
    $redirect = Redirect::factory()->at('/zomeractie')->toPage($this->joining)->temporary('2026-08-31')->create();

    $this->post('made-cms/redirects/'.$redirect->id.'/extend')->assertRedirect('/made-cms/redirects?redirect='.$redirect->id.'&edit=1#made-cms-afwerken');

    expect($redirect->refresh()->ends_on?->toDateString())->toBe('2026-12-28')
        ->and((string) $this->get('made-cms/redirects?redirect='.$redirect->id.'&edit=1')->getContent())->toContain('Verlengd tot en met 28 december.');

    $this->post('made-cms/redirects/'.$redirect->id.'/permanent')->assertRedirect();

    expect($redirect->refresh()->type)->toBe(RedirectType::Permanent)
        ->and((string) $this->get('made-cms/redirects?redirect='.$redirect->id.'&edit=1')->getContent())->toContain('/zomeractie stuurt nu permanent door.');
});

it('refuses to make a redirect permanent when that makes a loop', function (): void {
    $temporary = Redirect::factory()->at('/a')->toUrl('/b')->temporary()->create();
    Redirect::factory()->at('/b')->toUrl('/a')->create();

    $this->post('made-cms/redirects/'.$temporary->id.'/permanent')
        ->assertRedirect('/made-cms/redirects?redirect='.$temporary->id.'&edit=1#made-cms-afwerken')
        ->assertSessionHasErrors(['to']);

    expect($temporary->refresh()->type)->toBe(RedirectType::Temporary);
});

it('fixes a chain, and says where it points now', function (): void {
    Redirect::factory()->at('/lid-worden-oud')->toPage($this->joining)->create();
    $chain = Redirect::factory()->at('/inschrijven')->toUrl('/lid-worden-oud')->create();

    $this->post('made-cms/redirects/'.$chain->id.'/flatten', ['filter' => 'chains'])
        ->assertRedirect('/made-cms/redirects?filter=chains&redirect='.$chain->id.'&edit=1#made-cms-afwerken');

    expect($chain->refresh()->link?->page_id)->toBe($this->joining->id)
        ->and((string) $this->get('made-cms/redirects?redirect='.$chain->id.'&edit=1')->getContent())->toContain('/inschrijven wijst nu direct naar /lid-worden.');
});

it('removes a redirect, and its address is a dead door again once someone asks for it', function (): void {
    $redirect = Redirect::factory()->at('/zomeractie')->toPage($this->joining)->create();

    $this->delete('made-cms/redirects/'.$redirect->id)->assertRedirect('/made-cms/redirects#made-cms-afwerken');

    expect(Redirect::query()->exists())->toBeFalse()
        ->and(screenAfter())->toContain('/zomeractie weggehaald; het adres is nu een dichte deur.');
});

it('lets only an editor who opens Redirects act', function (string $method, string $uri): void {
    $redirect = Redirect::factory()->at('/zomeractie')->toPage($this->joining)->create();
    $door = NotFoundPath::factory()->at('/contact.html')->create();
    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms');

    $this->call($method, str_replace(['{redirect}', '{door}'], [(string) $redirect->id, (string) $door->id], $uri))->assertForbidden();
})->with([
    ['POST', 'made-cms/redirects'],
    ['PUT', 'made-cms/redirects/{redirect}'],
    ['DELETE', 'made-cms/redirects/{redirect}'],
    ['POST', 'made-cms/redirects/{redirect}/extend'],
    ['POST', 'made-cms/redirects/{redirect}/permanent'],
    ['POST', 'made-cms/redirects/{redirect}/flatten'],
    ['POST', 'made-cms/redirects/doors/{door}/forward'],
    ['POST', 'made-cms/redirects/doors/{door}/ignore'],
    ['POST', 'made-cms/redirects/doors/{door}/restore'],
]);
