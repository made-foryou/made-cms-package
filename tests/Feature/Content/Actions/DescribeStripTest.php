<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Content\Actions\DescribeStrip;
use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Exceptions\StripNotFound;
use Made\CmsPackage\Content\Exceptions\UnknownStripType;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Tests\Fixtures\Strips\Banner;
use Made\CmsPackage\Tests\Fixtures\Strips\Columns;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;
use Made\CmsPackage\Tests\Fixtures\Strips\Membership;
use Made\CmsPackage\Tests\Fixtures\Strips\Poster;

beforeEach(function (): void {
    useStripTypes();
});

it('describes a strip with the fields of its type and its values', function (): void {
    $page = Page::factory()->withDraft([storedStrip('cards', ['kaarten' => [['id' => 'k1', 'titel' => 'Een']]], id: 'a')])->create();

    $strip = DescribeStrip::run($page, 'a');

    expect($strip->toArray())->toMatchArray([
        'id' => 'a',
        'type' => 'cards',
        'label' => 'Kaarten',
        'visible' => true,
        'values' => ['kaarten' => [['id' => 'k1', 'titel' => 'Een']]],
    ])->and(array_column($strip->fields, 'key'))->toBe(['kaarten'])
        ->and($strip->fields[0]['type'])->toBe('items');
});

it('describes the draft instead of the published strip', function (): void {
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['kop' => 'Live'], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Concept'], visible: false, id: 'a')])
        ->create();

    $strip = DescribeStrip::run($page, 'a');

    expect($strip->values['kop'])->toBe('Concept')
        ->and($strip->visible)->toBeFalse();
});

it('describes the published strip of a page without a draft', function (): void {
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['kop' => 'Live'], id: 'a')])->create();

    expect(DescribeStrip::run($page, 'a')->values['kop'])->toBe('Live');
});

it('gives every field a value, a missing one its default, in the order of the type', function (): void {
    $page = Page::factory()->withDraft([storedStrip('hero', ['intro' => 'Hallo'], id: 'a')])->create();

    expect(DescribeStrip::run($page, 'a')->values)->toBe([
        'label' => null,
        'kop' => 'Welkom',
        'intro' => 'Hallo',
        'tekst' => null,
        'actie' => null,
        'knoppen' => [],
        'foto' => null,
    ]);
});

it('describes rich text cleaned, also when it reached the database without the package', function (): void {
    $page = Page::factory()->withDraft([
        storedStrip('hero', ['tekst' => '<p>Welkom</p><img src="x" onerror="alert(1)"><a href="javascript:alert(1)">klik</a>'], id: 'a'),
    ])->create();

    expect(DescribeStrip::run($page, 'a')->values['tekst'])->toBe('<p>Welkom</p>klik');
});

it('tells which rich text takes tables, also in an item of a list', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new InlineStripType('tarieven', [
        RichText::make('tekst')->tables(),
        RichText::make('noot'),
        Items::make('groepen', [RichText::make('uitleg')->tables()]),
    ])]));
    $page = Page::factory()->withDraft([storedStrip('tarieven', id: 'a')])->create();

    $fields = DescribeStrip::run($page, 'a')->fields;

    expect($fields[0]['tables'] ?? null)->toBeTrue()
        ->and($fields[1]['tables'] ?? null)->toBeFalse()
        ->and($fields[2]['fields'][0]['tables'] ?? null)->toBeTrue();
});

it('tells which rich text takes sub-headings and what a heading becomes, also in an item of a list', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new InlineStripType('tarieven', [
        RichText::make('tekst')->headings(['h2', 'h3']),
        RichText::make('noot'),
        Items::make('groepen', [RichText::make('uitleg')->headings(['h4'])]),
    ])]));
    $page = Page::factory()->withDraft([storedStrip('tarieven', id: 'a')])->create();

    $fields = DescribeStrip::run($page, 'a')->fields;

    expect(array_column($fields[0]['blocks'] ?? [], 'value'))->toBe(['p', 'h2', 'h3'])
        ->and($fields[0]['heading_map']['h1'] ?? null)->toBe('h2')
        ->and($fields[1]['blocks'] ?? null)->toBe([])
        ->and($fields[1]['heading_map']['h2'] ?? null)->toBe('p')
        ->and(array_column($fields[2]['fields'][0]['blocks'] ?? [], 'label'))->toBe(['Alinea', 'Tussenkop'])
        ->and($fields[2]['fields'][0]['heading_map']['h2'] ?? null)->toBe('h4');
});

