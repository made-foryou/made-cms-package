<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaFolder;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'https://site.example']);
    useStripTypes();
});

/**
 * What the picker of a link gets for a destination, asked from the edit shell of a page.
 *
 * @param  array<string, mixed>  $query
 * @return array<string, mixed>
 */
function describeTarget(Page $page, array $query, ?Editor $editor = null): array
{
    return test()->actingAs($editor ?? Editor::factory()->create(), 'made-cms')
        ->getJson('made-cms/pages/'.$page->id.'/links/target?'.http_build_query($query))
        ->assertOk()
        ->json();
}

it('is at the address of the page in the edit shell', function (): void {
    expect(route('made-cms-package.pages.links.target', ['page' => 7], false))->toBe('/made-cms/pages/7/links/target');
});

it('names a page of the site with its address and says how it opens', function (): void {
    $page = Page::factory()->create(['title' => 'Hier']);
    $teams = Page::factory()->published()->at('/teams')->create(['title' => 'Onze *teams*']);

    $answer = describeTarget($page, ['page' => $teams->id]);

    expect($answer['target'])->toBe(['page' => $teams->id])
        ->and($answer['kind'])->toBe('page')
        ->and($answer['button'])->toBe(['title' => 'Onze teams', 'sub' => 'Pagina · /teams', 'line' => 'Opent in hetzelfde tabblad.'])
        ->and($answer['href'])->toBe('/teams')
        ->and($answer['options'])->toBe(['new_tab'])
        ->and($answer['defaults'])->toBe(['new_tab' => false, 'rel' => []])
        ->and($answer['chosen'])->toBe(['new_tab' => false, 'rel' => []])
        ->and($answer['differs'])->toBeFalse()
        ->and($answer['default_text'])->toBe('Standaard voor deze bestemming: hetzelfde tabblad.')
        ->and($answer['check'])->toBeNull()
        ->and($answer['elsewhere'])->toBeNull();
});

it('says a page is a draft, an article is an article, and a page that is gone is gone', function (): void {
    useCollections();
    $page = Page::factory()->create(['title' => 'Hier']);
    $draft = Page::factory()->at('/plannen')->create(['title' => 'Plannen']);
    $article = Page::factory()->article(newsOverview())->published()->at('/nieuws/open-dag')->create(['title' => 'De *open* dag']);
    $binned = Page::factory()->at('/oud')->create(['title' => 'Oud']);
    $binned->delete();

    expect(describeTarget($page, ['page' => $draft->id])['button']['sub'])->toBe('Pagina (concept) · /plannen')
        ->and(describeTarget($page, ['page' => $draft->id])['href'])->toBeNull()
        ->and(describeTarget($page, ['page' => $article->id]))->toMatchArray([
            'kind' => 'article',
            'href' => '/nieuws/open-dag',
            'button' => ['title' => 'De open dag', 'sub' => 'Bericht · /nieuws/open-dag', 'line' => 'Opent in hetzelfde tabblad.'],
        ])
        ->and(describeTarget($page, ['page' => $binned->id])['button']['sub'])->toBe('In de prullenbak')
        ->and(describeTarget($page, ['page' => missingId()])['button'])->toBe([
            'title' => 'Deze bestemming bestaat niet meer',
            'sub' => 'Kies een andere bestemming',
            'line' => '',
        ]);
});

it('names a strip on a page with the page and the strip, the address with its anchor, and lists the strips to choose from', function (): void {
    $page = Page::factory()->create(['title' => 'Hier']);
    $target = Page::factory()->published()->at('/lid-worden')
        ->withStrips([storedStrip('hero', ['kop' => 'Welkom'], id: 'a'), storedStrip('cards', ['kaarten' => [['titel' => 'Trainen']]], id: 'b'), storedStrip('cards', id: 'h', visible: false)])
        ->withDraft([storedStrip('hero', ['kop' => 'Welkom'], id: 'a'), storedStrip('cards', ['kaarten' => [['titel' => 'Trainen']]], id: 'b'), storedStrip('cards', id: 'h', visible: false), storedStrip('cards', id: 'n')])
        ->create(['title' => 'Lid *worden*']);

    $answer = describeTarget($page, ['page' => $target->id, 'strip' => 'b']);

    expect($answer['target'])->toBe(['page' => $target->id, 'strip' => 'b'])
        ->and($answer['kind'])->toBe('page')
        ->and($answer['button'])->toBe(['title' => 'Lid worden › Kaarten · Trainen', 'sub' => 'Strook op een pagina · /lid-worden#cards', 'line' => 'Opent in hetzelfde tabblad.'])
        ->and($answer['href'])->toBe('/lid-worden#cards')
        ->and($answer['options'])->toBe(['new_tab'])
        ->and($answer['elsewhere'])->toBeNull()
        ->and($answer['strips'])->toBe([
            ['id' => 'a', 'label' => 'Hero', 'anchor' => 'hero'],
            ['id' => 'b', 'label' => 'Kaarten · Trainen', 'anchor' => 'cards'],
            ['id' => 'h', 'label' => 'Kaarten (verborgen)', 'anchor' => 'cards-2'],
            ['id' => 'n', 'label' => 'Kaarten (concept)', 'anchor' => 'cards-3'],
        ])
        ->and($answer['strips_title'])->toBe('Naar een plek op Lid worden')
        ->and($answer['icon'])->toBe('strip')
        ->and(describeTarget($page, ['page' => $target->id])['strips'])->toHaveCount(4)
        ->and(describeTarget($page, ['page' => $target->id])['icon'])->toBe('page')
        ->and(describeTarget($page, ['page' => Page::factory()->create()->id])['strips_title'])->toBeNull()
        ->and(describeTarget($page, ['url' => 'https://elsewhere.example'])['strips'])->toBe([])
        ->and(describeTarget($page, ['url' => 'https://elsewhere.example'])['strips_title'])->toBeNull();
});

