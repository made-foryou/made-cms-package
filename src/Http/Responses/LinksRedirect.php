<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Data\LinkSearch;
use Made\CmsPackage\Content\Data\ReplacedLink;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Http\Cms\LinksAddress;
use Made\CmsPackage\Http\Cms\Words;
use Made\CmsPackage\Support\Locale;

/**
 * Back to the screen Links after an action, with the filter and the rounds it had: at the panel of the destination,
 * which says once what happened, or, for a round over every address, on top of the view the editor was in.
 */
final class LinksRedirect
{
    /** The flash of what the last action did with a destination, said once in its panel with the tone of its dot. */
    private const string DONE = 'made-cms-package.links_done';

    /** The flash of a round that started or runs already, said once above the list. */
    private const string ROUND = 'made-cms-package.links_round';

    public static function saved(Link $link, LinkSearch $search, int $shown): RedirectResponse
    {
        return self::panel($link, $search, $shown, self::text('saved'), 'goed');
    }

    /**
     * What the check of one address found, with the dot of how it came out: a first failure is said as one, as it does
     * not break the link yet (RecordLinkCheck).
     */
    public static function checked(Link $link, LinkSearch $search, int $shown): RedirectResponse
    {
        $reason = (string) __('made-cms-package::links.screen.reasons.'.($link->check_reason->value ?? 'broken'), [], Locale::launcher());

        [$said, $tone] = match (true) {
            $link->check_status === LinkCheckStatus::Broken => [self::text('broken', ['reason' => $reason]), 'alarm'],
            $link->check_failures > 0 => [self::text('failing', ['reason' => $reason]), 'let'],
            $link->check_status === LinkCheckStatus::Works => [self::text('works'), 'goed'],
            $link->check_status === LinkCheckStatus::CannotCheck => [self::text('cannot_check', ['reason' => $reason]), 'let'],
            default => [self::text('not_checked'), 'let'],
        };

        return self::panel($link, $search, $shown, $said, $tone);
    }

    /**
     * The panel of the destination the places went to, without the filter it came from: the screen opens the one that
     * holds it. It says how many pages moved, which redirects went along and which stayed, with a dot to look again
     * while one stayed behind.
     */
    public static function replaced(ReplacedLink $replaced, int $shown): RedirectResponse
    {
        $moved = $replaced->moved;
        $said = array_filter([
            self::choice('replaced', $moved->pages),
            $moved->redirects === 0 ? '' : self::choice('replaced_redirects', $moved->redirects),
            $moved->keptRedirects === [] ? '' : self::choice('replaced_kept', count($moved->keptRedirects), ['paths' => Words::few($moved->keptRedirects, Locale::launcher())]),
        ]);

        return redirect()->to(LinksAddress::destination($replaced->linkId, shown: $shown))
            ->with(self::DONE, ['text' => implode(' ', $said), 'tone' => $moved->keptRedirects === [] ? 'goed' : 'let']);
    }

    /**
     * @param  bool  $started  false when a round runs already
     */
    public static function round(bool $started, LinkSearch $search, int $shown): RedirectResponse
    {
        return redirect()->to(LinksAddress::url($search, $shown))->with(self::ROUND, self::text($started ? 'started' : 'running'));
    }

    /**
     * @return array{text: string, tone: string}|null
     */
    public static function justDone(Request $request): ?array
    {
        $done = $request->hasSession() ? $request->session()->get(self::DONE) : null;

        return is_array($done) && is_string($done['text'] ?? null) && is_string($done['tone'] ?? null)
            ? ['text' => $done['text'], 'tone' => $done['tone']]
            : null;
    }

    public static function roundSaid(Request $request): ?string
    {
        return self::flashed($request, self::ROUND);
    }

    /**
     * @param  string  $tone  the dot before what it says: goed, let or alarm
     */
    private static function panel(Link $link, LinkSearch $search, int $shown, string $done, string $tone): RedirectResponse
    {
        return redirect()->to(LinksAddress::destination($link->id, $search->filter, $shown))->with(self::DONE, ['text' => $done, 'tone' => $tone]);
    }

    private static function flashed(Request $request, string $key): ?string
    {
        $said = $request->hasSession() ? $request->session()->get($key) : null;

        return is_string($said) ? $said : null;
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function choice(string $key, int $count, array $replace = []): string
    {
        return trans_choice('made-cms-package::links.screen.done.'.$key, $count, $replace, Locale::launcher());
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::links.screen.done.'.$key, $replace, Locale::launcher());
    }
}
