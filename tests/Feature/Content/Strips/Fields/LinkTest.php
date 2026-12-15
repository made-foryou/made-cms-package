<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Made\CmsPackage\Content\Actions\FindLinks;
use Made\CmsPackage\Content\Actions\RewritePagePaths;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Models\Link as LinkDestination;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Fields\Button;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\Link;

/**
 * @param  array<string, mixed>  $values
 * @return array<string, list<string>>
 */
function linkErrors(array $values): array
{
    $field = Items::make('knoppen', [Button::make('knop')->required(), Link::make('extra')]);

    return Validator::make($values, $field->rules('knoppen'), [], $field->attributes('knoppen'))->errors()->toArray();
}

it('accepts an existing page', function (): void {
    $page = Page::factory()->create();

    expect(linkErrors(['knoppen' => [['knop' => ['text' => 'Lid worden', 'link' => ['page' => $page->id]]]]]))->toBe([]);
});

it('refuses a page that does not exist', function (): void {
    expect(linkErrors(['knoppen' => [['knop' => ['text' => 'Lid worden', 'link' => ['page' => missingId()]]]]]))
        ->toBe(['knoppen.0.knop.link' => ['De gekozen pagina bij Gaat naar bestaat niet.']]);
});

it('accepts the addresses an editor may type', function (string $url): void {
    expect(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => ['url' => $url]]]]]))->toBe([]);
})->with([
    'https://example.com/pad?a=1',
    'http://example.com',
    'mailto:info@example.com',
    'tel:+31612345678',
    '/',
    '/lid-worden',
    '#over-ons',
]);

it('refuses addresses that are no link', function (string $url): void {
    expect(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => ['url' => $url]]]]]))
        ->toBe(['knoppen.0.knop.link' => ['Het adres bij Gaat naar is ongeldig. Begin met https://, mailto:, tel:, / of #.']]);
})->with([
    'javascript:alert(1)',
    '//example.com',
    '/\\example.com',
    'example.com',
    'https://example.com/met spatie',
    'https://example.com/'.str_repeat('a', 2048),
]);

it('wants either a page or an address', function (array $link): void {
    expect(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => $link]]]]))
        ->toBe(['knoppen.0.knop.link' => ['Kies bij Gaat naar een pagina of vul een adres in.']]);
})->with([
    'both' => [['page' => 1, 'url' => '/x']],
    'neither' => [['page' => null, 'url' => null]],
]);

it('accepts an email, a phone number and a destination there is, each with how it opens here', function (Closure $link): void {
    expect(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => $link()]]]]))->toBe([]);
})->with([
    'an email with a subject' => [fn (): array => ['email' => 'info@example.com', 'subject' => 'Lid worden']],
    'a phone number' => [fn (): array => ['tel' => '+31 78 613 00 00']],
    'a destination' => [fn (): array => ['link' => LinkDestination::factory()->create()->id, 'new_tab' => false, 'rel' => ['nofollow']]],
    'a page in a new tab' => [fn (): array => ['page' => Page::factory()->create()->id, 'new_tab' => true]],
]);

it('refuses what is no destination, or opens in a way there is not', function (array $link, string $error): void {
    expect(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => $link]]]]))->toBe(['knoppen.0.knop.link' => [$error]]);
})->with([
    'an email address that is none' => [['email' => 'info'], 'Het e-mailadres bij Gaat naar is ongeldig.'],
    'a subject that is too long' => [['email' => 'info@example.com', 'subject' => str_repeat('a', 256)], 'Het e-mailadres bij Gaat naar is ongeldig.'],
    'a phone number with letters' => [['tel' => '078 TAFELS'], 'Het telefoonnummer bij Gaat naar is ongeldig.'],
    'a destination that is not there' => [['link' => 987654], 'De gekozen bestemming bij Gaat naar bestaat niet.'],
    'a destination and a page' => [['link' => 1, 'page' => 1], 'Kies bij Gaat naar een pagina of vul een adres in.'],
    'a subject without an email' => [['url' => '/x', 'subject' => 'Lid worden'], 'Kies bij Gaat naar een pagina of vul een adres in.'],
    'a new tab that is no choice' => [['url' => '/x', 'new_tab' => 'soms'], 'Kies bij Gaat naar of hij in een nieuw tabblad opent, en voor rel alleen nofollow, sponsored of ugc.'],
    'a rel there is not' => [['url' => '/x', 'rel' => ['noopener']], 'Kies bij Gaat naar of hij in een nieuw tabblad opent, en voor rel alleen nofollow, sponsored of ugc.'],
]);

