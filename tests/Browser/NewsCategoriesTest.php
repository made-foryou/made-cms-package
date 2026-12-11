<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    useCollections();

    $this->editor = Editor::factory()->create();
    $this->club = Category::factory()->named('Clubnieuws')->atPosition(0)->create();
    $this->youth = Category::factory()->named('Jeugd')->atPosition(1)->create();
    $this->sponsors = Category::factory()->named('Sponsors')->atPosition(2)->create();
    Page::factory()->count(2)->article(newsOverview())->inCategory($this->club)->create();

    $this->actingAs($this->editor, 'made-cms');
});

/** The names of the cards in the browser, in their order. */
function categoryCards(): string
{
    return "() => [...document.querySelectorAll('[data-categories] > [data-category]')].map((card) => card.dataset.name).join(',')";
}

/** @return list<string> */
function storedCategories(): array
{
    return Category::query()->inOrder()->pluck('name')->all();
}

/**
 * Drags the grip of a category to a half of another card with pointer events at exact places; resolves to whether a
 * line showed where it lands just before it is let go.
 */
function dragCategory(int $from, int $to, string $half, bool $escape = false): string
{
    $part = $half === 'below' ? '.75' : '.25';
    $end = $escape
        ? "window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true })); window.dispatchEvent(new PointerEvent('pointerup', at(x, toY)));"
        : "window.dispatchEvent(new PointerEvent('pointerup', at(x, toY)));";

    return <<<JS
        () => {
            const grip = document.querySelector('[data-category="{$from}"] [data-category-grip]');
            const box = grip.getBoundingClientRect();
            const card = document.querySelector('[data-category="{$to}"]').getBoundingClientRect();
            const x = box.left + box.width / 2;
            const toY = card.top + card.height * {$part};
            const at = (clientX, clientY) => ({ bubbles: true, cancelable: true, pointerId: 1, isPrimary: true, button: 0, clientX, clientY });

            grip.dispatchEvent(new PointerEvent('pointerdown', at(x, box.top + box.height / 2)));
            window.dispatchEvent(new PointerEvent('pointermove', at(x, toY)));
            const line = document.querySelector('[data-categories] > .ct-plek') !== null;
            {$end}

            return line;
        }
        JS;
}

it('moves a category down with the arrow on its grip, says so on the card and keeps the focus on the grip', function (): void {
    $screen = visit('/made-cms/news/categories')->resize(1280, 1200);

    $screen->keys('[data-category="'.$this->club->id.'"] [data-category-grip]', 'ArrowDown');

    expect($screen->script(announced('Clubnieuws staat nu op plek 2 van 3.')))->toBeTrue()
        ->and($screen->script(categoryCards()))->toBe('Jeugd,Clubnieuws,Sponsors')
        ->and(storedCategories())->toBe(['Jeugd', 'Clubnieuws', 'Sponsors'])
        ->and($screen->script('() => document.activeElement.closest("[data-category]")?.dataset.category'))->toBe((string) $this->club->id)
        ->and($screen->script('() => document.activeElement.getAttribute("aria-label")'))->toBe('Clubnieuws verplaatsen, nu op plek 2 van 3')
        ->and($screen->script("() => document.querySelector('[data-category=\"{$this->club->id}\"] .ct-melding').textContent.trim()"))->toBe('Clubnieuws staat nu op plek 2 van 3.')
        ->and($screen->script("() => document.querySelector('[data-category=\"{$this->club->id}\"] .ct-hint').checkVisibility()"))->toBeTrue();

    $screen->assertNoJavaScriptErrors();
});

it('does nothing with the arrow up on the first category', function (): void {
    $screen = visit('/made-cms/news/categories')->resize(1280, 1200);

    $screen->keys('[data-category="'.$this->club->id.'"] [data-category-grip]', 'ArrowUp');

    expect($screen->script(categoryCards()))->toBe('Clubnieuws,Jeugd,Sponsors')
        ->and(storedCategories())->toBe(['Clubnieuws', 'Jeugd', 'Sponsors']);

    $screen->assertNoJavaScriptErrors();
});