it('says a strip is a draft, hidden or gone, and names a strip of an article', function (): void {
    useCollections();
    $page = Page::factory()->create(['title' => 'Hier']);
    $target = Page::factory()->published()->at('/lid-worden')
        ->withStrips([storedStrip('hero', id: 'a'), storedStrip('hero', id: 'h', visible: false)])
        ->withDraft([storedStrip('hero', id: 'a'), storedStrip('hero', id: 'h', visible: false), storedStrip('hero', id: 'n')])
        ->create(['title' => 'Lid worden']);
    $article = Page::factory()->article(newsOverview())->published()->at('/nieuws/open-dag')->withStrips([storedStrip('hero', id: 'a')])->create(['title' => 'Open dag']);

    expect(describeTarget($page, ['page' => $target->id, 'strip' => 'n'])['button']['sub'])->toBe('Strook (concept) · /lid-worden#hero-3')
        ->and(describeTarget($page, ['page' => $target->id, 'strip' => 'h'])['button']['sub'])->toBe('Strook (verborgen) · /lid-worden#hero-2')
        ->and(describeTarget($page, ['page' => $target->id, 'strip' => 'h'])['href'])->toBeNull()
        ->and(describeTarget($page, ['page' => $target->id, 'strip' => 'x'])['button'])->toBe([
            'title' => 'Deze strook bestaat niet meer',
            'sub' => 'Kies een andere bestemming',
            'line' => 'Opent in hetzelfde tabblad.',
        ])
        ->and(describeTarget($page, ['page' => $article->id, 'strip' => 'a']))->toMatchArray([
            'kind' => 'article',
            'href' => '/nieuws/open-dag#hero',
            'button' => ['title' => 'Open dag › Hero', 'sub' => 'Strook in een bericht · /nieuws/open-dag#hero', 'line' => 'Opent in hetzelfde tabblad.'],
        ]);
});

it('says how a place differs from the default of its destination', function (): void {
    $page = Page::factory()->create();

    $sameTab = describeTarget($page, ['url' => 'https://elsewhere.example/agenda', 'new_tab' => '0']);
    $rel = describeTarget($page, ['url' => 'https://elsewhere.example/agenda', 'rel' => ['sponsored', 'nofollow']]);
    $back = describeTarget($page, ['url' => 'https://elsewhere.example/agenda', 'new_tab' => '1', 'rel' => '']);

    expect($sameTab['chosen'])->toBe(['new_tab' => false, 'rel' => []])
        ->and($sameTab['differs'])->toBeTrue()
        ->and($sameTab['button']['line'])->toBe('Opent in hetzelfde tabblad. Wijkt af van de standaard.')
        ->and($rel['chosen'])->toBe(['new_tab' => true, 'rel' => ['nofollow', 'sponsored']])
        ->and($rel['differs'])->toBeTrue()
        ->and($back['differs'])->toBeFalse()
        ->and($back['button']['line'])->toBe('Opent in een nieuw tabblad.');
});