it('refuses other keys in a link', function (): void {
    expect(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => ['href' => '/x']]]]]))
        ->toHaveKey('knoppen.0.knop.link');
});

it('leaves an optional link empty', function (): void {
    expect(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => ['url' => '/']], 'extra' => null]]]))->toBe([]);
});

it('needs the text and the link of a button', function (): void {
    expect(array_keys(linkErrors(['knoppen' => [['knop' => ['text' => '']]]])))->toBe(['knoppen.0.knop.text', 'knoppen.0.knop.link']);
});

it('renders a page as the current path of its address', function (): void {
    $page = Page::factory()->published()->at('/over-ons/team')->create();

    expect(Link::make('gaat_naar')->render(['page' => $page->id], null, FindLinks::run([['page' => $page->id]])))->toBe(['href' => '/over-ons/team', 'target' => null, 'rel' => null]);
});

it('renders a page a visitor cannot open as null', function (Closure $page): void {
    $id = $page();

    expect(Link::make('gaat_naar')->render(['page' => $id], null, FindLinks::run([['page' => $id]])))->toBeNull();
})->with([
    'a draft page' => [fn (): int => Page::factory()->at('/concept')->create()->id],
    'a page without an address' => [fn (): int => Page::factory()->published()->create()->id],
    'a page that is gone' => [fn (): int => missingId()],
]);

it('renders a button to a page with the path of the page', function (): void {
    $page = Page::factory()->published()->at('/lid-worden')->create();

    expect(Button::make('knop')->render(['text' => 'Lid worden', 'link' => ['page' => $page->id]], null, FindLinks::run([['page' => $page->id]])))
        ->toBe(['text' => 'Lid worden', 'link' => ['href' => '/lid-worden', 'target' => null, 'rel' => null]]);
});

it('renders a button to a page that is gone as null', function (): void {
    $id = missingId();

    expect(Button::make('knop')->render(['text' => 'Lid worden', 'link' => ['page' => $id]], null, FindLinks::run([['page' => $id]])))->toBeNull();
});

it('renders a link to an article as the address it has now, also after its overview page moved', function (): void {
    $overview = Page::factory()->published()->at('/nieuws')->create();
    $article = Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create(['slug' => 'open-dag']);
    $render = fn (): ?array => Link::make('gaat_naar')->render(['page' => $article->id], null, FindLinks::run([['page' => $article->id]]));

    expect($render())->toBe(['href' => '/nieuws/open-dag', 'target' => null, 'rel' => null]);

    RewritePagePaths::run($overview, PagePath::fromString('/actueel'));

    expect($render())->toBe(['href' => '/actueel/open-dag', 'target' => null, 'rel' => null]);
});

it('accepts a document of the media library, and refuses a photo or a file that is gone', function (): void {
    $file = Media::factory()->document()->create();
    $error = ['knoppen.0.knop.link' => ['Het gekozen bestand bij Gaat naar staat niet meer bij de documenten in Media.']];

    expect(linkErrors(['knoppen' => [['knop' => ['text' => 'Reglement', 'link' => ['file' => $file->id, 'new_tab' => false]]]]]))->toBe([])
        ->and(linkErrors(['knoppen' => [['knop' => ['text' => 'Foto', 'link' => ['file' => Media::factory()->create()->id]]]]]))->toBe($error)
        ->and(linkErrors(['knoppen' => [['knop' => ['text' => 'Weg', 'link' => ['file' => missingId()]]]]]))->toBe($error)
        ->and(array_keys(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => ['file' => $file->id, 'page' => 1]]]]])))->toBe(['knoppen.0.knop.link']);
});

