<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
});

it('makes the links of every page destinations, builds where they are and says what it did', function (): void {
    $target = Page::factory()->published()->at('/over-ons')->create();
    Page::factory()->withStrips([storedStrip('hero', ['actie' => ['text' => 'Over ons', 'link' => ['page' => $target->id]]])])->create();

    $this->artisan('made-cms:links')
        ->expectsOutputToContain('Links van 2 pagina’s nagelopen: 1 pagina omgezet, 1 plek met een link.')
        ->assertSuccessful();

    expect(LinkUsage::query()->count())->toBe(1);
});

it('says when there is nothing to do', function (): void {
    Page::factory()->create();

    $this->artisan('made-cms:links')
        ->expectsOutputToContain('Links van 1 pagina nagelopen: geen pagina’s omgezet, geen links.')
        ->assertSuccessful();
});
