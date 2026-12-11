<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\FindShownAuthor;
use Made\CmsPackage\Content\Models\Page;

it('gives the author of an article while the editor shows the name', function (): void {
    $writer = Editor::factory()->create();

    expect(FindShownAuthor::run(Page::factory()->article(newsOverview())->byAuthor($writer)->create()))->toBe($writer->id);
});

it('gives no author while the editor hides the name, nor for an article without one', function (): void {
    $overview = newsOverview();

    expect(FindShownAuthor::run(Page::factory()->article($overview)->byAuthor(Editor::factory()->create(), shown: false)->create()))->toBeNull()
        ->and(FindShownAuthor::run(Page::factory()->article($overview)->create(['author_id' => null])))->toBeNull();
});