it('names an outside address with its check and the other pages it stands on', function (): void {
    Carbon::setTestNow('2026-12-14 12:00:00');
    $page = Page::factory()->create(['title' => 'Hier']);
    $link = ResolveLink::run(LinkTarget::from(['url' => 'https://www.elsewhere.example/agenda']) ?? throw new RuntimeException);
    $link?->forceFill(['sponsored' => true, 'check_status' => LinkCheckStatus::Works, 'response_ms' => 420, 'checked_at' => '2026-12-14 06:10:00'])->save();
    $teams = Page::factory()->create(['title' => '*Teams*']);
    $agenda = Page::factory()->create(['title' => 'Agenda']);
    LinkUsage::factory()->create(['link_id' => $link?->id, 'page_id' => $page->id]);
    LinkUsage::factory()->create(['link_id' => $link?->id, 'page_id' => $teams->id, 'strip_id' => 's1', 'text' => 'Bekijk de agenda']);
    LinkUsage::factory()->create(['link_id' => $link?->id, 'page_id' => $agenda->id, 'strip_id' => 's2', 'text' => null]);

    $answer = describeTarget($page, ['url' => 'https://www.elsewhere.example/agenda']);

    expect($answer['kind'])->toBe('address')
        ->and($answer['button'])->toBe([
            'title' => 'elsewhere.example/agenda',
            'sub' => 'Extern adres · ook op 2 andere pagina’s',
            'line' => 'Opent in een nieuw tabblad.',
        ])
        ->and($answer['options'])->toBe(['new_tab', 'nofollow', 'sponsored', 'ugc'])
        ->and($answer['defaults'])->toBe(['new_tab' => true, 'rel' => ['sponsored']])
        ->and($answer['default_text'])->toBe('Standaard voor deze bestemming: nieuw tabblad, met sponsored.')
        ->and($answer['check'])->toBe(['text' => 'Werkt · antwoordt in 0,4 s · laatst gecontroleerd vandaag', 'state' => 'works'])
        ->and($answer['elsewhere'])->toBe([
            'text' => 'Deze bestemming staat ook op 2 andere pagina’s',
            'places' => [
                ['title' => 'Agenda', 'text' => null],
                ['title' => 'Teams', 'text' => 'linktekst “Bekijk de agenda”'],
            ],
            'more' => null,
        ]);
});

it('says of a new outside address that it has no rel by default and is not checked yet', function (): void {
    $answer = describeTarget(Page::factory()->create(), ['url' => 'https://elsewhere.example/']);

    expect($answer['button']['sub'])->toBe('Extern adres')
        ->and($answer['default_text'])->toBe('Standaard voor deze bestemming: nieuw tabblad, zonder nofollow, sponsored of ugc.')
        ->and($answer['check'])->toBeNull()
        ->and($answer['elsewhere'])->toBeNull();
});

it('makes an address of the site that is a page that page', function (): void {
    $page = Page::factory()->create();
    $teams = Page::factory()->published()->at('/teams')->create(['title' => 'Teams']);

    expect(describeTarget($page, ['url' => 'https://site.example/teams']))->toMatchArray(['target' => ['page' => $teams->id], 'kind' => 'page'])
        ->and(describeTarget($page, ['url' => '/agenda']))->toMatchArray([
            'target' => ['url' => '/agenda'],
            'kind' => 'address',
            'button' => ['title' => '/agenda', 'sub' => 'Adres op je site', 'line' => 'Opent in hetzelfde tabblad.'],
        ]);
});

it('names a document of the media library by its file name, its kind, its size and its folder, opening in a new tab', function (): void {
    $page = Page::factory()->create();
    $file = Media::factory()->document()->in(MediaFolder::factory()->create(['name' => 'Documenten']))->create(['name' => 'reglement', 'size' => 140_000]);
    $loose = Media::factory()->document()->create(['name' => 'folder', 'size' => 2_400_000]);

    $answer = describeTarget($page, ['file' => (string) $file->id]);

    expect($answer['target'])->toBe(['file' => $file->id])
        ->and($answer['kind'])->toBe('file')
        ->and($answer['button'])->toBe(['title' => 'reglement.pdf', 'sub' => 'Bestand uit Media · pdf · 140 kB · map Documenten', 'line' => 'Opent in een nieuw tabblad.'])
        ->and($answer['href'])->toBe("https://site.example/made-cms/file/{$file->ulid}/reglement")
        ->and($answer['options'])->toBe(['new_tab'])
        ->and($answer['defaults'])->toBe(['new_tab' => true, 'rel' => []])
        ->and($answer['default_text'])->toBe('Standaard voor deze bestemming: nieuw tabblad.')
        ->and($answer['check'])->toBeNull()
        ->and(describeTarget($page, ['file' => $file->id, 'new_tab' => '0'])['button']['line'])->toBe('Opent in hetzelfde tabblad. Wijkt af van de standaard.')
        ->and(describeTarget($page, ['file' => $loose->id])['button']['sub'])->toBe('Bestand uit Media · pdf · 2,4 MB');
});

