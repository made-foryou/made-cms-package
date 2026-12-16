<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl']);
});

function resolveLink(array $value): ?Link
{
    $target = LinkTarget::from($value);

    return $target === null ? null : ResolveLink::run($target);
}

it('stores a destination once, with the default of its kind', function (): void {
    $link = resolveLink(['url' => 'https://www.nttb.nl/competitie']);

    expect($link)->toBeInstanceOf(Link::class)
        ->and($link?->kind)->toBe(LinkKind::Address)
        ->and($link?->url)->toBe('https://www.nttb.nl/competitie')
        ->and($link?->new_tab)->toBeTrue()
        ->and($link?->nofollow)->toBeFalse()
        ->and(resolveLink(['url' => ' https://www.nttb.nl/competitie '])?->id)->toBe($link?->id)
        ->and(Link::query()->count())->toBe(1);
});

it('finds a destination that is there already, also one stored at the same moment', function (): void {
    $stored = Link::factory()->create(['kind' => LinkKind::Email, 'target_key' => LinkTarget::from(['email' => 'info@ttvmerwestad.nl'])?->key(), 'email' => 'info@ttvmerwestad.nl', 'new_tab' => true]);

    $link = resolveLink(['url' => 'mailto:INFO@ttvmerwestad.nl']);

    expect($link?->id)->toBe($stored->id)
        ->and($link?->new_tab)->toBeTrue();
});

it('stores an email with its subject and a phone number as digits', function (): void {
    $email = resolveLink(['email' => 'info@ttvmerwestad.nl', 'subject' => 'Lid worden']);
    $phone = resolveLink(['tel' => '+31 78 613 00 00']);

    expect([$email?->kind, $email?->email, $email?->subject, $email?->new_tab])->toBe([LinkKind::Email, 'info@ttvmerwestad.nl', 'Lid worden', false])
        ->and([$phone?->kind, $phone?->phone])->toBe([LinkKind::Phone, '+31786130000']);
});

it('makes a path that is the address of a page a link to that page, so it follows the page', function (): void {
    $page = Page::factory()->at('/lid-worden')->create();

    $link = resolveLink(['url' => '/Lid-Worden']);

    expect([$link?->kind, $link?->page_id, $link?->url])->toBe([LinkKind::Page, $page->id, null])
        ->and(resolveLink(['page' => $page->id])?->id)->toBe($link?->id)
        ->and(resolveLink(['url' => '/lid-worden#kosten'])?->kind)->toBe(LinkKind::Address);
});

it('makes the address of an article a link to that article, so it follows the article', function (): void {
    $article = Page::factory()->article(Page::factory()->at('/nieuws')->create())->at('/nieuws/open-dag')->create();

    expect([resolveLink(['url' => '/nieuws/open-dag'])?->kind, resolveLink(['url' => 'https://ttvmerwestad.nl/nieuws/open-dag'])?->page_id])
        ->toBe([LinkKind::Page, $article->id]);
});

it('makes a full address of the site that is the address of a page a link to that page', function (): void {
    $page = Page::factory()->at('/lid-worden')->create();

    expect(resolveLink(['url' => 'https://ttvmerwestad.nl/lid-worden'])?->page_id)->toBe($page->id)
        ->and(resolveLink(['url' => 'http://www.TTVmerwestad.nl/Lid-Worden/'])?->page_id)->toBe($page->id)
        ->and(Link::query()->count())->toBe(1);
});

it('keeps a full address of the site as typed when it is no page or holds a query or an anchor', function (string $url): void {
    Page::factory()->at('/lid-worden')->create();

    expect(resolveLink(['url' => $url])?->url)->toBe($url);
})->with([
    'no page' => 'https://ttvmerwestad.nl/oud-adres',
    'a query' => 'https://ttvmerwestad.nl/lid-worden?bron=poster',
    'an anchor' => 'https://ttvmerwestad.nl/lid-worden#kosten',
    'another site' => 'https://andere-club.nl/lid-worden',
]);

it('reads an encoded path as the page it names, and leaves a path it cannot read as typed', function (): void {
    $page = Page::factory()->at('/café')->create();

    expect(resolveLink(['url' => '/caf%C3%A9'])?->page_id)->toBe($page->id)
        ->and(resolveLink(['url' => "/oud\x01"])?->kind)->toBe(LinkKind::Address)
        ->and(resolveLink(['url' => '/%FF'])?->kind)->toBe(LinkKind::Address);
});

it('links to a page in the bin, which works again once it is back, but to no page that is gone', function (): void {
    $trashed = Page::factory()->create();
    $trashed->delete();

    expect(resolveLink(['page' => $trashed->id])?->page_id)->toBe($trashed->id)
        ->and(resolveLink(['page' => $trashed->id + 1]))->toBeNull()
        ->and(Link::query()->count())->toBe(1);
});

it('links to a strip of a page while one version of the page holds it, also a page in the bin', function (): void {
    useStripTypes();
    $page = Page::factory()->published()->withStrips([storedStrip('cards', id: 'a')])->withDraft([storedStrip('cards', id: 'n')])->create();
    $trashed = Page::factory()->withStrips([storedStrip('cards', id: 't')])->create();
    $trashed->delete();

    $link = resolveLink(['page' => $page->id, 'strip' => 'a']);

    expect($link?->kind)->toBe(LinkKind::Strip)
        ->and($link?->page_id)->toBe($page->id)
        ->and($link?->strip_id)->toBe('a')
        ->and($link?->new_tab)->toBeFalse()
        ->and(resolveLink(['page' => (string) $page->id, 'strip' => 'a'])?->id)->toBe($link?->id)
        ->and(resolveLink(['page' => $page->id, 'strip' => 'n'])?->strip_id)->toBe('n')
        ->and(resolveLink(['page' => $trashed->id, 'strip' => 't'])?->strip_id)->toBe('t')
        ->and(resolveLink(['page' => $page->id, 'strip' => 'x']))->toBeNull()
        ->and(resolveLink(['page' => missingId(), 'strip' => 'a']))->toBeNull()
        ->and(Link::query()->count())->toBe(3);
});

it('links to a document of the media library, in a new tab, but to no photo and to no file that is gone', function (): void {
    $file = Media::factory()->document()->create();
    $photo = Media::factory()->create();

    $link = resolveLink(['file' => $file->id]);

    expect([$link?->kind, $link?->media_id, $link?->page_id, $link?->url, $link?->new_tab])->toBe([LinkKind::File, $file->id, null, null, true])
        ->and($link?->media?->is($file))->toBeTrue()
        ->and(resolveLink(['file' => (string) $file->id])?->id)->toBe($link?->id)
        ->and(resolveLink(['file' => $photo->id]))->toBeNull()
        ->and(resolveLink(['file' => missingId()]))->toBeNull()
        ->and(Link::query()->count())->toBe(1);
});

it('keeps the destination of a file that left the library, without its file', function (): void {
    $file = Media::factory()->document()->create();
    $link = resolveLink(['file' => $file->id]);

    $file->delete();

    expect($link?->refresh()->media_id)->toBeNull()
        ->and(resolveLink(['file' => $file->id]))->toBeNull();
});

it('keeps the lasting link of a file as an address, which a redirect goes to', function (): void {
    $file = Media::factory()->document()->create();

    expect(resolveLink(['url' => '/made-cms/file/'.$file->ulid])?->kind)->toBe(LinkKind::Address);
});
