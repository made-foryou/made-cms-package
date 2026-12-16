<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Content\Actions\ChangeDraft;
use Made\CmsPackage\Content\Actions\RenderStrips;
use Made\CmsPackage\Content\Actions\ReplaceMedia;
use Made\CmsPackage\Content\Actions\UploadMedia;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Content\Data\UploadedMedia;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\StripTypes;
use Made\CmsPackage\Tests\Fixtures\Strips\Banner;
use Made\CmsPackage\Tests\Fixtures\Strips\Columns;
use Made\CmsPackage\Tests\Fixtures\Strips\Downloads;
use Made\CmsPackage\Tests\Fixtures\Strips\Membership;
use Made\CmsPackage\Tests\Fixtures\Strips\Poster;
use Made\CmsPackage\Tests\Fixtures\Strips\Questions;
use Made\CmsPackage\Tests\Fixtures\Strips\Teaser;
use Made\CmsPackage\Tests\Fixtures\Strips\Trail;
use Made\CmsPackage\Tests\Fixtures\Strips\Valid\Hero;

beforeEach(function (): void {
    useStripTypes();
});

it('renders the visible strips of a page in order as their id, type and rendered fields', function (): void {
    $page = Page::factory()->published()->withStrips([
        storedStrip('cards', ['kaarten' => [['titel' => 'Een']]], id: 'a'),
        storedStrip('hero', ['kop' => 'TTV Merwestad', 'knoppen' => [['tekst' => 'Lid worden', 'gaat_naar' => ['url' => '/lid-worden']]]], id: 'b'),
    ])->create();

    expect(RenderStrips::run($page)->toArray())->toBe([
        ['id' => 'a', 'type' => 'cards', 'anchor' => 'cards', 'kaarten' => [['id' => null, 'titel' => 'Een', 'icoon' => null]], 'aantal' => 1],
        [
            'id' => 'b',
            'type' => 'hero',
            'anchor' => 'hero',
            'label' => null,
            'kop' => 'TTV Merwestad',
            'intro' => null,
            'tekst' => null,
            'actie' => null,
            'knoppen' => [['id' => null, 'tekst' => 'Lid worden', 'gaat_naar' => ['href' => '/lid-worden', 'target' => null, 'rel' => null], 'stijl' => null]],
            'foto' => null,
        ],
    ]);
});

it('renders every item of a list with its id', function (): void {
    $page = Page::factory()->published()->withStrips([
        storedStrip('cards', ['kaarten' => [['id' => '6f1d2c3b-4a5e-4f60-8b7c-1d2e3f4a5b6c', 'titel' => 'Een']]], id: 'a'),
    ])->create();

    expect(RenderStrips::run($page)->toArray()[0]['kaarten'] ?? null)
        ->toBe([['id' => '6f1d2c3b-4a5e-4f60-8b7c-1d2e3f4a5b6c', 'titel' => 'Een', 'icoon' => null]]);
});

it('leaves out hidden strips', function (): void {
    $page = Page::factory()->published()->withStrips([
        storedStrip('cards', id: 'a', visible: false),
        storedStrip('cards', id: 'b'),
    ])->create();

    expect(array_column(RenderStrips::run($page)->toArray(), 'id'))->toBe(['b']);
});

it('leaves out strips of a type that is no longer in the catalogue', function (): void {
    $page = Page::factory()->published()->withStrips([
        storedStrip('oud', ['x' => 1], id: 'a'),
        storedStrip('cards', id: 'b'),
    ])->create();

    expect(array_column(RenderStrips::run($page)->toArray(), 'id'))->toBe(['b']);
});

it('renders a page without strips as nothing', function (): void {
    expect(RenderStrips::run(Page::factory()->published()->create())->isEmpty())->toBeTrue();
});

