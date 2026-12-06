<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

beforeEach(function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);
    $this->actingAs(Editor::factory()->create(), 'made-cms');
    $this->page = Page::factory()->at('/contact')->withTags('Archief')->create(['title' => 'Contact', 'slug' => 'contact']);
});

/**
 * @return list<string>
 */
function savedTags(Page $page): array
{
    return PageTag::query()->ofPage($page)->with('tag')->get()->map(fn (PageTag $row): string => (string) $row->tag?->name)->sort()->values()->all();
}

it('gives the page the ticked tags and goes back to its row in the block, which says so once', function (): void {
    $actie = Tag::factory()->named('Actie')->create();
    $nakijken = Tag::factory()->named('Nakijken')->create();

    $this->put('made-cms/pages/'.$this->page->id.'/tags', ['tags' => [$actie->id, $nakijken->id], 'block' => 'footer'])
        ->assertRedirect('/made-cms/pages#made-cms-rij-footer-'.$this->page->id);

    expect(savedTags($this->page))->toBe(['Actie', 'Nakijken']);

    $this->get('made-cms/pages')->assertSee('Contact heeft nu de tags Actie en Nakijken.');
    $this->get('made-cms/pages')->assertDontSee('Contact heeft nu de tags Actie en Nakijken.');
});

it('takes every tag off the page when nothing is ticked', function (): void {
    $this->put('made-cms/pages/'.$this->page->id.'/tags', ['block' => 'main'])
        ->assertRedirect('/made-cms/pages#made-cms-rij-main-'.$this->page->id);

    expect(savedTags($this->page))->toBe([]);

    $this->get('made-cms/pages')->assertSee('Contact heeft geen tags.');
});

it('makes a tag of the typed name with Maak, next to the ticked ones', function (): void {
    $archief = Tag::query()->firstOrFail();

    $this->put('made-cms/pages/'.$this->page->id.'/tags', ['tags' => [$archief->id], 'new_tag' => ' Zomer ', 'make' => '1'])
        ->assertRedirect('/made-cms/pages#made-cms-rij-main-'.$this->page->id);

    expect(savedTags($this->page))->toBe(['Archief', 'Zomer']);
});

it('ticks the tag that has the typed name already', function (): void {
    $actie = Tag::factory()->named('Actie')->create();

    $this->put('made-cms/pages/'.$this->page->id.'/tags', ['new_tag' => 'ACTIE', 'make' => '1']);

    expect(savedTags($this->page))->toBe(['Actie'])
        ->and(Tag::query()->named(TagName::fromString('actie'))->pluck('id')->all())->toBe([$actie->id]);
});

it('leaves a typed name out with Klaar: it searched the list', function (): void {
    $archief = Tag::query()->firstOrFail();

    $this->put('made-cms/pages/'.$this->page->id.'/tags', ['tags' => [$archief->id], 'new_tag' => 'arch']);

    expect(savedTags($this->page))->toBe(['Archief'])
        ->and(Tag::query()->count())->toBe(1);
});

it('saves the ticked tags for Maak without a name', function (): void {
    $this->put('made-cms/pages/'.$this->page->id.'/tags', ['new_tag' => '  ', 'make' => '1']);

    expect(savedTags($this->page))->toBe([]);
});

it('goes back to the search of the screen, apart from the tags of the page', function (): void {
    $actie = Tag::factory()->named('Actie')->create();
    $archief = Tag::query()->named(TagName::fromString('Archief'))->firstOrFail();

    $this->put('made-cms/pages/'.$this->page->id.'/tags', [
        'block' => 'main',
        'tags' => [$actie->id],
        'screen' => ['q' => 'cont', 'menu' => ['footer', 'no_menu'], 'tags' => [(string) $archief->id], 'changes' => '1'],
    ])->assertRedirect('/made-cms/pages?q=cont&menu%5B%5D=footer&menu%5B%5D=no_menu&tags%5B%5D='.$archief->id.'&changes=1#made-cms-rij-main-'.$this->page->id);

    expect(savedTags($this->page))->toBe(['Actie']);
});

it('says the tags it saved on the screen of the search', function (): void {
    $this->put('made-cms/pages/'.$this->page->id.'/tags', ['block' => 'main', 'screen' => ['q' => 'cont', 'changes' => '1']]);

    $this->get('made-cms/pages?q=cont&changes=1')->assertSee('Contact heeft geen tags.');
});

it('goes back to the filter of before as the search of now', function (): void {
    $this->put('made-cms/pages/'.$this->page->id.'/tags', ['block' => 'main', 'screen' => ['filter' => 'draft']])
        ->assertRedirect('/made-cms/pages?changes=1#made-cms-rij-main-'.$this->page->id);
});

it('leaves out a search and a block it does not know', function (array|string $screen): void {
    $this->put('made-cms/pages/'.$this->page->id.'/tags', ['block' => '#zijbalk', 'screen' => $screen])
        ->assertRedirect('/made-cms/pages#made-cms-rij-main-'.$this->page->id);
})->with([
    'a filter of before it does not know' => [['filter' => 'alles']],
    'options that are no options' => [['status' => ['zwembad'], 'menu' => ['Footer!'], 'tags' => ['abc'], 'attention' => 'ja']],
    'no list' => ['zwembad'],
]);

it('keeps the base path of an app in a subdirectory when it goes back', function (): void {
    $this->withServerVariables(['SCRIPT_NAME' => '/sub/index.php', 'SCRIPT_FILENAME' => '/var/www/sub/index.php'])
        ->put('/sub/made-cms/pages/'.$this->page->id.'/tags', ['block' => 'main', 'screen' => ['q' => 'cont']])
        ->assertRedirect('http://localhost/sub/made-cms/pages?q=cont#made-cms-rij-main-'.$this->page->id);
});

it('refuses a name that is too long at the row, in an error bag of its own', function (): void {
    $this->from('/made-cms/pages')
        ->put('made-cms/pages/'.$this->page->id.'/tags', ['new_tag' => str_repeat('a', 41), 'make' => '1', 'block' => 'footer'])
        ->assertRedirect('/made-cms/pages#made-cms-rij-footer-'.$this->page->id)
        ->assertSessionHasErrorsIn('tags-footer-'.$this->page->id, ['new_tag' => 'Houd de naam van een tag op hooguit 40 tekens.']);

    expect(savedTags($this->page))->toBe(['Archief']);
});

it('refuses a choice that is no list of tags', function (): void {
    $this->from('/made-cms/pages')
        ->put('made-cms/pages/'.$this->page->id.'/tags', ['tags' => 'Actie'])
        ->assertSessionHasErrorsIn('tags-main-'.$this->page->id, ['tags' => 'Kies tags uit de lijst.']);

    expect(savedTags($this->page))->toBe(['Archief']);
});

it('answers 404 for a deleted page', function (): void {
    $this->page->delete();

    $this->put('made-cms/pages/'.$this->page->id.'/tags', ['new_tag' => 'Actie', 'make' => '1'])->assertNotFound();

    expect(Tag::query()->count())->toBe(1);
});

it('refuses an editor without roles and sends a guest to the login', function (): void {
    $this->actingAs(Editor::factory()->withRoles()->create(), 'made-cms')
        ->put('made-cms/pages/'.$this->page->id.'/tags', [])
        ->assertForbidden();

    auth('made-cms')->logout();
    $this->put('made-cms/pages/'.$this->page->id.'/tags', [])->assertRedirect(route('made-cms-package.login'));

    expect(savedTags($this->page))->toBe(['Archief']);
});
