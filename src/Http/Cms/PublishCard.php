<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Data\PageHistory;
use Made\CmsPackage\Content\Data\PageReferences;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Support\Locale;

/**
 * The card "Publiceren" of an article (Nieuws 3.1–3.3): when visitors see it, in one row with what can be done now,
 * the date of the article in a second and whether it is featured in a third, a switch that works at once. Every action is a plain form that works at once; planning, changing the
 * date and taking it off the site open in the card first (a details element), the last with what it does to the links
 * and redirects to it. A live article offers no planning of its changes: those are published in the edit shell, a plan
 * made elsewhere is shown with the way to change or take it away.
 *
 * @phpstan-type Schedule array{url: string, label: string, moment: string, save: string, value: string|null, zone: string|null, cancel: bool}
 * @phpstan-type Offline array{url: string, confirm: string, button: string}
 * @phpstan-type Date array{text: string, hint: string, change: array{url: string, value: string, max: string}|null}
 * @phpstan-type Featured array{url: string, on: bool, value: string, label: string, hint: string}
 */
final class PublishCard
{
    /**
     * @param  PageHistory  $history  the versions of the article (ListPageVersions): the newest names the last publication
     * @param  PageReferences  $references  what points at the article (ListPageReferences), which taking it off breaks
     * @param  array<int, string>  $names  the names of the editors who published and planned, by id (NameEditors)
     * @param  PublicationChange|null  $change  what the card did right before (ArticleRedirect::justChangedPublication())
     * @return array{
     *     state: string,
     *     title: string,
     *     text: string,
     *     publish: array{url: string, label: string, primary: bool}|null,
     *     schedule: Schedule|null,
     *     offline: Offline|null,
     *     date: Date,
     *     featured: Featured,
     *     notice: string|null,
     * }
     */
    public static function make(Page $article, PageHistory $history, PageReferences $references, array $names, ?PublicationChange $change, string $listPath, CardWords $words): array
    {
        $locale = Locale::launcher();
        $live = $article->status === PageStatus::Published;
        $plan = $article->publish_at;
        $late = $plan !== null && $plan->lessThanOrEqualTo(CarbonImmutable::now());

        [$state, $title, $text] = match (true) {
            $live => ['live', self::liveTitle($article, $words, $locale), self::liveText($history, $plan, $late, $names, $words, $locale)],
            $plan !== null => ['planned', self::plannedTitle($article, $plan, $late, $words, $locale), self::plannedText($article, $late, $names, $words)],
            ArticleState::takenOff($article->status, $article->dated_at) => ['offline', $words->text('publish.offline.title'), $words->text('publish.offline.text')],
            default => ['new', $words->text('publish.new.title'), $words->text('publish.new.text')],
        };

        return [
            'state' => $state,
            'title' => $title,
            'text' => $text,
            'publish' => $live ? null : [
                'url' => NewsLinks::publish($article),
                'label' => $words->text($plan === null ? 'publish.publish' : 'publish.publish_now'),
                'primary' => $plan === null,
            ],
            'schedule' => $live && $plan === null ? null : self::schedule($article, $plan, $words),
            'offline' => $live ? self::offline($article, $references, $words, $locale) : null,
            'date' => self::date($article, $listPath, $words, $locale),
            'featured' => self::featured($article, $live, $listPath, $words),
            'notice' => $change === null ? null : $words->text('publish.done.'.$change->value),
        ];
    }

    private static function liveTitle(Page $article, CardWords $words, string $locale): string
    {
        return $article->dated_at === null
            ? $words->text('publish.live.title_unknown')
            : $words->text('publish.live.title', ['date' => Day::date($article->dated_at, $locale)]);
    }

    /**
     * Who published the article last and when, from its newest version; a plan of its changes; and what taking it off
     * the site keeps.
     *
     * @param  array<int, string>  $names
     */
    private static function liveText(PageHistory $history, ?CarbonImmutable $plan, bool $late, array $names, CardWords $words, string $locale): string
    {
        $last = $history->versions[0] ?? null;
        $name = $last?->publishedBy === null ? null : ($names[$last->publishedBy] ?? null);

        $sentences = [
            match (true) {
                $last === null => null,
                $name === null => $words->text('publish.live.at', ['moment' => Day::moment($last->publishedAt, $locale)]),
                default => $words->text('publish.live.by', ['moment' => Day::moment($last->publishedAt, $locale), 'name' => $name]),
            },
            match (true) {
                $plan === null => null,
                $late => $words->text('publish.live.changes_late', ['moment' => Day::at($plan, $locale)]),
                default => $words->text('publish.live.changes', ['moment' => Day::at($plan, $locale)]),
            },
            $words->text('publish.live.text'),
        ];

        return implode(' ', array_filter($sentences, is_string(...)));
    }

