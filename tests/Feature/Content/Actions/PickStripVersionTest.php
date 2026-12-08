<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\PickStripVersion;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Content\Models\Page;

it('picks the published strips for a visitor, also of a page with a draft', function (): void {
    $page = Page::factory()->published()->withStrips([storedStrip('hero', id: 'live')])->withDraft([storedStrip('hero', id: 'draft')])->create();

    expect(PickStripVersion::run($page)->strips[0]->id)->toBe('live');
});

it('picks the working copy in the edit mode: the draft, else the published strips', function (): void {
    app()->instance(EditMode::class, EditMode::on());
    $drafted = Page::factory()->published()->withStrips([storedStrip('hero', id: 'live')])->withDraft([storedStrip('hero', id: 'draft')])->create();
    $published = Page::factory()->published()->withStrips([storedStrip('hero', id: 'live')])->create();

    expect(PickStripVersion::run($drafted)->strips[0]->id)->toBe('draft')
        ->and(PickStripVersion::run($published)->strips[0]->id)->toBe('live');
});