it('leaves out stored values of fields the type no longer has', function (): void {
    $page = Page::factory()->withDraft([storedStrip('cards', ['kaarten' => [], 'oud' => 'weg'], id: 'a')])->create();

    expect(DescribeStrip::run($page, 'a')->values)->toBe(['kaarten' => []]);
});

it('refuses a strip that is not on the page', function (): void {
    $page = Page::factory()->withDraft([storedStrip('hero', id: 'a')])->create();

    expect(fn (): mixed => DescribeStrip::run($page, 'x'))->toThrow(StripNotFound::class);
});

it('refuses a strip of a type that is no longer in the catalogue', function (): void {
    $page = Page::factory()->withDraft([storedStrip('oud', ['x' => 1], id: 'a')])->create();

    expect(fn (): mixed => DescribeStrip::run($page, 'a'))->toThrow(UnknownStripType::class);
});

it('describes a heading stored as text as a text with its level', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Banner]));
    $page = Page::factory()->withDraft([storedStrip('banner', ['kop' => 'Welkom', 'kaarten' => [['id' => 'k1', 'titel' => 'Teams']]], id: 'a')])->create();

    expect(DescribeStrip::run($page, 'a')->values)->toBe([
        'kop' => ['text' => 'Welkom', 'tag' => 'h2'],
        'label' => null,
        'kaarten' => [['id' => 'k1', 'titel' => ['text' => 'Teams', 'tag' => 'h3']]],
    ]);
});

it('describes a heading stored before its styles with the default style, and its styles for the side panel', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Poster]));
    $page = Page::factory()->withDraft([storedStrip('poster', ['kop' => ['text' => 'Welkom', 'tag' => 'span']], id: 'a')])->create();
    $description = DescribeStrip::run($page, 'a');
    $field = $description->fields[0];

    expect($description->values['kop'])->toBe(['text' => 'Welkom', 'tag' => 'span', 'style' => 'h1'])
        ->and($field['style'])->toBe('h1')
        ->and(array_column($field['styles'], 'value'))->toBe(['h1', 'h2', 'h3'])
        ->and(array_column($description->fields[1]['fields'][0]['styles'], 'value'))->toBe(['h2', 'h3']);
});

it('describes a number and an amount stored as text in their stored form, and a text that is neither as nothing', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Membership]));
    $page = Page::factory()->withDraft([storedStrip('membership', ['leden' => '120', 'inschrijfgeld' => 'gratis', 'tarieven' => [['id' => 'k1', 'bedrag' => '95,50']]], id: 'a')])->create();

    expect(DescribeStrip::run($page, 'a')->values)->toBe([
        'kop' => null,
        'leden' => 120,
        'inschrijfgeld' => null,
        'tarieven' => [['id' => 'k1', 'bedrag' => ['cents' => 9550, 'currency' => 'EUR']]],
    ]);
});

it('gives the files of the images of the strip, also in a list, for the side panel', function (): void {
    Storage::fake('public');
    $photo = Media::factory()->create();
    $icon = Media::factory()->create();
    $other = Media::factory()->create();
    $page = Page::factory()->withDraft([
        storedStrip('cards', ['kaarten' => [['id' => 'k1', 'titel' => 'Een', 'icoon' => $icon->id]]], id: 'a'),
        storedStrip('hero', ['foto' => (string) $photo->id], id: 'b'),
        storedStrip('hero', ['foto' => $other->id], id: 'c'),
    ])->create();

    expect(array_keys(DescribeStrip::run($page, 'a')->media->files))->toBe([$icon->id])
        ->and(array_keys(DescribeStrip::run($page, 'b')->media->files))->toBe([$photo->id])
        ->and(DescribeStrip::run($page, 'b')->values['foto'])->toBe($photo->id);
});