it('renders a link to a page as its current path, and as null once the page is a draft', function (): void {
    $target = Page::factory()->published()->at('/over-ons')->create();
    $page = Page::factory()->published()->withStrips([
        storedStrip('hero', ['knoppen' => [['tekst' => 'Over ons', 'gaat_naar' => ['page' => $target->id]]]], id: 'a'),
    ])->create();

    expect(RenderStrips::run($page)->strips[0]->knoppen[0]['gaat_naar'])->toBe(['href' => '/over-ons', 'target' => null, 'rel' => null]);

    $target->route?->update(['path' => '/wie-we-zijn']);

    expect(RenderStrips::run($page)->strips[0]->knoppen[0]['gaat_naar'])->toBe(['href' => '/wie-we-zijn', 'target' => null, 'rel' => null]);

    $target->update(['status' => 'draft']);

    expect(RenderStrips::run($page)->strips[0]->knoppen[0]['gaat_naar'])->toBeNull();
});

it('reads the destinations of every link of a page at once', function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
    $target = Page::factory()->published()->at('/over-ons')->create();
    $links = [
        Link::factory()->toPage($target)->create(),
        Link::factory()->create(['url' => 'https://www.nttb.nl']),
    ];
    $page = Page::factory()->published()->withStrips([
        storedStrip('hero', ['actie' => ['text' => 'Over ons', 'link' => ['link' => $links[0]->id]], 'knoppen' => [['tekst' => 'Bond', 'gaat_naar' => ['link' => $links[1]->id, 'rel' => ['nofollow']]]]], id: 'a'),
        storedStrip('hero', ['knoppen' => [['tekst' => 'Teams', 'gaat_naar' => ['page' => $target->id]], ['tekst' => 'Ook', 'gaat_naar' => ['link' => $links[0]->id]]]], id: 'b'),
    ])->create();

    DB::enableQueryLog();
    $strips = RenderStrips::run($page);
    $destinations = array_filter(DB::getQueryLog(), static fn (array $query): bool => str_contains($query['query'], quoted('cms_links')));

    expect($destinations)->toHaveCount(1)
        ->and($strips->strips[0]->actie['link'])->toBe(['href' => '/over-ons', 'target' => null, 'rel' => null])
        ->and($strips->strips[0]->knoppen[0]['gaat_naar'])->toBe(['href' => 'https://www.nttb.nl', 'target' => '_blank', 'rel' => 'noopener nofollow'])
        ->and($strips->strips[1]->knoppen[0]['gaat_naar'])->toBe(['href' => '/over-ons', 'target' => null, 'rel' => null]);
});

it('renders the published strips, not the draft', function (): void {
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['kop' => 'Live'], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Concept'], id: 'a')])
        ->create();

    expect(RenderStrips::run($page)->strips[0]->kop)->toBe('Live');
});

it('renders the draft instead of the published strips in the edit mode', function (): void {
    app()->instance(EditMode::class, EditMode::on());
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['kop' => 'Live'], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Concept'], id: 'a'), storedStrip('cards', id: 'b')])
        ->create();

    expect(RenderStrips::run($page)->strips[0]->kop)->toBe('Concept')
        ->and(array_column(RenderStrips::run($page)->toArray(), 'id'))->toBe(['a', 'b']);
});

it('renders the published strips in the edit mode when the page has no draft', function (): void {
    app()->instance(EditMode::class, EditMode::on());
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['kop' => 'Live'], id: 'a')])->create();

    expect(RenderStrips::run($page)->strips[0]->kop)->toBe('Live');
});

it('renders the draft of a page that was never published in the edit mode', function (): void {
    app()->instance(EditMode::class, EditMode::on());
    $page = Page::factory()->withDraft([storedStrip('hero', ['kop' => 'Nieuw'], id: 'a')])->create();

    expect(RenderStrips::run($page)->strips[0]->kop)->toBe('Nieuw');
});

it('leaves hidden strips and unknown types out of the draft in the edit mode', function (): void {
    app()->instance(EditMode::class, EditMode::on());
    $page = Page::factory()->withDraft([
        storedStrip('cards', id: 'a', visible: false),
        storedStrip('oud', ['x' => 1], id: 'b'),
        storedStrip('cards', id: 'c'),
    ])->create();

    expect(array_column(RenderStrips::run($page)->toArray(), 'id'))->toBe(['c']);
});

