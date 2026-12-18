<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Access\Actions\RenameEditor;
use Made\CmsPackage\Access\Data\EditorRename;
use Made\CmsPackage\Access\Models\Editor;

it('stores the name the editor gives themselves', function (): void {
    $editor = Editor::factory()->create(['name' => 'Sam Jansen']);

    RenameEditor::run(new EditorRename(editor: $editor, name: 'Sam de Vries'));

    expect($editor->name)->toBe('Sam de Vries')
        ->and($editor->fresh()?->name)->toBe('Sam de Vries');
});

it('takes the spaces around and between the words away', function (): void {
    $editor = Editor::factory()->create(['name' => 'Sam Jansen']);

    RenameEditor::run(new EditorRename(editor: $editor, name: "  Sam \t de   Vries \n"));

    expect($editor->fresh()?->name)->toBe('Sam de Vries');
});

it('notes the moment the account changed', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00:00'));
    $editor = Editor::factory()->create(['name' => 'Sam Jansen']);
    $this->travelTo(CarbonImmutable::parse('2026-12-18 09:15:00'));

    RenameEditor::run(new EditorRename(editor: $editor, name: 'Sam de Vries'));

    expect($editor->fresh()?->updated_at?->toDateTimeString())->toBe('2026-12-18 09:15:00');
});

it('writes nothing for the name the editor has already', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00:00'));
    $editor = Editor::factory()->create(['name' => 'Sam de Vries']);
    $this->travelTo(CarbonImmutable::parse('2026-12-18 09:15:00'));

    RenameEditor::run(new EditorRename(editor: $editor, name: ' Sam  de Vries '));

    expect($editor->fresh()?->updated_at?->toDateTimeString())->toBe('2026-12-01 10:00:00');
});

it('changes the name of that editor alone', function (): void {
    $editor = Editor::factory()->create(['name' => 'Sam Jansen']);
    $other = Editor::factory()->create(['name' => 'Kim Bakker']);

    RenameEditor::run(new EditorRename(editor: $editor, name: 'Sam de Vries'));

    expect($other->fresh()?->name)->toBe('Kim Bakker');
});

it('keeps the name when only spaces are given', function (): void {
    $editor = Editor::factory()->create(['name' => 'Sam de Vries']);

    RenameEditor::run(new EditorRename(editor: $editor, name: " \t "));

    expect($editor->fresh()?->name)->toBe('Sam de Vries');
});
