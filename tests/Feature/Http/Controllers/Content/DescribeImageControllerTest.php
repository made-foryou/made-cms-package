<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Events\AltTextUpdated;
use Made\CmsPackage\Content\Models\Media;

beforeEach(function (): void {
    config(['app.url' => 'http://localhost']);
    Storage::fake('public');
});

/**
 * Three images without an alt text, newest first in the round: the order on no page.
 *
 * @return list<Media>
 */
function altSaveRound(): array
{
    test()->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');

    return array_reverse(Media::factory()->count(3)->create()->all());
}

it('saves the alt text and goes on to the next image of the round, counting it as done', function (): void {
    [$first, $second] = altSaveRound();

    $this->put('made-cms/alt-texts/'.$first->id, ['alt' => 'Het eerste team', 'filter' => 'missing', 'done' => '2'])
        ->assertRedirect('/made-cms/alt-texts?filter=missing&file='.$second->id.'&done=3#made-cms-afwerken');

    expect($first->refresh()->alt)->toBe('Het eerste team')
        ->and((string) $this->get('made-cms/alt-texts?filter=missing&file='.$second->id.'&done=3')->getContent())
        ->toContain('De alt-tekst van '.$first->name.' staat live.')
        ->and((string) $this->get('made-cms/alt-texts?filter=missing&file='.$second->id.'&done=3')->getContent())
        ->not->toContain('staat live.');
});

it('makes the image decorative, which wins from a typed text', function (): void {
    Event::fake([AltTextUpdated::class]);
    [$first] = altSaveRound();

    $this->put('made-cms/alt-texts/'.$first->id, ['alt' => 'Krijtstrepen', 'decorative' => '1', 'filter' => 'missing']);

    expect($first->refresh()->decorative)->toBeTrue()
        ->and($first->alt)->toBeNull()
        ->and((string) $this->get('made-cms/alt-texts')->getContent())->toContain('Afbeelding '.$first->name.' staat nu als decoratief op de site.');
    Event::assertDispatched(AltTextUpdated::class);
});

it('says the image has no alt text now once unticking decorative or clearing the text took it away', function (Closure $make, string $filter): void {
    test()->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    $media = $make();

    $this->put('made-cms/alt-texts/'.$media->id, ['alt' => '', 'filter' => $filter]);

    expect($media->refresh()->decorative)->toBeFalse()
        ->and($media->alt)->toBeNull()
        ->and((string) $this->get('made-cms/alt-texts')->getContent())
        ->toContain('Afbeelding '.$media->name.' heeft nu geen alt-tekst.')
        ->not->toContain('staat live.')
        ->not->toContain('staat nu als decoratief');
})->with([
    'unticked decorative' => [fn (): Media => Media::factory()->decorative()->create(), 'decorative'],
    'a cleared text' => [fn (): Media => Media::factory()->withAlt('Het eerste team')->create(), 'described'],
]);

it('does not count an image that only got its file name as done', function (): void {
    [$first, $second] = altSaveRound();

    $this->put('made-cms/alt-texts/'.$first->id, ['alt' => $first->name, 'filter' => 'missing', 'done' => '0'])
        ->assertRedirect('/made-cms/alt-texts?filter=missing&file='.$second->id.'#made-cms-afwerken');
});

it('starts a new round after the last image, and goes back to an image that was not in the round', function (): void {
    [, , $last] = altSaveRound();
    $described = Media::factory()->withAlt('Het eerste team')->create();

    $this->put('made-cms/alt-texts/'.$last->id, ['alt' => 'De zaal', 'filter' => 'missing', 'done' => '2'])
        ->assertRedirect('/made-cms/alt-texts?filter=missing#made-cms-afwerken');

    $this->put('made-cms/alt-texts/'.$described->id, ['alt' => 'Het tweede team', 'filter' => 'missing', 'done' => '3'])
        ->assertRedirect('/made-cms/alt-texts?filter=missing&file='.$described->id.'&done=3#made-cms-afwerken');
});

it('goes back to the finished screen after the last image of a round to look over', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    $described = Media::factory()->withAlt('Het eerste team')->create();

    $this->put('made-cms/alt-texts/'.$described->id, ['alt' => 'Het tweede team', 'filter' => 'described'])
        ->assertRedirect('/made-cms/alt-texts#made-cms-afwerken');
});

it('refuses a text too long for an alt text, back under the field with what was typed', function (): void {
    [$first] = altSaveRound();
    $typed = str_repeat('é', 256);

    $this->put('made-cms/alt-texts/'.$first->id, ['alt' => $typed, 'filter' => 'missing', 'done' => '1'])
        ->assertRedirect('/made-cms/alt-texts?filter=missing&file='.$first->id.'&done=1#made-cms-afwerken')
        ->assertSessionHasErrors(['alt' => 'Een alt-tekst mag hoogstens 255 tekens zijn.']);

    expect($first->refresh()->alt)->toBeNull()
        ->and((string) $this->get('made-cms/alt-texts?filter=missing&file='.$first->id.'&done=1')->getContent())
        ->toContain($typed.'</textarea>');
});

it('refuses a file that is no image', function (): void {
    $this->actingAs(Editor::factory()->withRoles(Role::SeoSpecialist)->create(), 'made-cms');
    $document = Media::factory()->document()->create();

    $this->put('made-cms/alt-texts/'.$document->id, ['alt' => 'Schema'])
        ->assertRedirect('/made-cms/alt-texts?file='.$document->id.'#made-cms-afwerken')
        ->assertSessionHasErrors(['alt' => 'Alleen een afbeelding krijgt hier een alt-tekst.']);

    expect($document->refresh()->alt)->toBeNull();
});

it('goes on from what the form holds, whatever it holds', function (array $fields): void {
    [$first] = altSaveRound();

    $this->put('made-cms/alt-texts/'.$first->id, ['alt' => 'De zaal', ...$fields])->assertRedirect();

    expect($first->refresh()->alt)->toBe('De zaal');
})->with([
    'no round' => [[]],
    'an unknown round' => [['filter' => 'nope', 'done' => 'veel']],
    'a list' => [['filter' => ['missing'], 'done' => ['1']]],
]);

it('refuses an editor who does not open Alt-teksten, and a guest', function (): void {
    $media = Media::factory()->create();

    $this->put('made-cms/alt-texts/'.$media->id, ['alt' => 'De zaal'])->assertRedirect(route('made-cms-package.login'));

    $this->actingAs(Editor::factory()->withRoles(Role::ContentManager)->create(), 'made-cms')
        ->put('made-cms/alt-texts/'.$media->id, ['alt' => 'De zaal'])
        ->assertForbidden();

    expect($media->refresh()->alt)->toBeNull();
});
