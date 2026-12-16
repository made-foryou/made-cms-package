<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Data\LinkSearch;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Http\Cms\LinksAddress;
use Made\CmsPackage\Support\Locale;

/**
 * Back to the screen Links after an action, with the filter and the rounds it had: at the panel of the destination,
 * which says once what happened, or, for a round over every address, on top of the view the editor was in.
 */
final class LinksRedirect
{
    /** The flash of what the last action did with a destination, said once in its panel. */
    private const string DONE = 'made-cms-package.links_done';

    /** The flash of a round that started or runs already, said once above the list. */
    private const string ROUND = 'made-cms-package.links_round';

    public static function saved(Link $link, LinkSearch $search, int $shown): RedirectResponse
    {
        return self::panel($link, $search, $shown, self::text('saved'));
    }

    /**
     * What the check of one address found: a first failure is said as one, as it does not break the link yet
     * (RecordLinkCheck).
     */
    public static function checked(Link $link, LinkSearch $search, int $shown): RedirectResponse
    {
        $reason = (string) __('made-cms-package::links.screen.reasons.'.($link->check_reason->value ?? 'broken'), [], Locale::launcher());

        return self::panel($link, $search, $shown, match (true) {
            $link->check_status === LinkCheckStatus::Broken => self::text('broken', ['reason' => $reason]),
            $link->check_failures > 0 => self::text('failing', ['reason' => $reason]),
            $link->check_status === LinkCheckStatus::Works => self::text('works'),
            $link->check_status === LinkCheckStatus::CannotCheck => self::text('cannot_check', ['reason' => $reason]),
            default => self::text('not_checked'),
        });
    }

    /**
     * @param  bool  $started  false when a round runs already
     */
    public static function round(bool $started, LinkSearch $search, int $shown): RedirectResponse
    {
        return redirect()->to(LinksAddress::url($search, $shown))->with(self::ROUND, self::text($started ? 'started' : 'running'));
    }

    public static function justDone(Request $request): ?string
    {
        return self::flashed($request, self::DONE);
    }

    public static function roundSaid(Request $request): ?string
    {
        return self::flashed($request, self::ROUND);
    }

    private static function panel(Link $link, LinkSearch $search, int $shown, string $done): RedirectResponse
    {
        return redirect()->to(LinksAddress::destination($link->id, $search->filter, $shown))->with(self::DONE, $done);
    }

    private static function flashed(Request $request, string $key): ?string
    {
        $said = $request->hasSession() ? $request->session()->get($key) : null;

        return is_string($said) ? $said : null;
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::links.screen.done.'.$key, $replace, Locale::launcher());
    }
}
