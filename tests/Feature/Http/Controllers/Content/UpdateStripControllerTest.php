<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\CheckLinks;
use Made\CmsPackage\Content\Attention\BrokenLinkSource;
use Made\CmsPackage\Content\Data\AttentionContext;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Tests\Fixtures\Strips\Banner;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;
use Made\CmsPackage\Tests\Fixtures\Strips\Membership;
use Made\CmsPackage\Tests\Fixtures\Strips\Poster;

beforeEach(function (): void {
    useStripTypes();
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/**
 * Valid values for every field of the fixture Hero.
 *
 * @return array<string, mixed>
 */
function panelHero(): array
{
    return [
        'label' => 'Tafeltennis',
        'kop' => 'TTV Merwestad',
        'intro' => 'Sinds 1982.',
        'tekst' => '<p>Welkom</p>',
        'actie' => ['text' => 'Lid worden', 'link' => ['url' => '/lid-worden']],
        'knoppen' => [['tekst' => 'Lid worden', 'gaat_naar' => ['url' => '/lid-worden'], 'stijl' => 'primary']],
    ];
}

function heroPage(): Page
{
    return Page::factory()->published()->withStrips([storedStrip('hero', panelHero(), id: 'a')])->create();
}

it('saves the values of a strip in the draft and answers with what it stored', function (): void {
    $page = heroPage();

    $response = $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => [...panelHero(), 'kop' => 'Nieuwe kop']])
        ->assertOk()
        ->assertJsonPath('strip.id', 'a')
        ->assertJsonPath('strip.visible', true)
        ->assertJsonPath('strip.values.kop', 'Nieuwe kop');

    $stored = $page->refresh();

    expect($stored->draft_strips[0]['values']['kop'] ?? null)->toBe('Nieuwe kop')
        ->and($stored->strips[0]['values']['kop'] ?? null)->toBe('TTV Merwestad')
        ->and($response->headers->getCacheControlDirective('no-store'))->toBeTrue();
});

it('gives a new item an id and hands it back', function (): void {
    $page = heroPage();
    $knop = ['tekst' => 'Meer', 'gaat_naar' => ['url' => '#over-ons']];

    $values = $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => [...panelHero(), 'knoppen' => [$knop]]])
        ->assertOk()
        ->json('strip.values');

    expect($values['knoppen'][0]['id'])->toBeString()->not->toBeEmpty()
        ->and($page->refresh()->draft_strips[0]['values']['knoppen'][0]['id'] ?? null)->toBe($values['knoppen'][0]['id']);
});

it('cleans rich text before it stores it', function (): void {
    $page = heroPage();

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => [...panelHero(), 'tekst' => '<p><b>Vet</b> en <strong>sterk</strong></p><script>x</script>']])
        ->assertOk()
        ->assertJsonPath('strip.values.tekst', '<p>Vet en <strong>sterk</strong></p>');
});

it('stores a table in rich text that takes tables, and only its words in rich text that does not', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new InlineStripType('tarieven', [
        RichText::make('tekst')->tables(),
        RichText::make('noot'),
    ])]));
    $page = Page::factory()->published()->withStrips([storedStrip('tarieven', id: 'a')])->create();
    $table = '<table class="prijzen"><tr><th>Groep</th><th>Per jaar</th></tr><tr><td><p>Jeugd</p></td><td>€ 120</td></tr></table>';

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => ['tekst' => $table, 'noot' => $table]])
        ->assertOk()
        ->assertJsonPath('strip.values.tekst', '<table><thead><tr><th>Groep</th><th>Per jaar</th></tr></thead><tbody><tr><td>Jeugd</td><td>€ 120</td></tr></tbody></table>')
        ->assertJsonPath('strip.values.noot', 'GroepPer jaar<p>Jeugd</p>€ 120');
});

it('stores the sub-headings of rich text that takes them, and paragraphs in rich text that does not', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new InlineStripType('tekst', [
        RichText::make('tekst')->headings(['h2', 'h3']),
        RichText::make('noot'),
    ])]));
    $page = Page::factory()->published()->withStrips([storedStrip('tekst', id: 'a')])->create();
    $html = '<h1 class="titel">Jaarverslag</h1><p>Een goed jaar.</p><h4>Leden</h4>';

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => ['tekst' => $html, 'noot' => $html]])
        ->assertOk()
        ->assertJsonPath('strip.values.tekst', '<h2>Jaarverslag</h2><p>Een goed jaar.</p><h3>Leden</h3>')
        ->assertJsonPath('strip.values.noot', '<p>Jaarverslag</p><p>Een goed jaar.</p><p>Leden</p>');
});

