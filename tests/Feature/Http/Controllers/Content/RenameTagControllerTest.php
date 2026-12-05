<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

beforeEach(function (): void {
    $this->actingAs(Editor::factory()->create(), 'made-cms');
    $this->actie = Tag::factory()->named('Actie')->create();
    $this->nakijken = Tag::factory()->named('Nakijken')->create();
    $this->page = Page::factory()->withTags($this->actie)->create();
    $this->other = Page::factory()->withTags($this->nakijken)->create();
});

it('gives a tag another name and goes back to it, which says so once', function (): void {
    $this->put('made-cms/pages/tags/'.$this->actie->id, ['name' => ' Campagne '])
        ->assertRedirect('/made-cms/pages/tags#made-cms-tag-'.$this->actie->id);

    expect($this->actie->refresh()->name)->toBe('Campagne');

    $this->get('made-cms/pages/tags')->assertSee('Actie heet nu Campagne.');
    $this->get('made-cms/pages/tags')->assertDontSee('Actie heet nu Campagne.');
});

it('asks first whether a tag goes into the tag that has the name already, with the question in the address', function (): void {
    $question = '/made-cms/pages/tags?merge='.$this->actie->id.'&into='.$this->nakijken->id.'&name=nakijken';

    $this->put('made-cms/pages/tags/'.$this->actie->id, ['name' => 'nakijken'])
        ->assertRedirect($question.'#made-cms-tag-'.$this->actie->id);

    $html = (string) $this->get($question)->getContent();
    $card = str($html)->after('id="made-cms-tag-'.$this->actie->id.'"')->before('</li>')->value();

    expect($card)
        ->toContain('Er is al een tag Nakijken met 1 pagina. Voeg je Actie daarbij?')
        ->toContain('<input type="hidden" name="name" value="nakijken">')
        ->toContain('<input type="hidden" name="merge" value="1">')
        ->toContain('>Samenvoegen</button>')
        ->toContain('<a class="knop stil" href="/made-cms/pages/tags#made-cms-tag-'.$this->actie->id.'">Annuleren</a>')
        ->not->toContain('Hernoemen')
        ->and(str($html)->after('id="made-cms-tag-'.$this->nakijken->id.'"')->value())->not->toContain('Voeg je')
        ->and(Tag::query()->count())->toBe(2)
        ->and($this->actie->refresh()->name)->toBe('Actie');
});

it('puts the tag together with the one that has the name once the editor confirms', function (): void {
    $this->put('made-cms/pages/tags/'.$this->actie->id, ['name' => 'nakijken', 'merge' => '1'])
        ->assertRedirect('/made-cms/pages/tags#made-cms-tag-'.$this->nakijken->id);

    expect(Tag::query()->pluck('id')->all())->toBe([$this->nakijken->id])
        ->and(PageTag::query()->ofPage($this->page)->pluck('tag_id')->all())->toBe([$this->nakijken->id]);

    $this->get('made-cms/pages/tags')->assertSee('Actie is samengevoegd met Nakijken.');
});

it('refuses a name that is empty or too long at the tag, in an error bag of its own', function (string $name, string $error): void {
    $this->from('/made-cms/pages/tags')
        ->put('made-cms/pages/tags/'.$this->actie->id, ['name' => $name])
        ->assertRedirect('/made-cms/pages/tags#made-cms-tag-'.$this->actie->id)
        ->assertSessionHasErrorsIn('tag-'.$this->actie->id, ['name' => $error]);

    expect($this->actie->refresh()->name)->toBe('Actie');

    $card = str((string) $this->get('made-cms/pages/tags')->getContent())->after('id="made-cms-tag-'.$this->actie->id.'"')->before('</li>')->value();

    expect($card)->toContain('<details class="tagkaart-hernoem" open>')
        ->toContain($error);
})->with([
    'empty' => ['  ', 'Geef de tag een naam.'],
    'too long' => [str_repeat('a', 41), 'Houd de naam van een tag op hooguit 40 tekens.'],
]);

it('answers 404 for a tag that is gone', function (): void {
    $this->put('made-cms/pages/tags/'.missingId(), ['name' => 'Campagne'])->assertNotFound();
});

it('refuses an editor without roles and sends a guest to the login', function (): void {
    $this->actingAs(Editor::factory()->withRoles()->create(), 'made-cms')
        ->put('made-cms/pages/tags/'.$this->actie->id, ['name' => 'Campagne'])
        ->assertForbidden();

    auth('made-cms')->logout();
    $this->put('made-cms/pages/tags/'.$this->actie->id, ['name' => 'Campagne'])->assertRedirect(route('made-cms-package.login'));

    expect($this->actie->refresh()->name)->toBe('Actie');
});