it('renders no script that reached the database without the package', function (): void {
    $page = Page::factory()->published()->withStrips([
        storedStrip('hero', ['tekst' => '<p>Welkom</p><script>alert(1)</script><img src="x" onerror="alert(1)">'], id: 'a'),
    ])->create();

    expect(RenderStrips::run($page)->strips[0]->tekst)->toBe('<p>Welkom</p>');
});

it('renders no script that reached the draft without the package in the edit mode', function (): void {
    app()->instance(EditMode::class, EditMode::on());
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['tekst' => '<p>Live</p>'], id: 'a')])
        ->withDraft([storedStrip('hero', ['tekst' => '<p>Concept</p><script>alert(1)</script><a href="javascript:alert(1)">klik</a>'], id: 'a')])
        ->create();

    expect(RenderStrips::run($page)->strips[0]->tekst)->toBe('<p>Concept</p>klik');
});

it('keeps the id and type of a strip when the extra data of the site uses those names', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Teaser]));
    $page = Page::factory()->published()->withStrips([
        storedStrip('teaser', ['kop' => 'Van de redacteur', 'lees_meer' => ['url' => '/nieuws']], id: 'a'),
    ])->create();

    expect(RenderStrips::run($page)->toArray())->toBe([
        ['id' => 'a', 'type' => 'teaser', 'anchor' => 'teaser', 'kop' => 'Uit with', 'lees_meer' => ['href' => '/nieuws', 'target' => null, 'rel' => null], 'doel' => ['href' => '/nieuws', 'target' => null, 'rel' => null]],
    ]);
});

it('hands the extra data of the site the page the strip is on', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Trail]));
    $home = Page::factory()->create(['title' => 'Over ons']);
    $services = Page::factory()->published()->under($home)->at('/diensten')->create(['title' => 'Diensten']);
    $page = Page::factory()->published()->under($services)->at('/diensten/webapplicatie')->withStrips([
        storedStrip('kruimelpad', ['kop' => ['text' => 'Webapplicatie', 'tag' => 'h1']], id: 'a'),
    ])->create(['title' => 'Webapplicatie']);

    // A page above it that is still a draft keeps its name in the breadcrumb, but a visitor cannot open it.
    expect(RenderStrips::run($page)->strips[0]->kruimelpad)->toBe([
        ['titel' => 'Over ons', 'href' => null],
        ['titel' => 'Diensten', 'href' => '/diensten'],
    ])->and(RenderStrips::run($page)->strips[0]->pagina)->toBe('Webapplicatie');
});

it('hands the extra data the page of the route in the edit mode, with the strips of the draft', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Trail]));
    app()->instance(EditMode::class, EditMode::on());
    $services = Page::factory()->published()->at('/diensten')->create(['title' => 'Diensten']);
    $page = Page::factory()->published()->under($services)->at('/diensten/webapplicatie')
        ->withStrips([storedStrip('kruimelpad', ['kop' => ['text' => 'Live', 'tag' => 'h1']], id: 'a')])
        ->withDraft([storedStrip('kruimelpad', ['kop' => ['text' => 'Concept', 'tag' => 'h1']], id: 'a')])
        ->create(['title' => 'Webapplicatie']);

    expect(RenderStrips::run($page)->toArray())->toBe([
        ['id' => 'a', 'type' => 'kruimelpad', 'anchor' => 'kruimelpad', 'kop' => ['text' => 'Concept', 'tag' => 'h1'], 'kruimelpad' => [['titel' => 'Diensten', 'href' => '/diensten']], 'pagina' => 'Webapplicatie'],
    ]);
});