it('stores a link to a page of the site', function (): void {
    $about = Page::factory()->create();
    $page = heroPage();
    $knop = ['tekst' => 'Over ons', 'gaat_naar' => ['page' => (string) $about->id]];

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => [...panelHero(), 'knoppen' => [$knop]]])
        ->assertOk()
        ->assertJsonPath('strip.values.knoppen.0.gaat_naar', ['page' => $about->id]);
});

it('makes a link in a text a destination the check and the attention points know, and hands it back as it came', function (): void {
    config(['app.url' => 'https://site.example']);
    $about = Page::factory()->create();
    $page = heroPage();
    $text = "<p>Over <a data-cms-page=\"{$about->id}\" data-cms-new-tab=\"true\">ons</a> en <a href=\"/weg\">de oude club</a></p>";

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => [...panelHero(), 'tekst' => $text]])
        ->assertOk()
        ->assertJsonPath('strip.values.tekst', $text);

    $link = Link::query()->where('page_id', $about->id)->sole();
    $gone = Link::query()->where('url', '/weg')->sole();

    expect($page->refresh()->draft_strips[0]['values']['tekst'] ?? null)
        ->toBe("<p>Over <a data-cms-link=\"{$link->id}\" data-cms-new-tab=\"true\">ons</a> en <a data-cms-link=\"{$gone->id}\">de oude club</a></p>");

    Http::fake(['*/weg' => Http::response('', 404), '*' => Http::response()]);
    CheckLinks::run();

    expect($gone->refresh()->check_status)->toBe(LinkCheckStatus::Broken)
        ->and(app(BrokenLinkSource::class)->items($page, new AttentionContext)[0]->details)->toMatchArray(['count' => 1, 'target' => '/weg']);
});

it('refuses values that break the strip type, with a message per field', function (array $change, string $path, string $message): void {
    $page = heroPage();

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => [...panelHero(), ...$change]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$path => $message]);

    expect($page->refresh()->draft_strips)->toBeNull();
})->with([
    'text: required' => [['kop' => ''], 'kop', 'Vul Kop in.'],
    'text: too long' => [['label' => str_repeat('a', 256)], 'label', 'Label mag niet langer zijn dan 255 tekens.'],
    'long text: not text' => [['intro' => ['a']], 'intro', 'Intro moet tekst zijn.'],
    'rich text: too long' => [['tekst' => str_repeat('a', 65536)], 'tekst', 'Tekst mag niet langer zijn dan 65535 tekens.'],
    'text: a link to an unknown page' => [['tekst' => '<p><a data-cms-page="'.missingId().'">Ga</a></p>'], 'tekst', 'De gekozen pagina bij Tekst bestaat niet.'],
    'link: unknown page' => [['knoppen' => [['tekst' => 'Ga', 'gaat_naar' => ['page' => missingId()]]]], 'knoppen.0.gaat_naar', 'De gekozen pagina bij Gaat naar bestaat niet.'],
    'link: invalid address' => [['knoppen' => [['tekst' => 'Ga', 'gaat_naar' => ['url' => 'javascript:alert(1)']]]], 'knoppen.0.gaat_naar', 'Het adres bij Gaat naar is ongeldig. Begin met https://, mailto:, tel:, / of #.'],
    'button: no text' => [['actie' => ['link' => ['url' => '/']]], 'actie.text', 'Vul Tekst in.'],
    'choice: outside the options' => [['knoppen' => [['tekst' => 'Ga', 'gaat_naar' => ['url' => '/'], 'stijl' => 'groot']]], 'knoppen.0.stijl', 'Kies bij Stijl een van de mogelijkheden.'],
    'items: too few' => [['knoppen' => []], 'knoppen', 'Knoppen heeft er minstens 1 nodig.'],
    'items: too many' => [['knoppen' => array_fill(0, 3, ['tekst' => 'Ga', 'gaat_naar' => ['url' => '/']])], 'knoppen', 'Knoppen mag er niet meer dan 2 hebben.'],
    'items: unknown field' => [['knoppen' => [['tekst' => 'Ga', 'gaat_naar' => ['url' => '/'], 'kleur' => 'rood']]], 'knoppen.0', 'Item heeft niet de juiste vorm.'],
]);