it('renders a file as its lasting link in a new tab, so a new version is what a visitor opens', function (): void {
    config(['app.url' => 'https://ttvmerwestad.example']);
    $file = Media::factory()->document()->create(['name' => 'reglement']);
    $url = 'https://ttvmerwestad.example/made-cms/file/'.$file->ulid.'/reglement';

    expect(Link::make('gaat_naar')->render(['file' => $file->id], null, FindLinks::run([['file' => $file->id]])))->toBe(['href' => $url, 'target' => '_blank', 'rel' => 'noopener'])
        ->and(Link::make('gaat_naar')->render(['file' => $file->id, 'new_tab' => false], null, FindLinks::run([['file' => $file->id]])))->toBe(['href' => $url, 'target' => null, 'rel' => null])
        ->and(Link::make('gaat_naar')->render(['file' => missingId()], null, FindLinks::run([['file' => missingId()]])))->toBeNull();
});

describe('a strip', function (): void {
    beforeEach(function (): void {
        useStripTypes();
    });

    it('accepts a strip either version of its page holds, and refuses one it does not hold', function (): void {
        $page = Page::factory()->published()->withStrips([storedStrip('cards', id: 'a')])->withDraft([storedStrip('cards', id: 'n')])->create();
        $error = ['knoppen.0.knop.link' => ['De gekozen strook bij Gaat naar staat niet meer op die pagina.']];

        expect(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => ['page' => $page->id, 'strip' => 'a']]]]]))->toBe([])
            ->and(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => ['page' => $page->id, 'strip' => 'n', 'new_tab' => true]]]]]))->toBe([])
            ->and(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => ['page' => $page->id, 'strip' => 'x']]]]]))->toBe($error)
            ->and(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => ['page' => missingId(), 'strip' => 'a']]]]]))->toBe($error)
            ->and(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => ['page' => $page->id, 'strip' => 'over ons']]]]]))->toBe($error)
            ->and(linkErrors(['knoppen' => [['knop' => ['text' => 'Ga', 'link' => ['url' => '/x', 'strip' => 'a']]]]]))
            ->toBe(['knoppen.0.knop.link' => ['Kies bij Gaat naar een pagina of vul een adres in.']]);
    });

    it('stores a strip as its page and its id', function (): void {
        expect(Link::make('gaat_naar')->normalize(['page' => '5', 'strip' => 'a', 'new_tab' => '1']))->toBe(['page' => 5, 'strip' => 'a', 'new_tab' => true]);
    });

    it('renders a strip as the path of its page with its anchor, and as null once a visitor does not find it', function (): void {
        $page = Page::factory()->published()->at('/lid-worden')->withStrips([storedStrip('hero', id: 'a'), storedStrip('cards', id: 'b'), storedStrip('cards', id: 'h', visible: false)])->create();
        $render = fn (string $strip): ?array => Link::make('gaat_naar')->render(['page' => $page->id, 'strip' => $strip], null, FindLinks::run([['page' => $page->id, 'strip' => $strip]]));

        expect($render('b'))->toBe(['href' => '/lid-worden#cards', 'target' => null, 'rel' => null])
            ->and(Button::make('knop')->render(['text' => 'Aanmelden', 'link' => ['page' => $page->id, 'strip' => 'a']], null, FindLinks::run([['page' => $page->id, 'strip' => 'a']])))
            ->toBe(['text' => 'Aanmelden', 'link' => ['href' => '/lid-worden#hero', 'target' => null, 'rel' => null]])
            ->and($render('h'))->toBeNull()
            ->and($render('x'))->toBeNull();
    });
});
