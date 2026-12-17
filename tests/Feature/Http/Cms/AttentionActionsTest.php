<?php

declare(strict_types=1);

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Data\AttentionItem;
use Made\CmsPackage\Content\Enums\AttentionReason;
use Made\CmsPackage\Content\Enums\AttentionSeverity;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\AttentionActions;

/**
 * @param  array<string, int|string>  $details
 */
function attentionItem(AttentionReason $reason, array $details = []): AttentionItem
{
    return new AttentionItem($reason, AttentionSeverity::Medium, $details);
}

it('points the meta of Google at its card on the screen of the page', function (AttentionReason $reason): void {
    $page = Page::factory()->create();

    expect(AttentionActions::url(attentionItem($reason), $page, []))->toBe('#made-cms-google');
})->with([AttentionReason::MetaDescriptionMissing, AttentionReason::MetaTitleTooLong, AttentionReason::MetaDescriptionTooLong, AttentionReason::MetaTitleShared]);

it('points the content of a page at the edit shell for an editor who opens the pages', function (AttentionReason $reason): void {
    $page = Page::factory()->create();

    expect(AttentionActions::url(attentionItem($reason), $page, [Screen::Pages]))->toBe('/made-cms/pages/'.$page->id.'/edit');
})->with([AttentionReason::StaleDraft, AttentionReason::Empty, AttentionReason::PublicationFailed]);

it('points a planned publication that is late at the basics, where it is published at once', function (): void {
    $page = Page::factory()->create();

    expect(AttentionActions::url(attentionItem(AttentionReason::PublicationOverdue), $page, []))->toBe('#made-cms-basis');
});

it('points a photo without an alt text at Alt-teksten with the first photo open, for an editor who opens it', function (array $screens): void {
    $page = Page::factory()->create();

    expect(AttentionActions::url(attentionItem(AttentionReason::ImageWithoutAlt, ['count' => 3, 'media' => 7]), $page, $screens))
        ->toBe('/made-cms/alt-texts?file=7#made-cms-afwerken');
})->with([
    'the seo specialist' => [[Screen::Pages, Screen::AltTexts]],
    'the admin, who opens Media too' => [[Screen::Pages, Screen::Media, Screen::AltTexts]],
]);

it('points a photo without an alt text at Media with that photo chosen, more photos at those without one', function (): void {
    $page = Page::factory()->create();

    expect(AttentionActions::url(attentionItem(AttentionReason::ImageWithoutAlt, ['count' => 1, 'media' => 7]), $page, [Screen::Media]))
        ->toBe('/made-cms/media?file=7')
        ->and(AttentionActions::url(attentionItem(AttentionReason::ImageWithoutAlt, ['count' => 3, 'media' => 7]), $page, [Screen::Media]))
        ->toBe('/made-cms/media?without_alt=1');
});

it('points more than one h1 at the overview Koppen of the edit shell for an editor who chooses the level of a heading', function (): void {
    $page = Page::factory()->create();

    expect(AttentionActions::url(attentionItem(AttentionReason::ManyH1, ['count' => 2]), $page, [Screen::Pages, Screen::MetaTags]))
        ->toBe('/made-cms/pages/'.$page->id.'/edit?view=headings');
});

it('points a broken link at Links for an editor who opens it, else at its strip in the edit shell', function (): void {
    $page = Page::factory()->create();
    $item = attentionItem(AttentionReason::BrokenLink, ['count' => 1, 'target' => '/competitie-2024', 'problem' => 'not_found', 'strip' => 'c']);

    expect(AttentionActions::url($item, $page, [Screen::Pages, Screen::Links]))->toBe('/made-cms/links?view=pages&page='.$page->id.'#made-cms-pagina-'.$page->id)
        ->and(AttentionActions::url($item, $page, [Screen::Pages]))->toBe('/made-cms/pages/'.$page->id.'/edit?strip=c');
});