it('moves a category by dragging its grip above another, on a line', function (): void {
    $screen = visit('/made-cms/news/categories')->resize(1280, 1200);

    expect($screen->script(dragCategory($this->sponsors->id, $this->club->id, 'above')))->toBeTrue()
        ->and($screen->script(announced('Sponsors staat nu op plek 1 van 3.')))->toBeTrue()
        ->and($screen->script(categoryCards()))->toBe('Sponsors,Clubnieuws,Jeugd')
        ->and(storedCategories())->toBe(['Sponsors', 'Clubnieuws', 'Jeugd']);

    $screen->assertNoJavaScriptErrors();
});

it('drops nothing after Escape, and shows no line at the place a category stands', function (): void {
    $screen = visit('/made-cms/news/categories')->resize(1280, 1200);

    expect($screen->script(dragCategory($this->club->id, $this->sponsors->id, 'below', escape: true)))->toBeTrue()
        ->and($screen->script(dragCategory($this->youth->id, $this->youth->id, 'above', escape: true)))->toBeFalse()
        ->and($screen->script('() => document.querySelector(".ct-plek") === null && document.documentElement.dataset.boomSleept === undefined'))->toBeTrue()
        ->and(storedCategories())->toBe(['Clubnieuws', 'Jeugd', 'Sponsors']);

    $screen->assertNoJavaScriptErrors();
});

it('adds, renames and merges a category, each back at its card', function (): void {
    $screen = visit('/made-cms/news/categories')->resize(1280, 1200);

    $screen->type('#made-cms-nieuwe-categorie', 'Uitslagen')
        ->click('.ct-nieuw button[type="submit"]')
        ->assertSee('Uitslagen is toegevoegd, onderaan de lijst.');

    $results = Category::query()->where('name', 'Uitslagen')->sole();

    $screen->click('[data-category="'.$results->id.'"] a[href*="rename="]')
        ->clear('#made-cms-categorienaam-'.$results->id)
        ->type('#made-cms-categorienaam-'.$results->id, 'jeugd')
        ->click('[data-category="'.$results->id.'"] button[type="submit"]')
        ->assertSee('Er is al een categorie Jeugd zonder berichten. Voeg je Uitslagen daarbij?')
        ->click('[data-category="'.$results->id.'"] button[type="submit"]')
        ->assertSee('Uitslagen is samengevoegd met Jeugd. Daar staan nog geen berichten.');

    expect(storedCategories())->toBe(['Clubnieuws', 'Jeugd', 'Sponsors']);

    $screen->assertNoJavaScriptErrors();
});

it('takes a category away with its articles to the category chosen', function (): void {
    $screen = visit('/made-cms/news/categories')->resize(1280, 1200);

    $screen->click('[data-category="'.$this->club->id.'"] a[href*="delete="]')
        ->click('[data-category="'.$this->club->id.'"] button.gevaar')
        ->assertSee('Kies eerst waar de berichten heen gaan.')
        ->select('#made-cms-categorie-naar-'.$this->club->id, (string) $this->youth->id)
        ->click('[data-category="'.$this->club->id.'"] button.gevaar')
        ->assertSee('Clubnieuws is weggehaald. De 2 berichten staan nu in Jeugd.');

    expect(storedCategories())->toBe(['Jeugd', 'Sponsors'])
        ->and(Page::query()->inCategory($this->youth->id)->count())->toBe(2);

    $screen->assertNoJavaScriptErrors();
});

it('fits a phone in the dark, with a block open', function (): void {
    $this->editor->forceFill(['theme' => 'dark'])->save();

    $screen = visit('/made-cms/news/categories?delete='.$this->club->id)->resize(390, 844);

    expect($screen->script('() => document.documentElement.scrollWidth <= window.innerWidth'))->toBeTrue()
        ->and($screen->script("() => { const card = document.querySelector('[data-category=\"{$this->youth->id}\"]'); const name = card.querySelector('.ct-naam').getBoundingClientRect(); const actions = card.querySelector('.ct-acties').getBoundingClientRect(); return actions.top >= name.bottom; }"))->toBeTrue()
        ->and($screen->script("() => getComputedStyle(document.querySelector('.ct-kaart')).backgroundColor !== 'rgb(251, 250, 245)'"))->toBeTrue();

    $screen->assertNoJavaScriptErrors();
});
