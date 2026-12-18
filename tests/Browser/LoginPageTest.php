<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\CreateEditor;
use Made\CmsPackage\Access\Data\NewEditor;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useWorkbenchSite();

    Page::factory()->published()->at('/')->create(['title' => 'Home']);

    $this->editor = CreateEditor::run(new NewEditor(email: 'editor@example.com', name: 'Menno Tempelaar', password: 'password', roles: [Role::ContentManager]));
});

it('loads the page again after logging in on it, offering what the editor changed last', function (): void {
    $page = Page::factory()->published()->at('/over-ons')->create(['title' => 'Over *ons*', 'updated_by' => $this->editor->id]);

    $login = visit('/made-cms')
        ->assertDontSee('Over ons')
        ->type('#made-cms-email', 'editor@example.com')
        ->click('form[data-form="email"] button[type="submit"]')
        ->click('[data-methode="password"]')
        ->type('#made-cms-password', 'password')
        ->click('form[data-form="password"] button[type="submit"]')
        ->click('[data-form="offer"] [data-actie="done"]');

    expect($login->script(waitUntil("document.querySelector('made-cms-launcher')?.dataset.start === 'continue'")))->toBeTrue();

    $login->assertSee('Verder waar je was?')
        ->assertSee('Over ons')
        ->assertSee('Live')
        ->click('Verder met Over ons')
        ->assertPathIs('/made-cms/pages/'.$page->id.'/edit')
        ->assertNoJavaScriptErrors();
});

it('says where to go when the editor changed nothing yet', function (): void {
    $login = visit('/made-cms')
        ->type('#made-cms-email', 'editor@example.com')
        ->click('form[data-form="email"] button[type="submit"]')
        ->click('[data-methode="password"]')
        ->type('#made-cms-password', 'password')
        ->click('form[data-form="password"] button[type="submit"]')
        ->click('[data-form="offer"] [data-actie="done"]');

    expect($login->script(waitUntil("document.querySelector('made-cms-launcher')?.dataset.start === 'continue'")))->toBeTrue();

    $login->assertSee('Waar wil je heen?')
        ->assertDontSee('Verder met')
        ->assertNoJavaScriptErrors();
});
