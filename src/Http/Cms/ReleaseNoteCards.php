<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Access\Data\WhatsNew;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Support\ReleaseNote;
use Made\CmsPackage\Support\ReleaseNoteItem;

/**
 * What a card of a version shows, the one place that turns the notes into it for the page and the panel of Wat is er
 * nieuw: the version that runs marked, every version dated by its notes, open in the panel while it runs or the editor
 * did not see it, and an item linked to its screen only for an editor who opens that screen. A screen the notes name
 * that does not exist (a typo in a host's copy) gives no link.
 *
 * @phpstan-type Card array{number: string, date: string, current: bool, open: bool, title: string, lead: string, new: list<array{title: string, text: string, link: array{url: string, label: string}|null}>, improved: list<string>, fixed: list<string>}
 */
final class ReleaseNoteCards
{
    /**
     * @param  list<Screen>  $screens  the screens of the editor (ListScreens)
     * @return list<Card>
     */
    public static function of(WhatsNew $whatsNew, array $screens, string $locale): array
    {
        return array_map(
            fn (ReleaseNote $note): array => [
                'number' => $note->version,
                'date' => Day::date($note->date, $locale),
                'current' => $note->version === $whatsNew->version,
                'open' => $note->version === $whatsNew->version || in_array($note->version, $whatsNew->unseen, true),
                'title' => $note->title,
                'lead' => $note->lead,
                'new' => array_map(
                    fn (ReleaseNoteItem $item): array => [
                        'title' => $item->title,
                        'text' => $item->text,
                        'link' => self::link($item, $screens, $locale),
                    ],
                    $note->new,
                ),
                'improved' => $note->improved,
                'fixed' => $note->fixed,
            ],
            $whatsNew->versions,
        );
    }

    /**
     * What the card on Start announces: the version of the news with its announcement, or its lead when a host's copy
     * has none; null when there is nothing to announce.
     *
     * @return array{number: string, text: string}|null
     */
    public static function announcement(WhatsNew $whatsNew): ?array
    {
        if ($whatsNew->news === null) {
            return null;
        }

        return ['number' => $whatsNew->news->version, 'text' => $whatsNew->news->announcement ?? $whatsNew->news->lead];
    }

    /**
     * What the line in the edit bar says: the version of the news with the half sentence of its notes for the bar, null
     * as text when a host's copy has none (the line then only says that the CMS was updated); null without news.
     *
     * @return array{number: string, text: string|null}|null
     */
    public static function bar(WhatsNew $whatsNew): ?array
    {
        if ($whatsNew->news === null) {
            return null;
        }

        return ['number' => $whatsNew->news->version, 'text' => $whatsNew->news->bar];
    }

    /**
     * @param  list<Screen>  $screens
     * @return array{url: string, label: string}|null
     */
    private static function link(ReleaseNoteItem $item, array $screens, string $locale): ?array
    {
        $screen = $item->screen === null ? null : Screen::tryFrom($item->screen);

        if ($screen === null || ! in_array($screen, $screens, true)) {
            return null;
        }

        return [
            'url' => Menu::url($screen),
            'label' => (string) __('made-cms-package::whats_new.item_link', ['screen' => $screen->label()], $locale),
        ];
    }
}
