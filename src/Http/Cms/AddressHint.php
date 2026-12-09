<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageReferences;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;

/**
 * The hint under the address in "De basis" of a page or an article and, right after the basics moved a published one,
 * the notice of where the address it left sends its visitors now: the address it left that still does so, or that
 * changing it leaves a redirect for one that was published; for an article taken off the site, that its redirects work
 * once it is back. Redirects is named and linked only for an editor who opens it.
 */
final class AddressHint
{
    /**
     * @param  list<Screen>  $screens
     * @param  PageReferences  $references  what points at the page (ListPageReferences), to count the links on the site
     * @param  PagePath|null  $formerAddress  the newest address the page left that sends its visitors to it (FindFormerAddress)
     * @param  array{from: string, to: string, under: int}|null  $moved  where the basics moved the page right before
     * @return array{slugHint: string, moved: array{saved: string, text: string, redirectsUrl: string|null, redirects: string}|null}
     */
    public static function make(Page $page, array $screens, PageReferences $references, ?PagePath $formerAddress, ?array $moved, CardWords $words): array
    {
        $redirectsUrl = in_array(Screen::Redirects, $screens, true) ? Menu::url(Screen::Redirects) : null;
        // The redirects of an article taken off the site work again once it is back, not now.
        $offline = ArticleState::takenOff($page->status, $page->dated_at);

        $slugHint = match (true) {
            $offline => $words->text('slug.hint_offline'),
            $formerAddress !== null => $words->text($redirectsUrl === null ? 'slug.former' : 'slug.former_redirects', ['path' => $formerAddress->value]),
            $page->status === PageStatus::Published => $words->text('slug.hint_published'),
            default => $words->text('slug.hint'),
        };

        if ($moved === null) {
            return ['slugHint' => $slugHint, 'moved' => null];
        }

        $sentences = [
            $words->text($offline ? 'moved.forwarded_offline' : 'moved.forwarded', ['from' => $moved['from'], 'to' => $moved['to']]),
            ...($moved['under'] > 0 ? [$words->choice('moved.under', $moved['under'])] : []),
            $references->links > 0 ? $words->choice('moved.links', $references->links) : $words->text('moved.outside'),
        ];

        return [
            'slugHint' => $slugHint,
            'moved' => [
                'saved' => $words->text('moved.saved'),
                'text' => implode(' ', $sentences),
                'redirectsUrl' => $redirectsUrl,
                'redirects' => $words->text('moved.redirects'),
            ],
        ];
    }
}
