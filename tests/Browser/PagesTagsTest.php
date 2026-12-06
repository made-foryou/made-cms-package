<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);

    $this->home = Page::factory()->published()->atPosition(0)->at('/')->create(['title' => 'Home', 'slug' => '']);
    $this->about = Page::factory()->published()->atPosition(1)->at('/over-ons')->withTags('Nakijken')->create(['title' => 'Over ons', 'slug' => 'over-ons']);
    $this->join = Page::factory()->published()->atPosition(2)->at('/lid-worden')->withTags('Actie', 'Nakijken')->create(['title' => 'Lid worden', 'slug' => 'lid-worden']);

    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/** The selector of the window with the tags of a page in the block of the main menu. */
function tagPicker(Page $page): string
{
    return '#made-cms-rij-main-'.$page->id.' details[data-tag-picker]';
}

/** The names of the tags the window of a page shows, ticked ones with a star, in its order. */
function pickerOptions(Page $page): string
{
    return "[...document.querySelectorAll('".tagPicker($page)." [data-tag-options] .tagkeuze-optie')].filter((option) => ! option.hidden).map((option) => option.querySelector('.tagkeuze-naam').textContent + (option.querySelector('input').checked ? '*' : '')).join(',')";
}

/**
 * @return list<string>
 */
function storedTags(Page $page): array
{
    return PageTag::query()->ofPage($page)->with('tag')->get()->map(fn (PageTag $row): string => (string) $row->tag?->name)->sort()->values()->all();
}

it('shows every tag with the ones of the page ticked, and saves a tick with Klaar', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1200);

    $screen->click(tagPicker($this->about).' summary');

    expect($screen->script(waitUntil("document.activeElement?.matches('".tagPicker($this->about)." [data-tag-search]')")))->toBeTrue()
        ->and($screen->script('() => '.pickerOptions($this->about)))->toBe('Actie,Nakijken*')
        ->and($screen->script("() => document.querySelector('".tagPicker($this->about)." .tagkeuze-optie .tagkeuze-aantal').textContent"))->toBe('1 pagina');

    $screen->click(tagPicker($this->about).' .tagkeuze-optie:first-child')
        ->click(tagPicker($this->about).' .tagkeuze-voet button[type="submit"]')
        ->assertSeeIn('#made-cms-blok-main', 'Over ons heeft nu de tags Actie en Nakijken.');

    expect(storedTags($this->about))->toBe(['Actie', 'Nakijken']);

    $screen->assertNoJavaScriptErrors();
});

it('narrows the list while the editor types and makes a new tag with Enter', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1200);

    $screen->click(tagPicker($this->about).' summary')
        ->type(tagPicker($this->about).' [data-tag-search]', 'nak');

    expect($screen->script('() => '.pickerOptions($this->about)))->toBe('Nakijken*')
        ->and($screen->script("() => document.querySelector('".tagPicker($this->about)." [data-tag-make]').textContent"))->toBe('Maak “nak”');

    $screen->type(tagPicker($this->about).' [data-tag-search]', 'NAKIJKEN');

    expect($screen->script("() => document.querySelector('".tagPicker($this->about)." [data-tag-make]').hidden"))->toBeTrue();

    $screen->type(tagPicker($this->about).' [data-tag-search]', 'Zomer')
        ->keys(tagPicker($this->about).' [data-tag-search]', 'Enter')
        ->assertSeeIn('#made-cms-blok-main', 'Over ons heeft nu de tags Nakijken en Zomer.');

    expect(storedTags($this->about))->toBe(['Nakijken', 'Zomer'])
        ->and(Tag::query()->count())->toBe(3);
});

it('closes with Escape without saving and puts the ticks back', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1200);

    $screen->click(tagPicker($this->join).' summary')
        ->click(tagPicker($this->join).' .tagkeuze-optie:first-child')
        ->keys(tagPicker($this->join).' [data-tag-search]', 'Escape');

    expect($screen->script(waitUntil("! document.querySelector('".tagPicker($this->join)."').open")))->toBeTrue()
        ->and($screen->script("() => document.activeElement === document.querySelector('".tagPicker($this->join)." summary')"))->toBeTrue()
        ->and($screen->script('() => '.pickerOptions($this->join)))->toBe('Actie*,Nakijken*')
        ->and(storedTags($this->join))->toBe(['Actie', 'Nakijken']);
});

it('closes when the editor clicks beside it, and opens one window at a time', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1200);

    $screen->click(tagPicker($this->join).' summary')
        ->click(tagPicker($this->about).' summary');

    expect($screen->script(waitUntil("document.querySelector('".tagPicker($this->about)."').open")))->toBeTrue()
        ->and($screen->script("() => document.querySelector('".tagPicker($this->join)."').open"))->toBeFalse();

    $screen->click('#made-cms-titel');

    expect($screen->script(waitUntil("! document.querySelector('".tagPicker($this->about)."').open")))->toBeTrue();
});

