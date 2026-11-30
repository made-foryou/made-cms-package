<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\CreateRedirect;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\NewRedirect;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Events\RedirectCreated;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    app()->instance(SitePrefixes::class, new SitePrefixes(['', 'nl']));
    $this->travelTo(CarbonImmutable::parse('2026-11-30 10:00:00'));
});

/**
 * @param  array<string, mixed>  $to
 */
function newRedirect(string $from, array $to, RedirectType $type = RedirectType::Permanent, ?string $endsOn = null, ?int $editorId = null): NewRedirect
{
    return new NewRedirect(
        PagePath::fromString($from),
        LinkTarget::from($to) ?? throw new LogicException('No destination.'),
        $type,
        $endsOn === null ? null : CarbonImmutable::parse($endsOn),
        editorId: $editorId,
    );
}

/**
 * The field and the message of a refusal.
 *
 * @return array{string, string}|null
 */
function refusalOf(Closure $create): ?array
{
    try {
        $create();
    } catch (RedirectRefused $refused) {
        return [$refused->field(), $refused->reason()];
    }

    return null;
}

it('stores a redirect from an address to a page, made by hand by an editor', function (): void {
    Event::fake([RedirectCreated::class]);
    $editor = Editor::factory()->create();
    $page = Page::factory()->published()->at('/lid-worden')->create();

    $redirect = CreateRedirect::run(newRedirect('/Inschrijven/', ['page' => $page->id], editorId: $editor->id));

    expect($redirect->route?->path)->toBe('/inschrijven')
        ->and($redirect->link?->page_id)->toBe($page->id)
        ->and($redirect->type)->toBe(RedirectType::Permanent)
        ->and($redirect->origin)->toBe(RedirectOrigin::Manual)
        ->and($redirect->ends_on)->toBeNull()
        ->and($redirect->created_by)->toBe($editor->id);

    Event::assertDispatched(RedirectCreated::class, fn (RedirectCreated $event): bool => $event->redirect->is($redirect));
});

it('stores a temporary redirect up to and including its last day, and a permanent one without an end', function (): void {
    $temporary = CreateRedirect::run(newRedirect('/zomeractie', ['url' => 'https://www.nttb.nl'], RedirectType::Temporary, '2026-11-30'));
    $permanent = CreateRedirect::run(newRedirect('/nttb', ['url' => 'https://www.nttb.nl'], RedirectType::Permanent, '2026-12-31'));

    expect($temporary->ends_on?->toDateString())->toBe('2026-11-30')
        ->and($permanent->ends_on)->toBeNull();
});

it('makes a path or a full address of the site that is a page a redirect to that page, which moves along', function (string $url): void {
    $page = Page::factory()->published()->at('/lid-worden')->create();

    $redirect = CreateRedirect::run(newRedirect('/inschrijven', ['url' => $url]));

    expect([$redirect->link?->kind, $redirect->link?->page_id])->toBe([LinkKind::Page, $page->id]);
})->with(['/Lid-Worden', 'https://www.ttvmerwestad.nl/lid-worden']);

it('points straight at the end when its destination sends visitors on itself', function (): void {
    $page = Page::factory()->published()->at('/lid-worden')->create();
    $end = Redirect::factory()->at('/lid-worden-oud')->toPage($page)->create();
    $temporary = Redirect::factory()->at('/actie')->toUrl('/lid-worden-oud')->temporary()->create();

    expect(CreateRedirect::run(newRedirect('/inschrijven', ['url' => '/lid-worden-oud']))->link_id)->toBe($end->link_id)
        ->and(CreateRedirect::run(newRedirect('/aanmelden', ['url' => '/actie']))->link?->url)->toBe('/actie')
        ->and(CreateRedirect::run(newRedirect('/nl-oud', ['url' => '/nl/lid-worden-oud']))->link?->url)->toBe('/nl/lid-worden-oud')
        ->and($temporary->refresh()->link?->url)->toBe('/lid-worden-oud');
});

it('refuses what cannot be a redirect, with the message under its field', function (Closure $create, string $field, string $message): void {
    Page::factory()->published()->at('/contact')->create();
    Redirect::factory()->at('/oud')->toUrl('https://www.nttb.nl')->create();
    Redirect::factory()->at('/b')->toUrl('/c')->create();
    Redirect::factory()->at('/c')->toUrl('/a')->create();

    expect(refusalOf($create))->toBe([$field, $message])
        ->and(Redirect::query()->count())->toBe(3);
})->with([
    'a page' => [fn () => CreateRedirect::run(newRedirect('/Contact', ['url' => 'https://www.nttb.nl'])), 'from', '/contact is een pagina van je site. Een redirect zou die pagina onbereikbaar maken. Verberg of verwijder eerst de pagina, of kies een ander adres.'],
    'a redirect' => [fn () => CreateRedirect::run(newRedirect('/oud', ['url' => '/contact'])), 'from', '/oud stuurt al door naar https://www.nttb.nl. Bewerk die redirect, of kies een ander adres.'],
    'too long' => [fn () => CreateRedirect::run(newRedirect('/'.str_repeat('a', 255), ['url' => '/contact'])), 'from', 'Dit adres is te lang: een adres heeft hooguit 255 tekens.'],
    'itself' => [fn () => CreateRedirect::run(newRedirect('/zelf', ['url' => 'https://ttvmerwestad.nl/Zelf?x=1'])), 'to', 'Van en naar zijn hetzelfde adres. Een redirect naar zichzelf blijft rondjes draaien; kies een andere bestemming.'],
    'a loop' => [fn () => CreateRedirect::run(newRedirect('/a', ['url' => '/b'])), 'to', 'Dit maakt een lus. /b stuurt al door naar /a; /a terugsturen naar /b laat bezoekers heen en weer stuiteren. Kies een bestemming die nergens heen doorstuurt.'],
    'an email' => [fn () => CreateRedirect::run(newRedirect('/mail', ['email' => 'info@ttvmerwestad.nl'])), 'to', 'Een redirect stuurt door naar een pagina of een adres, niet naar een e-mailadres, een telefoonnummer of een anker.'],
    'a phone number' => [fn () => CreateRedirect::run(newRedirect('/bel', ['tel' => '0786130000'])), 'to', 'Een redirect stuurt door naar een pagina of een adres, niet naar een e-mailadres, een telefoonnummer of een anker.'],
    'an anchor' => [fn () => CreateRedirect::run(newRedirect('/kosten', ['url' => '#kosten'])), 'to', 'Een redirect stuurt door naar een pagina of een adres, niet naar een e-mailadres, een telefoonnummer of een anker.'],
    'a page that is gone' => [fn () => CreateRedirect::run(newRedirect('/weg', ['page' => missingId()])), 'to', 'Die pagina bestaat niet meer. Kies een andere bestemming.'],
    'a last day that passed' => [fn () => CreateRedirect::run(newRedirect('/actie', ['url' => '/contact'], RedirectType::Temporary, '2026-11-29')), 'ends_on', 'Deze dag is al voorbij. Kies vandaag of later, of laat de datum leeg.'],
]);

it('refuses an address another request gives a page at the same moment, and stores nothing', function (): void {
    claimAddressFirst();

    expect(refusalOf(fn () => CreateRedirect::run(newRedirect('/jeugd', ['url' => 'https://www.nttb.nl']))))->toBe(['from', '/jeugd is een pagina van je site. Een redirect zou die pagina onbereikbaar maken. Verberg of verwijder eerst de pagina, of kies een ander adres.'])
        ->and(Redirect::query()->count())->toBe(0);
});