/**
 * Valid values for every field of the fixture Membership, as the side panel sends them.
 *
 * @return array<string, mixed>
 */
function panelMembership(): array
{
    return [
        'kop' => 'Lid worden',
        'leden' => 120,
        'inschrijfgeld' => '25',
        'tarieven' => [['groep' => 'Senioren', 'bedrag' => '187,50']],
    ];
}

function membershipPage(): Page
{
    app()->instance(StripTypes::class, new StripTypes([new Membership]));

    return Page::factory()->published()->withStrips([storedStrip('membership', ['kop' => 'Lid worden', 'leden' => 100], id: 'm')])->create();
}

it('stores a number as a number and an amount in cents, typed or as the panel got it', function (): void {
    $page = membershipPage();

    $this->putJson('made-cms/pages/'.$page->id.'/strips/m', ['values' => [
        ...panelMembership(),
        'tarieven' => [['groep' => 'Senioren', 'bedrag' => '187,5'], ['groep' => 'Jeugd', 'bedrag' => ['cents' => 9500, 'currency' => 'EUR']]],
    ]])
        ->assertOk()
        ->assertJsonPath('strip.values.leden', 120)
        ->assertJsonPath('strip.values.inschrijfgeld', ['cents' => 2500, 'currency' => 'EUR'])
        ->assertJsonPath('strip.values.tarieven.0.bedrag', ['cents' => 18750, 'currency' => 'EUR'])
        ->assertJsonPath('strip.values.tarieven.1.bedrag', ['cents' => 9500, 'currency' => 'EUR']);

    $values = $page->refresh()->draft_strips[0]['values'] ?? [];

    expect($values['leden'] ?? null)->toBe(120)
        ->and($values['inschrijfgeld'] ?? null)->toBeStoredAs(['cents' => 2500, 'currency' => 'EUR']);
});

it('refuses a number or an amount that breaks the strip type, with a message per field', function (array $change, string $path, string $message): void {
    $page = membershipPage();

    $this->putJson('made-cms/pages/'.$page->id.'/strips/m', ['values' => [...panelMembership(), ...$change]])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$path => $message]);

    expect($page->refresh()->draft_strips)->toBeNull();
})->with([
    'number: required' => [['leden' => null], 'leden', 'Vul Leden in.'],
    'number: text' => [['leden' => 'veel'], 'leden', 'Vul bij Leden een heel getal in.'],
    'number: a fraction' => [['leden' => '12,5'], 'leden', 'Vul bij Leden een heel getal in.'],
    'number: too low' => [['leden' => -1], 'leden', 'Leden moet minstens 0 zijn.'],
    'number: too high' => [['leden' => 5001], 'leden', 'Leden mag hoogstens 5000 zijn.'],
    'amount: text' => [['inschrijfgeld' => 'gratis'], 'inschrijfgeld', 'Vul bij Inschrijfgeld een bedrag in, zoals 1850 of 1850,50.'],
    'amount: a dot between the thousands' => [['inschrijfgeld' => '1.850'], 'inschrijfgeld', 'Vul bij Inschrijfgeld een bedrag in, zoals 1850 of 1850,50.'],
    'amount: cents' => [['inschrijfgeld' => '25,50'], 'inschrijfgeld', 'Vul bij Inschrijfgeld een bedrag zonder centen in.'],
    'amount: too low' => [['inschrijfgeld' => '-5'], 'inschrijfgeld', 'Inschrijfgeld moet minstens € 0 zijn.'],
    'amount in a list: required' => [['tarieven' => [['groep' => 'Jeugd', 'bedrag' => null]]], 'tarieven.0.bedrag', 'Vul Bedrag in.'],
    'amount in a list: too high' => [['tarieven' => [['groep' => 'Jeugd', 'bedrag' => '1000,01']]], 'tarieven.0.bedrag', 'Bedrag mag hoogstens € 1.000 zijn.'],
]);

it('wants the values of the strip', function (): void {
    $page = heroPage();

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('values');
});

it('answers in English when the launcher locale is English', function (): void {
    config(['made-cms-package.launcher.locale' => 'en']);
    $page = heroPage();

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => [...panelHero(), 'kop' => '']])
        ->assertJsonValidationErrors(['kop' => 'Fill in Kop.']);
});