it('shows the first two tags and how many more on the row', function (): void {
    $this->join->pageTags()->create(['tag_id' => Tag::factory()->named('Zomer')->create()->id]);

    $screen = visit('/made-cms/pages')->resize(1280, 1200);

    expect($screen->script("() => [...document.querySelectorAll('#made-cms-rij-main-".$this->join->id." .boomrij-tag')].map((tag) => tag.textContent).join(',')"))->toBe('Actie,Nakijken')
        ->and($screen->script("() => document.querySelector('#made-cms-rij-main-".$this->join->id." .boomrij-tagmeer').textContent.trim()"))->toBe('+1 en nog 1 tag: Zomer');
});

it('gives a page tags in its basics, saved with the rest of the basics', function (): void {
    $screen = visit('/made-cms/pages/'.$this->about->id)->resize(1280, 1200);

    expect($screen->script("() => [...document.querySelectorAll('.tagvak-namen .boomrij-tag')].map((tag) => tag.textContent).join(',')"))->toBe('Nakijken')
        ->and($screen->script("() => document.querySelector('.tagvak').open"))->toBeFalse();

    $screen->click('.tagvak summary')
        ->click('.tagvak .tagkeuze-optie:first-child')
        ->type('#made-cms-new_tag', 'Zomer')
        ->keys('#made-cms-new_tag', 'Enter')
        ->assertSee('Over ons is opgeslagen.');

    expect(storedTags($this->about))->toBe(['Actie', 'Nakijken', 'Zomer'])
        ->and($screen->script("() => [...document.querySelectorAll('.tagvak-namen .boomrij-tag')].map((tag) => tag.textContent).join(',')"))->toBe('Actie,Nakijken,Zomer');

    $screen->assertNoJavaScriptErrors();
});

/** The selector of the card of a tag on the screen Tags. */
function tagCard(string $name): string
{
    return '#made-cms-tag-'.Tag::query()->where('name', $name)->value('id');
}

it('renames a tag on the screen Tags, which the pages screen links to', function (): void {
    $screen = visit('/made-cms/pages')->resize(1280, 1200);

    $screen->click('.sectiekop-rechts a')
        ->assertPathIs('/made-cms/pages/tags')
        ->assertSeeIn(tagCard('Nakijken').' .tagkaart-aantal', '2 pagina’s');

    $card = tagCard('Actie');

    $screen->click($card.' .tagkaart-hernoem summary')
        ->clear($card.' input[name="name"]')
        ->type($card.' input[name="name"]', 'Campagne')
        ->click($card.' .tagkaart-hernoem button[type="submit"]')
        ->assertSeeIn($card, 'Actie heet nu Campagne.');

    expect(storedTags($this->join))->toBe(['Campagne', 'Nakijken']);

    $screen->assertNoJavaScriptErrors();
});

it('asks before it puts a tag together with the tag of its new name', function (): void {
    $screen = visit('/made-cms/pages/tags')->resize(1280, 1200);
    $card = tagCard('Actie');

    $screen->click($card.' .tagkaart-hernoem summary')
        ->clear($card.' input[name="name"]')
        ->type($card.' input[name="name"]', 'nakijken')
        ->click($card.' .tagkaart-hernoem button[type="submit"]')
        ->assertSeeIn($card, 'Er is al een tag Nakijken met 2 pagina’s. Voeg je Actie daarbij?')
        ->click($card.' .tagkaart-samenvoegen a')
        ->assertDontSee('Voeg je Actie daarbij?')
        ->assertSeeIn($card, 'Hernoemen');

    expect(Tag::query()->count())->toBe(2);

    $screen->click($card.' .tagkaart-hernoem summary')
        ->clear($card.' input[name="name"]')
        ->type($card.' input[name="name"]', 'nakijken')
        ->click($card.' .tagkaart-hernoem button[type="submit"]')
        ->click($card.' .tagkaart-samenvoegen button[type="submit"]')
        ->assertSeeIn(tagCard('Nakijken'), 'Actie is samengevoegd met Nakijken.');

    expect(Tag::query()->pluck('name')->all())->toBe(['Nakijken'])
        ->and(storedTags($this->join))->toBe(['Nakijken']);
});

it('takes a tag away after the editor confirms it', function (): void {
    $screen = visit('/made-cms/pages/tags')->resize(1280, 1200);
    $card = tagCard('Nakijken');

    $screen->click($card.' .tagkaart-weg summary')
        ->assertSeeIn($card, 'Nakijken staat op 2 pagina’s. Die verliezen deze tag.')
        ->click($card.' .tagkaart-weg button[type="submit"]')
        ->assertSee('Nakijken is van 2 pagina’s gehaald.');

    expect(storedTags($this->about))->toBe([])
        ->and(storedTags($this->join))->toBe(['Actie']);
});
