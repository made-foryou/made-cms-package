<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkPlace;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Enums\LinkTextSource;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\RichText;

beforeEach(function (): void {
    config(['app.url' => 'https://site.example']);
});

/** Every link the map got, with the text as it is. */
function linksInText(string $html, ?RichText $field = null): array
{
    $links = [];
    ($field ?? RichText::make('tekst'))->mapLinks($html, static function (array $link) use (&$links): array {
        $links[] = $link;

        return $link;
    });

    return $links;
}

it('reads a link in the text as a field takes it', function (string $anchor, array $value): void {
    expect(linksInText("<p>Lees <a {$anchor}>meer</a>.</p>"))->toBe([$value]);
})->with([
    'a destination' => ['data-cms-link="7"', ['link' => 7]],
    'a page' => ['data-cms-page="12"', ['page' => 12]],
    'a page with its address beside it' => ['href="/over-ons" data-cms-page="12"', ['page' => 12]],
    'a strip on a page' => ['data-cms-strip-id="a" href="/over-ons#hero" data-cms-page="12"', ['page' => 12, 'strip' => 'a']],
    'a strip without its page' => ['data-cms-strip-id="a" href="/over-ons#hero"', ['url' => '/over-ons#hero']],
    'a file' => ['data-cms-file="5"', ['file' => 5]],
    'a file with its address beside it' => ['href="/made-cms/file/x/reglement" data-cms-file="5" data-cms-new-tab="false"', ['file' => 5, 'new_tab' => false]],
    'an address' => ['href="https://example.org/club"', ['url' => 'https://example.org/club']],
    'an address on the site' => ['href="/over-ons?jaar=2026"', ['url' => '/over-ons?jaar=2026']],
    'an email' => ['href="mailto:info@example.org?subject=Hoi"', ['url' => 'mailto:info@example.org?subject=Hoi']],
    'a phone number' => ['href="tel:0612345678"', ['url' => 'tel:0612345678']],
    'how it opens here' => ['data-cms-link="7" data-cms-new-tab="true" data-cms-rel="nofollow ugc"', ['link' => 7, 'new_tab' => true, 'rel' => ['nofollow', 'ugc']]],
    'the same tab and no rel here' => ['data-cms-link="7" data-cms-new-tab="false" data-cms-rel=""', ['link' => 7, 'new_tab' => false, 'rel' => []]],
    'a rel it does not know' => ['data-cms-link="7" data-cms-new-tab="ja" data-cms-rel="noopener evil"', ['link' => 7, 'rel' => []]],
    'an address that can be no destination' => ['href="lid-worden"', ['url' => 'lid-worden']],
]);

it('finds the links in lists, sub-headings and tables, in the order of the text', function (): void {
    $field = RichText::make('tekst')->headings(['h3'])->tables();

    expect(linksInText('<h3><a data-cms-link="1">Een</a></h3><ul><li><a data-cms-link="2">Twee</a></li></ul>'
        .'<table><tbody><tr><td><a data-cms-link="3">Drie</a></td></tr></tbody></table><p><a data-cms-link="1">Weer een</a></p>', $field))
        ->toBe([['link' => 1], ['link' => 2], ['link' => 3], ['link' => 1]]);
});

it('writes what the map makes of a link, in one form', function (array $value, string $anchor): void {
    expect(RichText::make('tekst')->mapLinks('<p>Lees <a href="/oud" data-cms-rel="ugc"><strong>meer</strong></a>.</p>', static fn (): array => $value))
        ->toBe("<p>Lees <a {$anchor}><strong>meer</strong></a>.</p>");
})->with([
    'a destination' => [['link' => 7], 'data-cms-link="7"'],
    'how it opens here' => [['rel' => ['nofollow', 'ugc'], 'new_tab' => true, 'link' => 7], 'data-cms-link="7" data-cms-new-tab="true" data-cms-rel="nofollow ugc"'],
    'the same tab and no rel here' => [['link' => 7, 'new_tab' => false, 'rel' => []], 'data-cms-link="7" data-cms-new-tab="false" data-cms-rel'],
    'a page' => [['page' => 12], 'data-cms-page="12"'],
    'a strip' => [['page' => 12, 'strip' => 'a', 'new_tab' => true], 'data-cms-page="12" data-cms-strip-id="a" data-cms-new-tab="true"'],
    'a file' => [['file' => 5, 'new_tab' => false], 'data-cms-file="5" data-cms-new-tab="false"'],
    'an address' => [['url' => 'https://example.org/club'], 'href="https://example.org/club"'],
    'an email' => [['email' => 'info@example.org', 'subject' => 'Lid worden'], 'href="mailto:info&#64;example.org?subject&#61;Lid%20worden"'],
    'a phone number' => [['tel' => '+31612345678'], 'href="tel:&#43;31612345678"'],
]);

