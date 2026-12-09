<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Data\PageHistory;
use Made\CmsPackage\Content\Data\RestoredVersion;
use Made\CmsPackage\Content\Data\VersionSummary;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Support\Locale;

/**
 * The card "Wat er eerder gebeurde" on the screen of a page or of an article: every version with what it changed, its
 * number, when and by whom it went live and "nu live" at the one visitors see ("stond laatst live" at the newest of an
 * article taken off the site, which its strips still hold), the way back for the others (asking first when a draft
 * would go), and what putting one back did right before, with the way into the edit shell to look at it.
 */
final class VersionsCard
{
    /**
     * @param  PageHistory  $history  the versions of the page (ListPageVersions)
     * @param  RestoredVersion|null  $restored  what putting a version back did right before
     * @param  array<int, string>  $names  the names of the editors who published, by id (NameEditors)
     * @return array{
     *     items: list<array{title: string, meta: string, live: bool, restoreUrl: string|null, label: string, confirm: string}>,
     *     empty: string|null,
     *     draft: bool,
     *     restored: string|null,
     *     editUrl: string,
     * }
     */
    public static function make(Page $page, PageHistory $history, ?RestoredVersion $restored, array $names, CardWords $words): array
    {
        $locale = Locale::launcher();
        $takenOff = ArticleState::takenOff($page->status, $page->dated_at);
        // The newest version of an article taken off the site is what was live last, which its strips still hold.
        $lastLive = $takenOff ? ($history->versions[0]->number ?? null) : null;

        $items = array_map(static function (VersionSummary $version) use ($page, $names, $lastLive, $words, $locale): array {
            $name = $version->publishedBy === null ? null : ($names[$version->publishedBy] ?? null);
            $current = $version->live || $version->number === $lastLive;
            $meta = array_filter([
                $words->text('versions.number', ['number' => (string) $version->number]),
                Day::moment($version->publishedAt, $locale),
                $name,
                match (true) {
                    $version->live => $words->text('versions.live'),
                    $version->number === $lastLive => $words->text('versions.last_live'),
                    default => null,
                },
            ], static fn (?string $part): bool => $part !== null);

            return [
                'title' => self::title($version, $words, $locale),
                'meta' => implode(' · ', $meta),
                'live' => $version->live,
                'restoreUrl' => $current ? null : PageLinks::restoreVersion($page, $version->number),
                'label' => $words->text('versions.restore_label', ['number' => (string) $version->number]),
                'confirm' => $words->text('versions.confirm_button', ['number' => (string) $version->number]),
            ];
        }, $history->versions);

        return [
            'items' => $items,
            'empty' => match (true) {
                $items !== [] => null,
                $page->status === PageStatus::Published || $takenOff => $words->text('versions.none'),
                default => $words->text('versions.never'),
            },
            'draft' => $history->draft,
            'restored' => $restored === null ? null : $words->text(
                'versions.restored'.($restored->draft ? '' : '_same').($restored->replacedDraft ? '_replaced' : ''),
                ['number' => (string) $restored->number],
            ),
            'editUrl' => PageLinks::edit($page),
        ];
    }

    /**
     * What a version changed in one line: the first publication, else every kind of change with up to three strips by
     * name ("2 stroken gewijzigd: ‘Teams’ en ‘Competitie’").
     */
    private static function title(VersionSummary $version, CardWords $words, string $locale): string
    {
        if ($version->first) {
            return $words->text('versions.first');
        }

        $parts = [];

        foreach (['added' => $version->added, 'changed' => $version->changed, 'moved' => $version->moved, 'removed' => $version->removed] as $kind => $names) {
            if ($names === []) {
                continue;
            }

            $parts[] = $words->text('versions.part', [
                'change' => $words->choice('versions.'.$kind, count($names)),
                'names' => Words::few(array_map(static fn (string $name): string => $words->text('versions.name', ['name' => $name]), $names), $locale),
            ]);
        }

        return $parts === [] ? $words->text('versions.published') : implode('; ', $parts);
    }
}
