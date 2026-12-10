<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Data\ForwardedNotFoundPath;
use Made\CmsPackage\Content\Data\ReferringPage;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\RedirectFilter;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\RedirectLinks;
use Made\CmsPackage\Http\Cms\Words;
use Made\CmsPackage\Support\Locale;

/**
 * Back to the screen Redirects after an action, at the panel, which says once what it did. Sending a dead door on or
 * ignoring it goes on with the next dead door; a redirect that is made or changed opens; one that is removed leaves.
 */
final class RedirectsRedirect
{
    /** The flash of what the last action did, said once in the panel. */
    private const string DONE = 'made-cms-package.redirects_done';

    public static function forwarded(NotFoundPath $door, ForwardedNotFoundPath $forwarded, ?RedirectFilter $filter): RedirectResponse
    {
        $done = [self::text('done.forwarded', [
            'from' => $door->path,
            'to' => self::target($forwarded->redirect->link),
            'type' => self::text('done.types.'.$forwarded->redirect->type->value),
        ])];
        $followed = $forwarded->followed;

        if ($followed !== null && $followed->pages !== []) {
            $done[] = self::text('done.followed', ['pages' => Words::list(
                array_map(static fn (ReferringPage $page): string => Emphasis::plain($page->title), $followed->pages),
                self::text('door.and'),
            )]);
        }

        if ($followed !== null && $followed->redirects > 0) {
            $done[] = trans_choice('made-cms-package::redirects.screen.done.followed_redirects', $followed->redirects, ['count' => $followed->redirects], Locale::launcher());
        }

        return self::to(RedirectLinks::screen($filter, panel: true), implode(' ', $done));
    }

    public static function ignored(NotFoundPath $door, ?RedirectFilter $filter): RedirectResponse
    {
        return self::to(RedirectLinks::screen($filter, panel: true), self::text('done.ignored', ['path' => $door->path]));
    }

    public static function restored(NotFoundPath $door, ?RedirectFilter $filter): RedirectResponse
    {
        return self::to(RedirectLinks::screen($filter, door: $door->id, panel: true), self::text('done.restored', ['path' => $door->path]));
    }

    public static function created(Redirect $redirect, ?RedirectFilter $filter): RedirectResponse
    {
        return self::to(RedirectLinks::screen($filter, redirect: $redirect->id, edit: true, panel: true), self::text('done.created', [
            'from' => self::from($redirect),
            'to' => self::target($redirect->link),
        ]));
    }

    public static function saved(Redirect $redirect, ?RedirectFilter $filter): RedirectResponse
    {
        return self::to(RedirectLinks::screen($filter, redirect: $redirect->id, edit: true, panel: true), self::text('done.saved', [
            'from' => self::from($redirect),
            'to' => self::target($redirect->link),
        ]));
    }

    public static function extended(Redirect $redirect, ?RedirectFilter $filter): RedirectResponse
    {
        return self::to(RedirectLinks::screen($filter, redirect: $redirect->id, edit: true, panel: true), self::text('done.extended', [
            'day' => $redirect->ends_on === null ? '' : Day::long($redirect->ends_on, Locale::launcher()),
        ]));
    }

    public static function madePermanent(Redirect $redirect, ?RedirectFilter $filter): RedirectResponse
    {
        return self::to(RedirectLinks::screen($filter, redirect: $redirect->id, edit: true, panel: true), self::text('done.permanent', ['from' => self::from($redirect)]));
    }

    public static function flattened(Redirect $redirect, ?RedirectFilter $filter): RedirectResponse
    {
        return self::to(RedirectLinks::screen($filter, redirect: $redirect->id, edit: true, panel: true), self::text('done.flattened', [
            'from' => self::from($redirect),
            'to' => self::target($redirect->link),
        ]));
    }

    public static function deleted(string $from, ?RedirectFilter $filter): RedirectResponse
    {
        return self::to(RedirectLinks::screen($filter, panel: true), self::text('done.deleted', ['from' => $from]));
    }

    /**
     * What the last action did, once.
     */
    public static function justDone(Request $request): ?string
    {
        $done = $request->hasSession() ? $request->session()->get(self::DONE) : null;

        return is_string($done) ? $done : null;
    }

    private static function to(string $url, string $done): RedirectResponse
    {
        return redirect()->to($url)->with(self::DONE, $done);
    }

    private static function from(Redirect $redirect): string
    {
        return (string) $redirect->loadMissing('route')->route?->path;
    }

    private static function target(?Link $link): string
    {
        if ($link === null) {
            return '';
        }

        return $link->kind === LinkKind::Page
            ? (string) ($link->loadMissing('page.route')->page->route->path ?? Emphasis::plain($link->page->title ?? ''))
            : (string) $link->url;
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::redirects.screen.'.$key, $replace, Locale::launcher());
    }
}