it('leaves a text without links and a value that is no text as they are', function (mixed $value): void {
    expect(RichText::make('tekst')->mapLinks($value, static fn (): array => ['link' => 1]))->toBe($value)
        ->and(RichText::make('tekst')->linkPlaces($value, 'tekst', null))->toBe([]);
})->with([
    'a text' => ['<p class="x">Wij spelen</p>'],
    'nothing' => [null],
    'a list' => [['<a href="/x">x</a>']],
]);

it('stores a link in one form, however it was written', function (string $written, string $stored): void {
    $field = RichText::make('tekst');

    expect($field->normalize($written))->toBe($stored)
        ->and($field->normalize($stored))->toBe($stored);
})->with([
    'the attributes in another order' => ['<a data-cms-rel="ugc nofollow nofollow" data-cms-new-tab="true" data-cms-link="07" class="knop">Meer</a>', '<a data-cms-link="7" data-cms-new-tab="true" data-cms-rel="nofollow ugc">Meer</a>'],
    'a page with its address' => ['<a href="/over-ons" target="_blank" rel="noopener" data-cms-page="12">Meer</a>', '<a data-cms-page="12">Meer</a>'],
    'a strip with its address' => ['<a data-cms-strip-id="a" href="/over-ons#hero" data-cms-page="012">Meer</a>', '<a data-cms-page="12" data-cms-strip-id="a">Meer</a>'],
    'a strip without a page' => ['<a data-cms-strip-id="a">Meer</a>', 'Meer'],
    'a file with its address' => ['<a data-cms-new-tab="true" href="/made-cms/file/x/reglement" data-cms-file="05">Meer</a>', '<a data-cms-file="5" data-cms-new-tab="true">Meer</a>'],
    'a destination that is no number' => ['<a data-cms-link="7&quot;&gt;&lt;script&gt;">Meer</a>', 'Meer'],
    'an address that can be no destination' => ['<a href="lid-worden">Meer</a>', '<a href="lid-worden">Meer</a>'],
    'a script that says how it opens' => ['<a href="javascript:alert(1)" data-cms-new-tab="true" data-cms-rel="ugc">Meer</a>', 'Meer'],
    'a link without words' => ['<p>Meer <a href="/over-ons"> </a><a href="/over-ons"></a></p>', '<p>Meer  </p>'],
    'a link in a link' => ['<a href="/over-ons"><table><tbody><tr><td><a href="/lid-worden">Meer</a></td></tr></tbody></table></a>', '<a href="/over-ons">Meer</a>'],
]);

it('keeps the tables and sub-headings of a text when its links change, also in a field that takes none', function (): void {
    $html = '<h3>Kop</h3><table><tbody><tr><td><a href="/over-ons">Meer</a></td></tr></tbody></table>';

    expect(RichText::make('tekst')->mapLinks($html, static fn (): array => ['link' => 7]))->toBe(str_replace('href="/over-ons"', 'data-cms-link="7"', $html))
        ->and(RichText::make('tekst')->mapLinks('<div>'.$html.'</div>', static fn (array $link): array => $link))->toBe('<div>'.$html.'</div>');
});

it('counts a link that is no destination yet on its own', function (): void {
    expect(RichText::make('tekst')->linkPlaces('<p><a data-cms-page="12">Een</a> <a data-cms-link="7">Twee</a> <a href="/over-ons">Drie</a></p>', 'tekst', null))->toEqual([
        new LinkPlace('tekst.0.1', ['page' => 12], 'Een', LinkTextSource::Text),
        new LinkPlace('tekst.7.1', ['link' => 7], 'Twee', LinkTextSource::Text),
        new LinkPlace('tekst.0.2', ['url' => '/over-ons'], 'Drie', LinkTextSource::Text),
    ]);
});