it('renders a heading as its text and level, also one stored as text', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Banner]));
    $page = Page::factory()->published()->withStrips([
        storedStrip('banner', ['kop' => ['text' => 'Welkom', 'tag' => 'h1'], 'kaarten' => [['id' => 'k1', 'titel' => 'Teams']]], id: 'a'),
        storedStrip('banner', ['kop' => 'Agenda'], id: 'b'),
    ])->create();

    expect(RenderStrips::run($page)->toArray())->toBe([
        ['id' => 'a', 'type' => 'banner', 'anchor' => 'banner', 'kop' => ['text' => 'Welkom', 'tag' => 'h1'], 'label' => null, 'kaarten' => [['id' => 'k1', 'titel' => ['text' => 'Teams', 'tag' => 'h3']]]],
        ['id' => 'b', 'type' => 'banner', 'anchor' => 'banner-2', 'kop' => ['text' => 'Agenda', 'tag' => 'h2'], 'label' => null, 'kaarten' => []],
    ]);
});

it('renders a heading with styles as its text, level and style, also one stored before its styles', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Poster]));
    $page = Page::factory()->published()->withStrips([
        storedStrip('poster', ['kop' => ['text' => 'Welkom', 'tag' => 'span', 'style' => 'h1'], 'kaarten' => [['id' => 'k1', 'titel' => ['text' => 'Teams', 'tag' => 'h3']]]], id: 'a'),
    ])->create();

    expect(RenderStrips::run($page)->toArray())->toBe([
        ['id' => 'a', 'type' => 'poster', 'anchor' => 'poster', 'kop' => ['text' => 'Welkom', 'tag' => 'span', 'style' => 'h1'], 'kaarten' => [['id' => 'k1', 'titel' => ['text' => 'Teams', 'tag' => 'h3', 'style' => 'h3']]]],
    ]);
});

it('renders a number as an int and an amount as its cents and currency, also one stored as text, and a text that is neither as null', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Membership]));
    $page = Page::factory()->published()->withStrips([
        storedStrip('membership', ['leden' => 120, 'inschrijfgeld' => ['cents' => 2500, 'currency' => 'EUR'], 'tarieven' => [['id' => 'k1', 'bedrag' => '187,50']]], id: 'a'),
        storedStrip('membership', ['leden' => '60+', 'inschrijfgeld' => '25'], id: 'b'),
    ])->create();

    expect(RenderStrips::run($page)->toArray())->toBe([
        ['id' => 'a', 'type' => 'membership', 'anchor' => 'membership', 'kop' => null, 'leden' => 120, 'inschrijfgeld' => ['cents' => 2500, 'currency' => 'EUR'], 'tarieven' => [['id' => 'k1', 'groep' => null, 'bedrag' => ['cents' => 18750, 'currency' => 'EUR']]]],
        ['id' => 'b', 'type' => 'membership', 'anchor' => 'membership-2', 'kop' => null, 'leden' => null, 'inschrijfgeld' => ['cents' => 2500, 'currency' => 'EUR'], 'tarieven' => []],
    ]);
});

it('renders an image as the url, alt text, size and focal point of its file', function (): void {
    Storage::fake('public');
    $media = Media::factory()->withAlt('Het eerste team')->create(['path' => 'media/01k9/teamfoto.webp', 'width' => 1600, 'height' => 1067, 'focal_x' => 0.3, 'focal_y' => 0.2]);
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['foto' => $media->id], id: 'a')])->create();

    expect(RenderStrips::run($page)->strips[0]->foto)->toBe([
        'url' => Storage::disk('public')->url('media/01k9/teamfoto.webp'),
        'alt' => 'Het eerste team',
        'width' => 1600,
        'height' => 1067,
        'focal' => ['x' => 0.3, 'y' => 0.2],
        'variants' => [],
        'srcset' => null,
    ]);
});