it('makes the lasting link of a document that document, and says a file that left the library is gone', function (): void {
    $page = Page::factory()->create();
    $file = Media::factory()->document()->create(['name' => 'reglement']);

    expect(describeTarget($page, ['url' => "https://site.example/made-cms/file/{$file->ulid}/reglement"])['target'])->toBe(['file' => $file->id])
        ->and(describeTarget($page, ['file' => missingId()]))->toMatchArray([
            'kind' => 'file',
            'href' => null,
            'options' => [],
            'button' => ['title' => 'Deze bestemming bestaat niet meer', 'sub' => 'Kies een andere bestemming', 'line' => ''],
        ]);
});

it('names an email with its subject and a phone number, without options', function (): void {
    $page = Page::factory()->create();

    $mail = describeTarget($page, ['email' => 'info@site.example', 'subject' => 'Lid worden']);
    $phone = describeTarget($page, ['tel' => '+31 78 000 00 00']);

    expect($mail)->toMatchArray([
        'target' => ['email' => 'info@site.example', 'subject' => 'Lid worden'],
        'kind' => 'email',
        'button' => ['title' => 'info@site.example', 'sub' => 'E-mail · onderwerp: Lid worden', 'line' => 'Opent het e-mailprogramma van de bezoeker.'],
        'options' => [],
        'default_text' => null,
    ])
        ->and(describeTarget($page, ['email' => 'info@site.example'])['button']['sub'])->toBe('E-mail')
        ->and($phone)->toMatchArray([
            'target' => ['tel' => '+31780000000'],
            'kind' => 'phone',
            'button' => ['title' => '+31780000000', 'sub' => 'Telefoon', 'line' => 'Belt het nummer op een telefoon.'],
            'options' => [],
        ]);
});

it('answers no destination for what is not one (yet), never an error', function (array $query): void {
    expect(describeTarget(Page::factory()->create(), $query))->toBe(['target' => null]);
})->with([
    'nothing' => [[]],
    'half an address' => [['url' => 'elsewhere']],
    'another site written as a path' => [['url' => '//elsewhere.example']],
    'half an email' => [['email' => 'info@']],
    'letters as a phone number' => [['tel' => 'bel ons']],
    'two at once' => [['url' => 'https://elsewhere.example/', 'tel' => '0780000000']],
    'a subject without an email' => [['url' => 'https://elsewhere.example/', 'subject' => 'Hallo']],
    'a page that is not a number' => [['page' => 'teams']],
    'a strip without a page' => [['strip' => 'a']],
    'a strip that is no id' => [['page' => '5', 'strip' => 'over ons']],
]);

it('is never kept by the browser', function (): void {
    $response = $this->actingAs(Editor::factory()->create(), 'made-cms')
        ->getJson('made-cms/pages/'.Page::factory()->create()->id.'/links/target?url=/agenda');

    expect($response->headers->getCacheControlDirective('no-store'))->toBeTrue();
});

it('opens for whoever edits the page, and for nobody else', function (): void {
    useCollections();
    $page = Page::factory()->create();
    $article = Page::factory()->article(newsOverview())->create();
    $seo = Editor::factory()->withRoles(Role::SeoSpecialist)->create();

    $this->actingAs($seo, 'made-cms')->getJson('made-cms/pages/'.$page->id.'/links/target?url=/agenda')->assertOk();
    $this->actingAs($seo, 'made-cms')->getJson('made-cms/pages/'.$article->id.'/links/target?url=/agenda')->assertForbidden();
    $this->actingAs($seo, 'made-cms')->getJson('made-cms/pages/'.missingId().'/links/target?url=/agenda')->assertNotFound();
});

it('answers 401 to a guest', function (): void {
    $this->getJson('made-cms/pages/'.Page::factory()->create()->id.'/links/target?url=/agenda')->assertUnauthorized();
});

it('leads to the panel of a stored destination in Links, for an editor who opens it', function (Role $role, bool $leads): void {
    $link = address('https://example.org/club');
    $page = pageLinking('Teams', []);
    $editor = Editor::factory()->withRoles($role)->create();

    expect(describeTarget($page, ['url' => 'https://example.org/club'], $editor)['links_url'])
        ->toBe($leads ? '/made-cms/links?link='.$link->id.'#made-cms-afwerken' : null)
        ->and(describeTarget($page, ['url' => 'https://example.org/nieuw'], $editor)['links_url'])->toBeNull();
})->with([
    'the SEO specialist' => [Role::SeoSpecialist, true],
    'the webmaster' => [Role::Webmaster, true],
    'the content manager' => [Role::ContentManager, false],
]);
