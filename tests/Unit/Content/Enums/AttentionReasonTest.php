<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Enums\AttentionReason;

it('lets a page stand out in a list for every reason but those its own screen only points out', function (AttentionReason $reason): void {
    $screenOnly = [
        AttentionReason::Empty,
        AttentionReason::ArticlePhotoMissing,
        AttentionReason::ArticleSummaryMissing,
        AttentionReason::UnpublishedChanges,
    ];

    expect($reason->showsInLists())->toBe(! in_array($reason, $screenOnly, true));
})->with(AttentionReason::cases());