it('answers 404 for a strip that is not on the page or of an unknown type', function (string $id): void {
    $page = Page::factory()->withDraft([storedStrip('hero', panelHero(), id: 'a'), storedStrip('oud', ['x' => 1], id: 'b')])->create();

    $this->putJson('made-cms/pages/'.$page->id.'/strips/'.$id, ['values' => panelHero()])->assertNotFound();
})->with(['not on the page' => 'x', 'unknown type' => 'b']);

it('answers 401 to a guest', function (): void {
    $page = heroPage();
    auth('made-cms')->logout();

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => panelHero()])->assertUnauthorized();
});

const PANEL_CARD = '3d6b8e2f-4a5c-4d9e-bf0a-2b3c4d5e6f7a';

/**
 * A published banner with its heading at H3 and a card whose title is at H2, edited by an editor with the role.
 */
function bannerPageFor(Role $role): Page
{
    app()->instance(StripTypes::class, new StripTypes([new Banner]));
    test()->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms');

    return Page::factory()->published()->withStrips([
        storedStrip('banner', ['kop' => ['text' => 'Welkom', 'tag' => 'h3'], 'kaarten' => [['id' => PANEL_CARD, 'titel' => ['text' => 'Spelen', 'tag' => 'h2']]]], id: 'a'),
    ])->create();
}

/**
 * Every field of the banner as the side panel sends it, with other texts and other levels.
 *
 * @return array<string, mixed>
 */
function bannerAtNewLevels(): array
{
    return [
        'kop' => ['text' => 'Welkom bij de club', 'tag' => 'h1'],
        'label' => null,
        'kaarten' => [['id' => PANEL_CARD, 'titel' => ['text' => 'Spelen en trainen', 'tag' => 'h3']]],
    ];
}

it('stores the text of a heading but keeps its level for an editor who does not open Meta-overzicht, also in a list', function (Role $role): void {
    $page = bannerPageFor($role);

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => bannerAtNewLevels()])
        ->assertOk()
        ->assertJsonPath('strip.values.kop', ['text' => 'Welkom bij de club', 'tag' => 'h3'])
        ->assertJsonPath('strip.values.kaarten.0.titel', ['text' => 'Spelen en trainen', 'tag' => 'h2']);

    expect($page->refresh()->draft_strips[0]['values']['kop'] ?? null)->toBeStoredAs(['text' => 'Welkom bij de club', 'tag' => 'h3']);
})->with([
    'content manager' => [Role::ContentManager],
    'webmaster' => [Role::Webmaster],
    'owner' => [Role::Owner],
]);

it('changes the level of a heading for an editor who opens Meta-overzicht, also in a list', function (Role $role): void {
    $page = bannerPageFor($role);

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => bannerAtNewLevels()])
        ->assertOk()
        ->assertJsonPath('strip.values.kop', ['text' => 'Welkom bij de club', 'tag' => 'h1'])
        ->assertJsonPath('strip.values.kaarten.0.titel', ['text' => 'Spelen en trainen', 'tag' => 'h3']);
})->with([
    'seo specialist' => [Role::SeoSpecialist],
    'admin' => [Role::Admin],
]);

it('changes the style of a heading for every editor, and its level only for one who opens Meta-overzicht', function (Role $role, string $tag): void {
    app()->instance(StripTypes::class, new StripTypes([new Poster]));
    $this->actingAs(Editor::factory()->withRoles($role)->create(), 'made-cms');
    $page = Page::factory()->published()->withStrips([
        storedStrip('poster', ['kop' => ['text' => 'Welkom', 'tag' => 'h1', 'style' => 'h1']], id: 'a'),
    ])->create();

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => ['kop' => ['text' => 'Welkom', 'tag' => 'span', 'style' => 'h3'], 'kaarten' => []]])
        ->assertOk()
        ->assertJsonPath('strip.values.kop', ['text' => 'Welkom', 'tag' => $tag, 'style' => 'h3']);
})->with([
    'content manager' => [Role::ContentManager, 'h1'],
    'seo specialist' => [Role::SeoSpecialist, 'span'],
]);

it('notes the editor who saves the strip', function (): void {
    $editor = Editor::factory()->create();
    $this->actingAs($editor, 'made-cms');
    $page = heroPage();

    $this->putJson('made-cms/pages/'.$page->id.'/strips/a', ['values' => [...panelHero(), 'kop' => 'Nieuwe kop']])->assertOk();

    expect($page->refresh()->updated_by)->toBe($editor->id);
});