it('gives no files for a strip without images, without asking for the media disk', function (): void {
    config(['made-cms-package.media.disk' => 'nope']);
    $page = Page::factory()->withDraft([storedStrip('hero', ['kop' => 'Zonder foto'], id: 'a')])->create();

    expect(DescribeStrip::run($page, 'a')->media->files)->toBe([]);
});

it('gives its links as the side panel sends them, an email with its subject and a phone number apart, with how they open there, and a link to a page that is gone as it is', function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    $target = Page::factory()->at('/over-ons')->create();
    $gone = Page::factory()->create();
    $about = Link::factory()->toPage($target)->create();
    $email = ResolveLink::run(LinkTarget::from(['email' => 'info@ttvmerwestad.nl', 'subject' => 'Lid worden']) ?? throw new LogicException);
    $phone = ResolveLink::run(LinkTarget::from(['tel' => '078 613 00 00']) ?? throw new LogicException);
    $lost = Link::factory()->toPage($gone)->create();
    $gone->forceDelete();
    $page = Page::factory()->withDraft([storedStrip('hero', [
        'actie' => ['text' => 'Over ons', 'link' => ['link' => $about->id, 'new_tab' => true]],
        'knoppen' => [
            ['id' => 'k1', 'tekst' => 'Mail', 'gaat_naar' => ['link' => $email?->id]],
            ['id' => 'k2', 'tekst' => 'Bel', 'gaat_naar' => ['link' => $phone?->id]],
            ['id' => 'k3', 'tekst' => 'Weg', 'gaat_naar' => ['link' => $lost->id]],
            ['id' => 'k4', 'tekst' => 'Oud', 'gaat_naar' => ['url' => '/oud']],
        ],
    ], id: 'a')])->create();

    $values = DescribeStrip::run($page, 'a')->values;

    expect($values['actie']['link'])->toBe(['page' => $target->id, 'new_tab' => true])
        ->and(array_column($values['knoppen'], 'gaat_naar'))->toBe([
            ['email' => 'info@ttvmerwestad.nl', 'subject' => 'Lid worden'],
            ['tel' => '0786130000'],
            ['link' => $lost->id],
            ['url' => '/oud'],
        ]);
});

it('tells which fields show for a choice, and gives a field the choice hides as its default', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Columns]));
    $page = Page::factory()->withDraft([storedStrip('kolommen', ['aantal' => '2', 'kolom_2' => '<p>Twee</p>', 'kolom_3' => '<p>Van voor de keuze</p>'], id: 'a')])->create();

    $strip = DescribeStrip::run($page, 'a');

    expect(array_column($strip->fields, 'show_when', 'key'))->toMatchArray([
        'aantal' => null,
        'kolom_2' => ['field' => 'aantal', 'values' => ['2', '3']],
        'kolom_3' => ['field' => 'aantal', 'values' => ['3']],
    ])->and($strip->values)->toMatchArray(['kolom_2' => '<p>Twee</p>', 'kolom_3' => null]);
});

it('gives the links in a text as the side panel sends them, and a link to a page that is gone as it is', function (): void {
    config(['app.url' => 'https://site.example']);
    $target = Page::factory()->at('/over-ons')->create();
    $gone = Page::factory()->create();
    $about = Link::factory()->toPage($target)->create();
    $email = ResolveLink::run(LinkTarget::from(['email' => 'info@example.org', 'subject' => 'Lid worden']) ?? throw new LogicException);
    $lost = Link::factory()->toPage($gone)->create();
    $gone->forceDelete();
    $page = Page::factory()->withDraft([storedStrip('hero', ['tekst' => "<p><a data-cms-link=\"{$about->id}\" data-cms-new-tab=\"true\">Over ons</a> "
        ."<a data-cms-link=\"{$email?->id}\">Mail</a> <a data-cms-link=\"{$lost->id}\">Weg</a> <a href=\"/oud\">Oud</a></p>"], id: 'a')])->create();

    expect(html_entity_decode((string) DescribeStrip::run($page, 'a')->values['tekst']))->toBe("<p><a data-cms-page=\"{$target->id}\" data-cms-new-tab=\"true\">Over ons</a> "
        ."<a href=\"mailto:info@example.org?subject=Lid%20worden\">Mail</a> <a data-cms-link=\"{$lost->id}\">Weg</a> <a href=\"/oud\">Oud</a></p>");
});
