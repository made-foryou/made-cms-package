<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Models\MenuItem;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['made-cms-package.menus' => ['footer' => 'Footermenu']]);
    $this->actingAs(Editor::factory()->create(), 'made-cms');
});

/**
 * @return list<int>
 */
function footerMenu(): array
{
    return MenuItem::query()->inMenu('footer')->inMenuOrder()->pluck('page_id')->map(intval(...))->all();
}

it('moves a page to another place in the menu and answers nothing', function (): void {
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();
    $join = Page::factory()->inOtherMenu('footer', 1)->create();
    $privacy = Page::factory()->inOtherMenu('footer', 2)->create();

    $this->putJson('made-cms/pages/'.$privacy->id.'/menus/footer/position', ['position' => 0])
        ->assertNoContent()
        ->assertHeader('Cache-Control', 'no-store, private');

    expect(footerMenu())->toBe([$privacy->id, $contact->id, $join->id]);
});

it('refuses a place beyond the menu and a page that is not in it, keyed by the place', function (): void {
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();
    Page::factory()->inOtherMenu('footer', 1)->create();
    $elsewhere = Page::factory()->create();

    $this->putJson('made-cms/pages/'.$contact->id.'/menus/footer/position', ['position' => 2])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['position' => 'Die plek is er niet meer. De lijst laat nu zien hoe het menu staat.']);

    $this->putJson('made-cms/pages/'.$elsewhere->id.'/menus/footer/position', ['position' => 0])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['position' => 'Deze pagina staat niet meer in dit menu. De lijst laat nu zien hoe het menu staat.']);
});

it('refuses a place that is no number from 0', function (mixed $position): void {
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();

    $this->putJson('made-cms/pages/'.$contact->id.'/menus/footer/position', ['position' => $position])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('position');
})->with(['negative' => -1, 'missing' => null, 'text' => 'boven']);

it('answers 404 for a menu the site does not name', function (string $menu): void {
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();

    $this->putJson('made-cms/pages/'.$contact->id.'/menus/'.$menu.'/position', ['position' => 0])->assertNotFound();
})->with(['unknown' => 'zijbalk', 'the main menu' => 'main']);

it('refuses an editor without roles and answers 401 to a guest', function (): void {
    $contact = Page::factory()->inOtherMenu('footer', 0)->create();
    $join = Page::factory()->inOtherMenu('footer', 1)->create();

    $this->actingAs(Editor::factory()->withRoles()->create(), 'made-cms')
        ->putJson('made-cms/pages/'.$join->id.'/menus/footer/position', ['position' => 0])
        ->assertForbidden();

    auth('made-cms')->logout();
    $this->putJson('made-cms/pages/'.$join->id.'/menus/footer/position', ['position' => 0])->assertUnauthorized();

    expect(footerMenu())->toBe([$contact->id, $join->id]);
});
