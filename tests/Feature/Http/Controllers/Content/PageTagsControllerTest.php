<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Tag;

beforeEach(function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/** The screen Tags. */
function tagsScreen(): string
{
    return (string) test()->get('made-cms/pages/tags')->assertOk()->getContent();
}

it('opens at its own address under the pages screen', function (): void {
    expect(route('made-cms-package.pages.tags.index', [], false))->toBe('/made-cms/pages/tags');
});

it('lists every tag with its number of pages in the order of their names, each with Hernoemen and Weghalen', function (): void {
    $zomer = Tag::factory()->named('zomer')->create();
    $actie = Tag::factory()->named('Actie')->create();
    Tag::factory()->named('Leeg')->create();
    Page::factory()->withTags($actie, $zomer)->create();
    Page::factory()->withTags($actie)->create();
    Page::factory()->withTags($actie)->deletedAt(now())->create();

    $html = tagsScreen();

    expect($html)
        ->toContain('<title>Tags')
        ->toContain('<a href="/made-cms/pages">Pagina’s</a>')
        ->toContain('<span class="kruimel-hier">Tags</span>')
        ->toContain('<h1 id="made-cms-titel">Tags</h1>')
        ->toContain('<li class="tagkaart" id="made-cms-tag-'.$actie->id.'" tabindex="-1">')
        ->toContain('<span class="tagkaart-naam">Actie</span><span class="tagkaart-aantal">2 pagina’s</span>')
        ->toContain('<span class="tagkaart-naam">zomer</span><span class="tagkaart-aantal">1 pagina</span>')
        ->toContain('action="/made-cms/pages/tags/'.$actie->id.'"')
        ->toContain('<label for="made-cms-tagnaam-'.$actie->id.'">Nieuwe naam voor Actie</label>')
        ->toContain('name="name" value="Actie"')
        ->toContain('Actie staat op 2 pagina’s. Die verliezen deze tag.')
        ->toContain('zomer staat op 1 pagina. Die verliest deze tag.')
        ->not->toContain('Leeg')
        ->and(strpos($html, 'made-cms-tag-'.$actie->id))->toBeLessThan(strpos($html, 'made-cms-tag-'.$zomer->id));
});

it('says that there are no tags yet and how a page gets one', function (): void {
    Tag::factory()->named('Leeg')->create();

    expect(tagsScreen())
        ->toContain('Er zijn nog geen tags. Je geeft een pagina een tag met het plusje in haar rij op Pagina’s.')
        ->not->toContain('tagkaart');
});

it('is linked from the window of a row, the basics of a page and, once there are tags, the head of the pages and the window Tags of the search', function (): void {
    $page = Page::factory()->at('/contact')->create(['title' => 'Contact']);
    $link = 'href="/made-cms/pages/tags">Tags beheren';

    $pages = (string) $this->get('made-cms/pages')->getContent();

    expect(substr_count($pages, $link))->toBe(1)
        ->and(str($pages)->after('id="made-cms-rij-main-'.$page->id.'"')->value())->toContain($link)
        ->and((string) $this->get('made-cms/pages/'.$page->id)->getContent())->toContain($link);

    $page->pageTags()->create(['tag_id' => Tag::factory()->named('Actie')->create()->id]);

    $pages = (string) $this->get('made-cms/pages')->getContent();

    expect(substr_count($pages, $link))->toBe(3)
        ->and(str($pages)->after('data-filter-popover="tags"')->before('</details>')->value())->toContain($link);
});

it('asks nothing for a question in its address it cannot read', function (string $query): void {
    $actie = Tag::factory()->named('Actie')->create();
    Page::factory()->withTags($actie)->create();
    $query = str_replace(':id', (string) $actie->id, $query);

    $this->get('made-cms/pages/tags?'.$query)->assertOk()->assertDontSee('Voeg je')->assertSee('Hernoemen');
})->with([
    'no number' => ['merge=actie&into=2&name=Nakijken'],
    'no other tag' => ['merge=:id&name=Nakijken'],
    'no name' => ['merge=:id&into=2&name=%20'],
    'the tag itself' => ['merge=:id&into=:id&name=Actie'],
    'a list' => ['merge[]=:id&into=2&name=Nakijken'],
]);

it('refuses an editor without roles and sends a guest to the login', function (): void {
    $this->actingAs(Editor::factory()->withRoles()->create(), 'made-cms')
        ->get('made-cms/pages/tags')
        ->assertForbidden();

    auth('made-cms')->logout();
    $this->get('made-cms/pages/tags')->assertRedirect(route('made-cms-package.login'));
});