it('gives no way to a screen the editor does not open', function (AttentionReason $reason, array $screens): void {
    $page = Page::factory()->create();

    expect(AttentionActions::url(attentionItem($reason, ['count' => 1, 'media' => 7]), $page, $screens))->toBeNull();
})->with([
    [AttentionReason::StaleDraft, [Screen::MetaTags, Screen::Media]],
    [AttentionReason::Empty, [Screen::MetaTags, Screen::Media]],
    [AttentionReason::PublicationFailed, [Screen::MetaTags, Screen::Media]],
    [AttentionReason::ImageWithoutAlt, [Screen::Pages, Screen::MetaTags]],
    [AttentionReason::ManyH1, [Screen::Pages, Screen::Media]],
    [AttentionReason::BrokenLink, [Screen::MetaTags, Screen::Media]],
]);

it('points the content of an article at the edit shell for an editor who opens the news, not the pages', function (AttentionReason $reason): void {
    $article = Page::factory()->article(newsOverview())->create();

    expect(AttentionActions::url(attentionItem($reason), $article, [Screen::News]))->toBe('/made-cms/pages/'.$article->id.'/edit')
        ->and(AttentionActions::url(attentionItem($reason), $article, [Screen::Pages]))->toBeNull();
})->with([AttentionReason::StaleDraft, AttentionReason::UnpublishedChanges, AttentionReason::Empty, AttentionReason::PublicationFailed]);

it('points a planned publication of an article that is late at its card Publiceren, where it is planned', function (): void {
    $article = Page::factory()->article(newsOverview())->create();

    expect(AttentionActions::url(attentionItem(AttentionReason::PublicationOverdue), $article, [Screen::News]))->toBe('#made-cms-publiceren');
});

it('points the photo, the summary and a missing description of an article at its card In de lijst', function (AttentionReason $reason): void {
    $article = Page::factory()->article(newsOverview())->create();

    expect(AttentionActions::url(attentionItem($reason), $article, [Screen::News]))->toBe('#made-cms-lijst');
})->with([AttentionReason::ArticlePhotoMissing, AttentionReason::ArticleSummaryMissing, AttentionReason::MetaDescriptionMissing]);

it('points the photo of an article without an alt text where its alt text holds everywhere, else at In de lijst', function (): void {
    $article = Page::factory()->article(newsOverview())->create();
    $item = attentionItem(AttentionReason::ArticlePhotoWithoutAlt, ['media' => 7]);

    expect(AttentionActions::url($item, $article, [Screen::News, Screen::AltTexts]))->toBe('/made-cms/alt-texts?file=7#made-cms-afwerken')
        ->and(AttentionActions::url($item, $article, [Screen::News, Screen::Media]))->toBe('/made-cms/media?file=7')
        ->and(AttentionActions::url($item, $article, [Screen::News]))->toBe('#made-cms-lijst');
});

it('points more than one h1 of an article at the edit shell only for an editor who also opens the news', function (): void {
    $article = Page::factory()->article(newsOverview())->create();
    $item = attentionItem(AttentionReason::ManyH1, ['count' => 2]);

    expect(AttentionActions::url($item, $article, [Screen::News, Screen::MetaTags]))->toBe('/made-cms/pages/'.$article->id.'/edit?view=headings')
        ->and(AttentionActions::url($item, $article, [Screen::Pages, Screen::MetaTags]))->toBeNull();
});

it('points a broken link of an article at Links, else at its strip for an editor who opens the news', function (): void {
    $article = Page::factory()->article(newsOverview())->create();
    $item = attentionItem(AttentionReason::BrokenLink, ['count' => 1, 'target' => '/competitie-2024', 'problem' => 'not_found', 'strip' => 'c']);

    expect(AttentionActions::url($item, $article, [Screen::Pages, Screen::Links]))->toBe('/made-cms/links?view=pages&page='.$article->id.'#made-cms-pagina-'.$article->id)
        ->and(AttentionActions::url($item, $article, [Screen::News]))->toBe('/made-cms/pages/'.$article->id.'/edit?strip=c')
        ->and(AttentionActions::url($item, $article, [Screen::Pages]))->toBeNull();
});
