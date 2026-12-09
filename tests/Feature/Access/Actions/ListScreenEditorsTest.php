<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Actions\ListScreenEditors;
use Made\CmsPackage\Access\Data\ScreenEditor;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;

/**
 * @param  list<ScreenEditor>  $editors
 * @return list<array{0: int, 1: string, 2: bool}>
 */
function screenEditorRows(array $editors): array
{
    return array_map(static fn (ScreenEditor $editor): array => [$editor->id, $editor->name, $editor->opensScreen], $editors);
}

it('lists the editors who open a screen, by name', function (): void {
    $bram = Editor::factory()->withRoles(Role::ContentManager)->create(['name' => 'Bram Visser']);
    $anna = Editor::factory()->withRoles(Role::Admin)->create(['name' => 'Anna Bakker']);
    $chris = Editor::factory()->withRoles(Role::Webmaster)->create(['name' => 'Chris Jansen']);
    $bas = Editor::factory()->withRoles(Role::Owner)->create(['name' => 'Bas Mulder']);
    $anouk = Editor::factory()->withRoles(Role::SeoSpecialist)->create(['name' => 'Anouk Smit']);

    expect(screenEditorRows(ListScreenEditors::run(Screen::News)))->toBe([
        [$anna->id, 'Anna Bakker', true],
        [$bas->id, 'Bas Mulder', true],
        [$bram->id, 'Bram Visser', true],
        [$chris->id, 'Chris Jansen', true],
    ])->and(screenEditorRows(ListScreenEditors::run(Screen::MetaTags)))->toBe([
        [$anna->id, 'Anna Bakker', true],
        [$anouk->id, 'Anouk Smit', true],
    ]);
});

it('orders two editors of one name by id', function (): void {
    $first = Editor::factory()->withRoles(Role::ContentManager)->create(['name' => 'Sam de Wit']);
    $second = Editor::factory()->withRoles(Role::ContentManager)->create(['name' => 'Sam de Wit']);

    expect(array_map(static fn (ScreenEditor $editor): int => $editor->id, ListScreenEditors::run(Screen::News)))->toBe([$first->id, $second->id]);
});

it('keeps an editor who no longer opens the screen, as such', function (): void {
    $writer = Editor::factory()->withRoles(Role::SeoSpecialist)->create(['name' => 'Anouk Smit']);
    $manager = Editor::factory()->withRoles(Role::ContentManager)->create(['name' => 'Bram Visser']);

    expect(screenEditorRows(ListScreenEditors::run(Screen::News, keep: $writer->id)))->toBe([
        [$writer->id, 'Anouk Smit', false],
        [$manager->id, 'Bram Visser', true],
    ])->and(screenEditorRows(ListScreenEditors::run(Screen::News, keep: $manager->id)))->toBe([
        [$manager->id, 'Bram Visser', true],
    ]);
});

it('keeps nobody for an editor who is gone', function (): void {
    $manager = Editor::factory()->withRoles(Role::ContentManager)->create(['name' => 'Bram Visser']);

    expect(screenEditorRows(ListScreenEditors::run(Screen::News, keep: missingId())))->toBe([
        [$manager->id, 'Bram Visser', true],
    ]);
});