it('renders the narrower sizes of an image with the url of the media disk', function (): void {
    Storage::fake('public');
    $disk = Storage::disk('public');
    $media = Media::factory()->withVariants([480, 960])->create(['path' => 'media/01k9/teamfoto.webp', 'width' => 1600, 'height' => 1000]);
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['foto' => $media->id], id: 'a')])->create();

    $foto = RenderStrips::run($page)->strips[0]->foto;

    expect($foto['variants'] ?? null)->toBe([
        ['url' => $disk->url('media/01k9/480w.webp'), 'width' => 480, 'height' => 300],
        ['url' => $disk->url('media/01k9/960w.webp'), 'width' => 960, 'height' => 600],
    ])->and($foto['srcset'] ?? null)->toBe($disk->url('media/01k9/480w.webp').' 480w, '.$disk->url('media/01k9/960w.webp').' 960w, '.$disk->url('media/01k9/teamfoto.webp').' 1600w');
});

it('renders an image in an item of a list', function (): void {
    Storage::fake('public');
    $icon = Media::factory()->create(['path' => 'media/01k9/bal.webp']);
    $page = Page::factory()->published()->withStrips([
        storedStrip('cards', ['kaarten' => [['id' => 'k1', 'titel' => 'Trainen', 'icoon' => $icon->id], ['id' => 'k2', 'titel' => 'Spelen']]], id: 'a'),
    ])->create();

    $cards = RenderStrips::run($page)->strips[0]->kaarten;

    expect($cards[0]['icoon']['url'] ?? null)->toBe(Storage::disk('public')->url('media/01k9/bal.webp'))
        ->and($cards[1]['icoon'])->toBeNull();
});

it('renders an image whose file is gone or is no image as null, so the site shows its own fallback', function (Closure $media): void {
    Storage::fake('public');
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['foto' => $media()], id: 'a')])->create();

    expect(RenderStrips::run($page)->strips[0]->foto)->toBeNull();
})->with([
    'a file that is gone' => [fn (): int => missingId()],
    'a file that was deleted' => [function (): int {
        $media = Media::factory()->create();
        $media->delete();

        return $media->id;
    }],
    'a document' => [fn (): int => Media::factory()->document()->create()->id],
]);

it('renders a document as its lasting link, name, extension, kind, type, size and description', function (): void {
    Storage::fake('public');
    config(['app.url' => 'https://ttvmerwestad.nl']);
    app()->instance(StripTypes::class, new StripTypes([new Downloads]));
    $schema = Media::factory()->document()->withAlt('Wedstrijdschema najaar (pdf)')->create(['name' => 'wedstrijdschema', 'size' => 1_240_000]);
    $page = Page::factory()->published()->withStrips([
        storedStrip('downloads', ['bestanden' => [['id' => 'b1', 'titel' => 'Schema', 'bestand' => $schema->id]]], id: 'a'),
    ])->create();

    expect(RenderStrips::run($page)->strips[0]->bestanden[0]['bestand'])->toBe([
        'url' => "https://ttvmerwestad.nl/made-cms/file/{$schema->ulid}/wedstrijdschema",
        'name' => 'wedstrijdschema',
        'extension' => 'pdf',
        'kind' => 'document',
        'mime' => 'application/pdf',
        'size' => 1_240_000,
        'description' => 'Wedstrijdschema najaar (pdf)',
    ]);
});

it('renders a link to a document that still leads to it after a new version with a new name', function (): void {
    Storage::fake('public');
    app()->instance(StripTypes::class, new StripTypes([new Downloads]));
    $schema = UploadMedia::run(new UploadedMedia(mediaFixture('wedstrijdschema.pdf'), 'wedstrijdschema.pdf', null));
    $page = Page::factory()->published()->withStrips([
        storedStrip('downloads', ['bestanden' => [['id' => 'b1', 'bestand' => $schema->id]]], id: 'a'),
    ])->create();
    $shared = (string) (RenderStrips::run($page)->strips[0]->bestanden[0]['bestand']['url'] ?? '');

    $schema = ReplaceMedia::run($schema, new UploadedMedia(mediaFixture('wedstrijdschema.pdf', 'schema-voorjaar.pdf'), 'schema-voorjaar.pdf', null));

    expect(RenderStrips::run($page)->strips[0]->bestanden[0]['bestand'])->toMatchArray([
        'url' => "http://localhost/made-cms/file/{$schema->ulid}/schema-voorjaar",
        'name' => 'schema-voorjaar',
    ]);

    $this->get($shared)->assertRedirect(Storage::disk('public')->url($schema->path));
});

