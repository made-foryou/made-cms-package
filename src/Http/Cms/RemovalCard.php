<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PageRemoval;
use Made\CmsPackage\Content\Data\ReferringPage;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Support\Locale;

/**
 * The card that removes a page or an article (design 15.2, Nieuws 3.3) and the step of removing it that is open
 * (17.10–17.10c): where its visitors go, chosen from the proposal, another published page or none, and then what
 * removing it does. A page that never stood on the site and that nothing points at goes with one confirmation; the
 * pages under a page keep it from going. A destination it does not offer asks again; the screen never refuses its
 * address. Every step is an address of the screen of the page (PageScreen::url(), RemovalAddress).
 */
final class RemovalCard
{
    /**
     * @param  PageRemoval  $removal  what removing the page asks (DescribePageRemoval)
     * @param  string|null  $step  the step that is open (RemovalAddress::step()); null for none
     * @param  int|string|null  $choice  the destination chosen for its visitors: a page, RemovalAddress::NONE or null
     * @return array{heading: string, text: string, button: string, blocked: bool, openUrl: string, dialog: array<string, mixed>|null}
     */
    public static function make(Page $page, PageRemoval $removal, ?string $step, int|string|null $choice, CardWords $words): array
    {
        $days = (string) config('made-cms-package.pages.keep_deleted_days', 30);
        $path = (string) $page->route?->path;
        $references = $removal->references;
        $count = count($references->pages) + $references->redirects;
        $named = Words::list(array_values(array_filter([
            $references->pages === [] ? null : $words->choice('delete.pages', count($references->pages)),
            $references->redirects === 0 ? null : $words->choice('delete.redirects', $references->redirects),
        ])), $words->text('list.and'));

        $text = match (true) {
            $removal->articles > 0 => $words->choice('delete.blocked_articles', $removal->articles),
            $removal->blocked() => $words->choice('delete.blocked', $removal->children),
            ! $removal->asksDestination() => $words->text($page->publish_at === null ? 'delete.text' : 'delete.text_planned', ['days' => $days]),
            $references->isEmpty() => $words->text(ArticleState::takenOff($page->status, $page->dated_at) ? 'delete.text_taken_off' : 'delete.text_published', ['path' => $path, 'days' => $days]),
            $removal->published => $words->choice('delete.text_references', $count, ['references' => $named, 'days' => $days]),
            default => $words->choice('delete.text_references_draft', $count, ['references' => $named, 'days' => $days]),
        };
        // A live article can leave the site for a while instead (the card Publiceren); a page of the tree never does.
        $offline = $page->collection !== null && $page->status === PageStatus::Published;

        return [
            'heading' => $words->text('delete.heading'),
            'text' => $offline ? $text.' '.$words->text('delete.offline_hint') : $text,
            'button' => $words->text('delete.button'),
            'blocked' => $removal->blocked(),
            'openUrl' => RemovalAddress::url(PageScreen::url($page), $removal->asksDestination() ? RemovalAddress::ASK : RemovalAddress::CONFIRM),
            'dialog' => $removal->blocked() || $step === null ? null : self::dialog($page, $removal, $step, $choice, $named, $count, $words),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function dialog(Page $page, PageRemoval $removal, string $step, int|string|null $choice, string $named, int $count, CardWords $words): array
    {
        $destination = null;

        foreach ($removal->choices as $node) {
            if ($node->id === $choice) {
                $destination = $node;
            }
        }

        $known = $choice === RemovalAddress::NONE || $destination !== null;

        if ($removal->asksDestination() && ($step === RemovalAddress::ASK || ! $known)) {
            return self::ask($page, $removal, $known ? $choice : null, $named, $count, $words);
        }

        return self::confirm($page, $removal, $destination, $choice, $words);
    }

    /**
     * The first step: where the visitors of the page go.
     *
     * @return array<string, mixed>
     */
    private static function ask(Page $page, PageRemoval $removal, int|string|null $choice, string $named, int $count, CardWords $words): array
    {
        $text = static fn (string $key, array $replace = []): string => $words->text('removal.'.$key, $replace);
        $path = (string) $page->route?->path;
        $title = Emphasis::plain($page->title);
        $screen = PageScreen::url($page);
        $suggestion = $removal->suggestion;
        $chosen = $choice ?? ($suggestion->id ?? ($removal->choices === [] ? RemovalAddress::NONE : RemovalAddress::OTHER));
        $others = array_values(array_filter($removal->choices, static fn (PageNode $node): bool => $node->id !== $suggestion?->id));
        $links = $removal->references->links;
        // The overview page of an article is named as the list it stood in; a page above it as the page above the news.
        $proposal = match (true) {
            ! $removal->suggestionAbove => 'home',
            $page->collection !== null && $suggestion?->id === $page->parent_id => 'overview',
            default => 'above',
        };

        return [
            'step' => RemovalAddress::ASK,
            'label' => $text('step', ['title' => $title, 'current' => '1']),
            'heading' => $text('ask_heading'),
            'intro' => implode(' ', array_filter([
                match (true) {
                    ! $removal->published => $words->choice('removal.ask_references_draft', $count, ['references' => $named, 'title' => $title]),
                    $removal->references->isEmpty() => $text('ask_nothing', ['path' => $path]),
                    default => $words->choice('removal.ask_references', $count, ['references' => $named, 'path' => $path]),
                },
                $removal->published ? $text('ask_forward') : null,
                $links === 0 ? null : $text($removal->published ? 'ask_links' : 'ask_links_draft'),
            ])),
            'legend' => $text('destination'),
            'choices' => [
                ...($suggestion === null ? [] : [[
                    'value' => (string) $suggestion->id,
                    'name' => $text($proposal, ['title' => Emphasis::plain($suggestion->title)]),
                    'explanation' => $text($proposal.'_text'),
                    'checked' => $chosen === $suggestion->id,
                    'options' => null,
                ]]),
                ...($others === [] ? [] : [[
                    'value' => RemovalAddress::OTHER,
                    'name' => $text('other'),
                    'explanation' => $text('other_text'),
                    'checked' => $chosen === RemovalAddress::OTHER || (is_int($chosen) && $chosen !== $suggestion?->id),
                    'options' => self::options($page, $others, $chosen, $words),
                ]]),
                [
                    'value' => RemovalAddress::NONE,
                    'name' => $text('none'),
                    'explanation' => $text($removal->published ? 'none_text' : 'none_text_draft'),
                    'checked' => $chosen === RemovalAddress::NONE,
                    'options' => null,
                ],
            ],
            'otherLabel' => $text('other_label'),
            'formUrl' => $screen.'#'.RemovalAddress::DIALOG,
            'closeUrl' => $screen.'#'.RemovalAddress::CARD,
            'next' => $text('next'),
            'cancel' => $text('cancel'),
        ];
    }

    /**
     * The pages to choose from under "Een andere pagina": one list for a page of the tree, the pages and the articles
     * apart for an article, a group without pages left out.
     *
     * @param  list<PageNode>  $nodes
     * @return list<array{label: string|null, options: list<array{id: int, label: string, selected: bool}>}>
     */
    private static function options(Page $page, array $nodes, int|string $chosen, CardWords $words): array
    {
        $option = static fn (PageNode $node): array => [
            'id' => $node->id,
            'label' => Emphasis::plain($node->title).' · '.$node->path?->value,
            'selected' => $node->id === $chosen,
        ];

        if ($page->collection === null) {
            return [['label' => null, 'options' => array_map($option, $nodes)]];
        }

        $groups = [];

        foreach (['group_pages' => false, 'group_articles' => true] as $key => $articles) {
            $members = array_values(array_filter($nodes, static fn (PageNode $node): bool => ($node->collection !== null) === $articles));

            if ($members !== []) {
                $groups[] = ['label' => $words->text('removal.'.$key), 'options' => array_map($option, $members)];
            }
        }

        return $groups;
    }

    /**
     * The last step, or the only one: what removing the page does.
     *
     * @return array<string, mixed>
     */
    private static function confirm(Page $page, PageRemoval $removal, ?PageNode $destination, int|string|null $choice, CardWords $words): array
    {
        $text = static fn (string $key, array $replace = []): string => $words->text('removal.'.$key, $replace);
        $days = (string) config('made-cms-package.pages.keep_deleted_days', 30);
        $title = Emphasis::plain($page->title);
        $screen = PageScreen::url($page);
        $asks = $removal->asksDestination();
        $to = $destination === null ? null : Emphasis::plain($destination->title);

        return [
            'step' => RemovalAddress::CONFIRM,
            'label' => $asks ? $text('step', ['title' => $title, 'current' => '2']) : $text('single', ['title' => $title]),
            'heading' => $text('confirm_heading', ['title' => $title]),
            'summary' => match (true) {
                ! $asks => $text('summary_single'),
                $to !== null => $text($removal->published ? 'summary_to' : 'summary_to_draft', ['title' => $title, 'destination' => $to]),
                default => $text($removal->published ? 'summary_none' : 'summary_none_draft', ['title' => $title]),
            },
            'consequences' => $asks ? self::consequences($page, $removal, $destination, $days, $words) : [
                ['text' => $text('gone_single', ['title' => $title]), 'tone' => ''],
                ['text' => $text('keep', ['days' => $days]), 'tone' => ''],
            ],
            'destination' => $destination?->id,
            'destroyUrl' => PageLinks::destroy($page),
            'backUrl' => $asks ? RemovalAddress::url($screen, RemovalAddress::ASK, $choice) : null,
            'closeUrl' => $screen.'#'.RemovalAddress::CARD,
            'confirm' => $text('confirm'),
            'back' => $text('back'),
            'keep' => $text('keep_page'),
        ];
    }

    /**
     * What removing a page that asks where its visitors go does: its address, the redirects and the links to it, and
     * the page itself.
     *
     * @return list<array{text: string, tone: string}>
     */
    private static function consequences(Page $page, PageRemoval $removal, ?PageNode $destination, string $days, CardWords $words): array
    {
        $text = static fn (string $key, array $replace = []): string => $words->text('removal.'.$key, $replace);
        $choose = static fn (string $key, int $count, array $replace = []): string => $words->choice('removal.'.$key, $count, $replace);
        $path = (string) $page->route?->path;
        $title = Emphasis::plain($page->title);
        $references = $removal->references;
        $redirects = $references->redirects === 0 ? null : $choose($destination === null ? 'redirects_dead' : 'redirects_follow', $references->redirects, ['title' => $title]);
        $consequences = [];

        if ($removal->published && $path !== '') {
            $consequences[] = [
                'text' => trim(($destination === null ? $text('dead', ['path' => $path]) : $text('forward', ['path' => $path, 'to' => (string) $destination->path?->value])).' '.$redirects),
                'tone' => $destination === null ? 'let' : 'goed',
            ];
        } elseif ($redirects !== null) {
            $consequences[] = ['text' => $redirects, 'tone' => ''];
        }

        if ($references->links > 0) {
            $pages = Words::few(array_map(static fn (ReferringPage $page): string => Emphasis::plain($page->title), $references->pages), Locale::launcher());
            $consequences[] = [
                'text' => $destination === null
                    ? $choose('links_dead', $references->links, ['pages' => $pages])
                    : $choose('links_follow', $references->links, ['pages' => $pages, 'destination' => Emphasis::plain($destination->title)]),
                'tone' => '',
            ];
        }

        $consequences[] = ['text' => $removal->published ? $text('gone', ['days' => $days]) : $text('gone_single', ['title' => $title]).' '.$text('keep', ['days' => $days]), 'tone' => ''];

        return $consequences;
    }
}
