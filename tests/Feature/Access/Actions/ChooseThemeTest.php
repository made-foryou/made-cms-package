<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Actions\ChooseTheme;
use Made\CmsPackage\Access\Data\ThemeChoice;
use Made\CmsPackage\Access\Enums\Theme;
use Made\CmsPackage\Access\Events\EditorThemeChosen;
use Made\CmsPackage\Access\Models\Editor;

it('stores the theme the editor chose', function (Theme $theme): void {
    $editor = Editor::factory()->create();

    ChooseTheme::run(new ThemeChoice(editor: $editor, theme: $theme));

    expect($editor->theme)->toBe($theme)
        ->and($editor->fresh()?->theme)->toBe($theme);
})->with([Theme::Light, Theme::Dark]);

it('starts an editor at the theme of the computer', function (): void {
    expect(Editor::factory()->create()->fresh()?->theme)->toBe(Theme::System);
});

it('tells which theme the editor chose', function (): void {
    Event::fake([EditorThemeChosen::class]);
    $editor = Editor::factory()->create();

    ChooseTheme::run(new ThemeChoice(editor: $editor, theme: Theme::Dark));

    Event::assertDispatched(EditorThemeChosen::class, fn (EditorThemeChosen $event): bool => $event->editor->is($editor)
        && $event->theme === Theme::Dark
        && $event->previous === Theme::System);
});

it('does nothing for the theme the editor has already', function (): void {
    Event::fake([EditorThemeChosen::class]);
    $editor = Editor::factory()->withTheme(Theme::Dark)->create();

    ChooseTheme::run(new ThemeChoice(editor: $editor, theme: Theme::Dark));

    Event::assertNotDispatched(EditorThemeChosen::class);
});

it('leaves the moment the account was changed as it is', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 10:00:00'));
    $editor = Editor::factory()->create();
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:30:00'));

    ChooseTheme::run(new ThemeChoice(editor: $editor, theme: Theme::Light));

    expect($editor->fresh()?->updated_at?->toDateTimeString())->toBe('2026-12-01 10:00:00');
});