it('renders a file that is gone or of a kind its field does not take as null', function (Closure $media): void {
    Storage::fake('public');
    app()->instance(StripTypes::class, new StripTypes([new Downloads]));
    $page = Page::factory()->published()->withStrips([storedStrip('downloads', ['video' => $media()], id: 'a')])->create();

    expect(RenderStrips::run($page)->strips[0]->video)->toBeNull();
})->with([
    'a file that is gone' => [fn (): int => missingId()],
    'a document for a video' => [fn (): int => Media::factory()->document()->create()->id],
    'an image' => [fn (): int => Media::factory()->create()->id],
]);

it('renders an svg without a size', function (): void {
    Storage::fake('public');
    $logo = Media::factory()->create(['mime' => 'image/svg+xml', 'path' => 'media/01k9/logo.svg', 'original_path' => null, 'width' => null, 'height' => null]);
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['foto' => $logo->id], id: 'a')])->create();

    expect(RenderStrips::run($page)->strips[0]->foto)->toMatchArray(['width' => null, 'height' => null, 'alt' => '']);
});

it('finds the images of every strip of a page with one query for the files', function (): void {
    Storage::fake('public');
    $media = Media::factory()->count(3)->create();
    $page = Page::factory()->published()->withStrips([
        storedStrip('hero', ['foto' => $media[0]->id], id: 'a'),
        storedStrip('hero', ['foto' => $media[1]->id], id: 'b'),
        storedStrip('cards', ['kaarten' => [['titel' => 'Een', 'icoon' => $media[2]->id], ['titel' => 'Twee', 'icoon' => $media[0]->id]]], id: 'c'),
    ])->create();

    DB::enableQueryLog();
    $strips = RenderStrips::run($page);
    $files = quoted('cms_media');
    $queries = array_filter(DB::getQueryLog(), static fn (array $query): bool => str_contains($query['query'], $files));

    expect($queries)->toHaveCount(1)
        ->and($strips->strips[1]->foto)->not->toBeNull()
        ->and($strips->strips[2]->kaarten[1]['icoon'])->toBe($strips->strips[0]->foto);
});

it('never asks for the media disk for a page without images', function (): void {
    config(['made-cms-package.media.disk' => 'nope']);
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['kop' => 'Zonder foto'], id: 'a')])->create();

    expect(RenderStrips::run($page)->strips[0]->foto)->toBeNull();
});

it('leaves the files of hidden strips and unknown types alone', function (): void {
    config(['made-cms-package.media.disk' => 'nope']);
    $media = Media::factory()->create();
    $page = Page::factory()->published()->withStrips([
        storedStrip('hero', ['foto' => $media->id], visible: false, id: 'a'),
        storedStrip('oud', ['foto' => $media->id], id: 'b'),
    ])->create();

    expect(RenderStrips::run($page)->isEmpty())->toBeTrue();
});

it('hands the site the url of an image, never its place on the disk or its original', function (): void {
    Storage::fake('public');
    $media = Media::factory()->withVariants()->create(['path' => 'media/01k9/teamfoto.webp', 'original_path' => 'media/01k9/original-geheim123.jpg']);
    $page = Page::factory()->published()->withStrips([storedStrip('hero', ['foto' => $media->id], id: 'a')])->create();

    $json = (string) json_encode(RenderStrips::run($page)->toArray());

    expect($json)->not->toContain('original-geheim123')
        ->and($json)->not->toContain('"path"')
        ->and($json)->not->toContain('"original_path"')
        ->and(array_keys(RenderStrips::run($page)->toArray()[0]['foto'] ?? []))->toBe(['url', 'alt', 'width', 'height', 'focal', 'variants', 'srcset'])
        ->and(array_keys(RenderStrips::run($page)->toArray()[0]['foto']['variants'][0] ?? []))->toBe(['url', 'width', 'height']);
});