    private static function plannedTitle(Page $article, CarbonImmutable $plan, bool $late, CardWords $words, string $locale): string
    {
        $key = match (true) {
            $late => 'publish.planned.title_late',
            ArticleState::takenOff($article->status, $article->dated_at) => 'publish.planned.title_back',
            default => 'publish.planned.title',
        };

        return $words->text($key, ['moment' => Day::at($plan, $locale)]);
    }

    /**
     * @param  array<int, string>  $names
     */
    private static function plannedText(Page $article, bool $late, array $names, CardWords $words): string
    {
        if ($late) {
            return $words->text('publish.planned.late');
        }

        $name = $article->scheduled_by === null ? null : ($names[$article->scheduled_by] ?? null);

        return ($name === null ? '' : $words->text('publish.planned.by', ['name' => $name]).' ').$words->text('publish.planned.text');
    }

    /**
     * Planning, or changing the moment of a plan with the way to take it away, in the timezone of the app; the zone is
     * named when it is not the one of the Netherlands.
     *
     * @return Schedule
     */
    private static function schedule(Page $article, ?CarbonImmutable $plan, CardWords $words): array
    {
        $zone = config()->string('app.timezone');

        return [
            'url' => NewsLinks::schedule($article),
            'label' => $words->text($plan === null ? 'publish.schedule' : 'publish.reschedule'),
            // An article taken off the site comes back at the moment; it appeared before.
            'moment' => $words->text(ArticleState::takenOff($article->status, $article->dated_at) ? 'publish.moment_back' : 'publish.moment'),
            'save' => $words->text($plan === null ? 'publish.schedule' : 'publish.reschedule_save'),
            'value' => $plan === null ? null : Day::input($plan),
            'zone' => $zone === 'Europe/Amsterdam' ? null : $words->text('publish.zone', ['zone' => $zone]),
            'cancel' => $plan !== null,
        ];
    }

    /**
     * Taking a live article off the site, after a confirmation that says what visitors get and what stops working:
     * the pages that link to it and the redirects to it, which work again once it is back.
     *
     * @return Offline
     */
    private static function offline(Page $article, PageReferences $references, CardWords $words, string $locale): array
    {
        $broken = array_values(array_filter([
            $references->pages === [] ? null : $words->choice('publish.confirm.links', count($references->pages), ['count' => count($references->pages)]),
            $references->redirects === 0 ? null : $words->choice('publish.confirm.redirects', $references->redirects, ['count' => $references->redirects]),
        ], is_string(...)));

        $confirm = $words->text('publish.confirm.text', ['address' => $article->route->path ?? '/']);

        if ($broken !== []) {
            $confirm .= ' '.$words->text('publish.confirm.broken', ['what' => Words::list($broken, (string) __('made-cms-package::pages.show.list.and', [], $locale))]);
        }

        return [
            'url' => NewsLinks::offline($article),
            'confirm' => $confirm,
            'button' => $words->text('publish.confirm.button'),
        ];
    }

    /**
     * Whether the article stands at the top of the list on the site: on or off at once, with where that puts it.
     *
     * @return Featured
     */
    private static function featured(Page $article, bool $live, string $listPath, CardWords $words): array
    {
        $hint = match (true) {
            ! $article->featured => 'publish.featured.off',
            $live => 'publish.featured.on_live',
            default => 'publish.featured.on_coming',
        };

        return [
            'url' => NewsLinks::featured($article),
            'on' => $article->featured,
            'value' => $article->featured ? '0' : '1',
            'label' => $words->text('publish.featured.label'),
            'hint' => $words->text($hint, ['path' => $listPath]),
        ];
    }

    /**
     * The date of the article, which a publication gives: "de dag dat het verschijnt" until then, after that the day,
     * to change to today or before.
     *
     * @return Date
     */
    private static function date(Page $article, string $listPath, CardWords $words, string $locale): array
    {
        $dated = $article->dated_at;

        return [
            'text' => $words->text('publish.date.label', ['date' => $dated === null ? $words->text('publish.date.upcoming') : Day::date($dated, $locale)]),
            'hint' => $words->text('publish.date.hint', ['path' => $listPath]),
            'change' => $dated === null ? null : [
                'url' => NewsLinks::date($article),
                'value' => Day::dateInput($dated),
                'max' => Day::dateInput(CarbonImmutable::now()),
            ],
        ];
    }
}