it('gives the place of every link by its destination, with its words', function (): void {
    $html = '<p>Word <a data-cms-link="7">nu  <strong>lid</strong></a> of <a data-cms-link="9" data-cms-new-tab="true">mail</a>. <a data-cms-link="7">Lid worden</a></p>';

    expect(RichText::make('tekst')->linkPlaces($html, 'kaarten.a.tekst', 'Samenvatting'))->toEqual([
        new LinkPlace('kaarten.a.tekst.7.1', ['link' => 7], 'nu lid', LinkTextSource::Text),
        new LinkPlace('kaarten.a.tekst.9.1', ['link' => 9, 'new_tab' => true], 'mail', LinkTextSource::Text),
        new LinkPlace('kaarten.a.tekst.7.2', ['link' => 7], 'Lid worden', LinkTextSource::Text),
    ]);
});

it('keeps the place of a link when another one comes before it', function (): void {
    $field = RichText::make('tekst');
    $paths = static fn (string $html): array => array_map(static fn (LinkPlace $place): string => $place->path, $field->linkPlaces($html, 'tekst', null));

    expect($paths('<p><a data-cms-link="7">Een</a></p>'))->toBe(['tekst.7.1'])
        ->and($paths('<p><a data-cms-link="9">Nieuw</a> <a data-cms-link="7">Een</a></p>'))->toBe(['tekst.9.1', 'tekst.7.1']);
});

it('renders a link with the address of its destination and how it opens', function (string $stored, string $rendered): void {
    $links = new LinkDestinations(
        hrefs: [7 => '/over-ons', 8 => 'https://example.org/club', 9 => null],
        defaults: [7 => new LinkOptions(false, []), 8 => new LinkOptions(true, [LinkRel::Nofollow]), 9 => new LinkOptions(false, [])],
        pagePaths: [12 => '/lid-worden'],
        fileUrls: [5 => 'https://site.example/made-cms/file/01kc/reglement'],
        stripPaths: [12 => ['a' => '/lid-worden#hero']],
    );

    expect(RichText::make('tekst')->render("<p>Lees {$stored}.</p>", null, $links))->toBe("<p>Lees {$rendered}.</p>");
})->with([
    'a page' => ['<a data-cms-link="7">meer <em>hier</em></a>', '<a href="/over-ons">meer <em>hier</em></a>'],
    'an address with its default' => ['<a data-cms-link="8">meer</a>', '<a href="https://example.org/club" target="_blank" rel="noopener nofollow">meer</a>'],
    'an address that opens otherwise here' => ['<a data-cms-link="8" data-cms-new-tab="false" data-cms-rel="">meer</a>', '<a href="https://example.org/club">meer</a>'],
    'a page a visitor cannot open' => ['<a data-cms-link="9">meer <em>hier</em></a>', 'meer <em>hier</em>'],
    'a destination that is not there' => ['<a data-cms-link="99">meer</a>', 'meer'],
    'a page before it is a destination' => ['<a data-cms-page="12">meer</a>', '<a href="/lid-worden">meer</a>'],
    'a page before it is a destination that cannot be opened' => ['<a data-cms-page="13">meer</a>', 'meer'],
    'a strip before it is a destination' => ['<a data-cms-page="12" data-cms-strip-id="a">meer</a>', '<a href="/lid-worden#hero">meer</a>'],
    'a strip a visitor does not find' => ['<a data-cms-page="12" data-cms-strip-id="b">meer</a>', 'meer'],
    'a file before it is a destination' => ['<a data-cms-file="5">het reglement</a>', '<a href="https://site.example/made-cms/file/01kc/reglement" target="_blank" rel="noopener">het reglement</a>'],
    'a file that left the library' => ['<a data-cms-file="6">het reglement</a>', 'het reglement'],
    'an address on another site before it is a destination' => ['<a href="https://example.org">meer</a>', '<a href="https://example.org" target="_blank" rel="noopener">meer</a>'],
    'an address on the site before it is a destination' => ['<a href="/teams">meer</a>', '<a href="/teams">meer</a>'],
    'an address that can be no destination' => ['<a href="lid-worden">meer</a>', '<a href="lid-worden">meer</a>'],
    'attributes a visitor has no use for' => ['<a data-cms-link="7" class="x" onclick="evil()" target="evil">meer</a>', '<a href="/over-ons">meer</a>'],
]);

it('renders a link inside a text of a list', function (): void {
    $links = new LinkDestinations(hrefs: [7 => '/over-ons'], defaults: [7 => new LinkOptions(false, [])]);
    $field = Items::make('kaarten', [RichText::make('tekst')]);

    expect($field->render([['id' => 'a', 'tekst' => '<p><a data-cms-link="7">Meer</a></p>']], null, $links))
        ->toBe([['id' => 'a', 'tekst' => '<p><a href="/over-ons">Meer</a></p>']]);
});