it('renders a field a choice hides as empty, without looking up its file', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Columns]));
    $page = Page::factory()->published()->withStrips([
        storedStrip('kolommen', ['aantal' => '2', 'kolom_2' => '<p>Twee</p>', 'kolom_3' => '<p>Van voor de keuze</p>', 'foto_3' => 12], id: 'a'),
    ])->create();

    $strip = RenderStrips::run($page)->strips[0];

    expect($strip->kolom_2)->toBe('<p>Twee</p>')
        ->and($strip->kolom_3)->toBeNull()
        ->and($strip->foto_3)->toBeNull()
        ->and($strip->knoppen)->toBe([]);
});

it('renders a link in a text as its current address, as its words once a visitor cannot open it, with one query for the destinations', function (): void {
    app()->instance(StripTypes::class, new StripTypes([new Hero, new Questions]));
    config(['app.url' => 'https://site.example']);
    $target = Page::factory()->published()->at('/over-ons')->create();
    $about = Link::factory()->toPage($target)->create();
    $bond = Link::factory()->create(['url' => 'https://example.org', 'new_tab' => true]);
    $page = Page::factory()->published()->withStrips([
        storedStrip('hero', ['tekst' => "<p><a data-cms-link=\"{$about->id}\">Wij</a> en <a data-cms-link=\"{$bond->id}\">de bond</a></p>"], id: 'a'),
        storedStrip('vragen', ['vragen' => [['id' => 'v1', 'vraag' => 'Wie?', 'antwoord' => "<p><a data-cms-page=\"{$target->id}\">Nog niet omgezet</a></p>"]]], id: 'b'),
    ])->create();

    DB::enableQueryLog();
    $strips = RenderStrips::run($page)->strips;
    $destinations = array_filter(DB::getQueryLog(), static fn (array $query): bool => str_contains($query['query'], quoted('cms_links')));
    DB::disableQueryLog();

    expect($destinations)->toHaveCount(1)
        ->and($strips[0]->tekst)->toBe('<p><a href="/over-ons">Wij</a> en <a href="https://example.org" target="_blank" rel="noopener">de bond</a></p>')
        ->and($strips[1]->vragen[0]['antwoord'])->toBe('<p><a href="/over-ons">Nog niet omgezet</a></p>');

    $target->update(['status' => PageStatus::Draft]);

    expect(RenderStrips::run($page)->strips[0]->tekst)->toStartWith('<p>Wij en <a')
        ->and(RenderStrips::run($page)->strips[1]->vragen[0]['antwoord'])->toBe('<p>Nog niet omgezet</p>');
});

it('renders the anchor of every strip, the same one before and after it is fixed', function (): void {
    $page = Page::factory()->published()->withStrips([
        storedStrip('cards', id: 'a'),
        storedStrip('hero', id: 'b'),
        storedStrip('cards', id: 'c'),
    ])->create();

    $before = array_column(RenderStrips::run($page)->toArray(), 'anchor', 'id');

    ChangeDraft::run($page, static fn (): null => null);

    expect($before)->toBe(['a' => 'cards', 'b' => 'hero', 'c' => 'cards-2'])
        ->and(array_column(RenderStrips::run(Page::query()->findOrFail($page->id))->toArray(), 'anchor', 'id'))->toBe($before)
        ->and(RenderStrips::run($page)->strips[2]->anchor)->toBe('cards-2');
});

it('keeps the anchor of a hidden strip for itself, so the strip after it keeps its own', function (): void {
    $page = Page::factory()->published()->withStrips([
        storedStrip('cards', id: 'a', visible: false),
        storedStrip('cards', id: 'b'),
    ])->create();

    expect(array_column(RenderStrips::run($page)->toArray(), 'anchor', 'id'))->toBe(['b' => 'cards-2']);
});
