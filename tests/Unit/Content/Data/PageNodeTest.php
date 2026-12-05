<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Data\PageNode;

it('has no pages below a page without children', function (): void {
    expect(pageNode(1, '/contact')->below())->toBe([]);
});

it('gives every page below a page, at every level, in the order of the tree', function (): void {
    $about = pageNode(2, '/over-ons', [
        pageNode(3, '/over-ons/team', [
            pageNode(4, '/over-ons/team/jeugd', [pageNode(5, '/over-ons/team/jeugd/o12', parentId: 4, depth: 3)], parentId: 3, depth: 2),
        ], parentId: 2, depth: 1),
        pageNode(6, '/over-ons/geschiedenis', parentId: 2, depth: 1),
    ]);

    expect(array_map(fn (PageNode $node): int => $node->id, $about->below()))->toBe([3, 4, 5, 6]);
});
