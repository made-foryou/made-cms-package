<?php

declare(strict_types=1);

use Made\CmsPackage\Http\Cms\CardWords;

beforeEach(function (): void {
    app('translator')->addLines(['news.show.attention.heading' => 'Hoe het ervoor staat'], 'nl', 'made-cms-package');
});

it('says the cards of a page in the words of a page', function (): void {
    $words = CardWords::page();

    expect($words->text('attention.heading'))->toBe(__('made-cms-package::pages.show.attention.heading'))
        ->and($words->text('versions.number', ['number' => '3']))->toBe(__('made-cms-package::pages.show.versions.number', ['number' => '3']))
        ->and($words->choice('summary.attention', 2))->toBe(trans_choice('made-cms-package::pages.show.summary.attention', 2))
        ->and($words->groups('share'))->toBe(['pages.show.share']);
});

it('says the cards of an article in its own words where it has them, and else in the words of a page', function (): void {
    $words = CardWords::article();

    expect($words->text('attention.heading'))->toBe('Hoe het ervoor staat')
        ->and($words->text('attention.caption'))->toBe(__('made-cms-package::pages.show.attention.caption'))
        ->and($words->choice('summary.attention', 2))->toBe(trans_choice('made-cms-package::pages.show.summary.attention', 2))
        ->and($words->groups('share'))->toBe(['news.show.share', 'pages.show.share']);
});
