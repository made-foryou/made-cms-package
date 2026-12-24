<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Forms\Data\FormsOverview;
use Made\CmsPackage\Forms\Data\HeldSubmissions;
use Made\CmsPackage\Forms\Data\ListedForm;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\FormLinks;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\SiteMail;

/**
 * The screen Formulieren (design Formulieren 1.1 and 1.2): how the forms stand in three cards, then the open forms and
 * the closed ones with the drafts, in two groups that fold. A row says what happens with a submission and, when the
 * mail of one waits, why, with a button to try now. What the CMS cannot do with a form yet has no button.
 */
final class FormsResponse
{
    /**
     * The keys of the groups, which pages.js remembers open or closed: with an underscore, which no key of a menu holds.
     */
    private const string OPEN = 'forms_open';

    private const string REST = 'forms_rest';

    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  array<int, string>  $names  the names of the editors who made a form, by id (NameEditors)
     * @param  array{form: int, text: string, worked: bool}|null  $done  what the last action did, for the row of its form
     */
    public static function make(Editor $editor, array $screens, FormsOverview $overview, array $names, ?array $done): Response
    {
        $locale = Locale::launcher();
        $groups = [self::group(self::OPEN, 'open', $overview->open, $names, $done, $locale)];

        if ($overview->rest !== []) {
            $groups[] = self::group(self::REST, 'rest', $overview->rest, $names, $done, $locale);
        }

        return Shell::respond('made-cms-package-launcher::cms.forms.index', $editor, $screens, Screen::Forms, [
            'createUrl' => FormLinks::create(),
            'cards' => $overview->all() === [] ? [] : self::cards($overview, $locale),
            // A mailer that keeps its mail loses a submission: to the CMS it went out.
            'mailStays' => ! SiteMail::delivers(),
            'groups' => $groups,
            'footer' => $overview->defaultAddress === null
                ? self::text('default_address_none', $locale)
                : self::text('default_address', $locale, ['address' => $overview->defaultAddress]),
            'foldScript' => LauncherAssetController::url('pages.js'),
        ]);
    }

    /**
     * How many forms are open, how much came in this month, and how many forms ask attention with why.
     *
     * @return list<array{count: int, text: string, sub: string, tone: string|null}>
     */
    private static function cards(FormsOverview $overview, string $locale): array
    {
        $open = $overview->inState(FormState::Open);
        $notOpen = array_filter(['closed' => $overview->inState(FormState::Closed), 'drafts' => $overview->inState(FormState::Draft)]);
        $flagged = $overview->withAttention();
        $reasons = array_keys(array_filter([
            'held' => array_filter($flagged, static fn (ListedForm $form): bool => $form->held !== null),
            'no_address' => array_filter($flagged, static fn (ListedForm $form): bool => $form->lacksRecipient()),
        ]));
        $month = Day::local(CarbonImmutable::now())->settings(['locale' => $locale])->isoFormat('MMMM');

        return [
            [
                'count' => $open,
                'text' => self::choice('cards.open', $open, $locale),
                'sub' => $notOpen === []
                    ? self::text('cards.all_open', $locale)
                    : implode(', ', array_map(static fn (string $state, int $count): string => self::choice('cards.'.$state, $count, $locale), array_keys($notOpen), $notOpen)),
                'tone' => 'nadruk',
            ],
            [
                'count' => $overview->receivedThisMonth,
                'text' => self::choice('cards.received', $overview->receivedThisMonth, $locale, ['month' => $month]),
                'sub' => self::choice('cards.received_by', $overview->formsWithSubmissionsThisMonth, $locale),
                'tone' => null,
            ],
            [
                'count' => count($flagged),
                'text' => self::choice('cards.attention', count($flagged), $locale),
                'sub' => $reasons === []
                    ? self::text('cards.no_attention', $locale)
                    : implode(', ', array_map(static fn (string $reason): string => self::text('cards.reasons.'.$reason, $locale), $reasons)),
                'tone' => $flagged === [] ? null : 'aandacht',
            ],
        ];
    }

    /**
     * @param  list<ListedForm>  $forms
     * @param  array<int, string>  $names
     * @param  array{form: int, text: string, worked: bool}|null  $done
     * @return array{key: string, id: string, name: string, count: int, noun: string, hint: string, empty: string, rows: list<array<string, mixed>>}
     */
    private static function group(string $key, string $texts, array $forms, array $names, ?array $done, string $locale): array
    {
        return [
            'key' => $key,
            'id' => 'made-cms-formulieren-'.$texts,
            'name' => self::text('groups.'.$texts.'.name', $locale),
            'count' => count($forms),
            'noun' => self::choice('groups.noun', count($forms), $locale),
            'hint' => self::text('groups.'.$texts.'.hint', $locale),
            'empty' => self::text('groups.none_open', $locale),
            'rows' => array_map(static fn (ListedForm $form): array => self::row($form, $names, $done, $locale), $forms),
        ];
    }

    /**
     * @param  array<int, string>  $names
     * @param  array{form: int, text: string, worked: bool}|null  $done
     * @return array<string, mixed>
     */
    private static function row(ListedForm $form, array $names, ?array $done, string $locale): array
    {
        return [
            'id' => FormLinks::rowId($form->id),
            'name' => $form->name,
            'draft' => $form->state === FormState::Draft,
            'live' => $form->state === FormState::Open,
            'state' => self::text('states.'.$form->state->value, $locale),
            'about' => implode(' · ', array_filter([
                self::choice('fields', $form->fieldCount, $locale),
                self::origin($form, $names, $locale),
                $form->closedAt === null || $form->state !== FormState::Closed ? null : self::text('closed_since', $locale, ['date' => Day::long($form->closedAt, $locale)]),
            ])),
            // A draft that never took anything has nothing to count.
            'received' => $form->received === 0 && $form->state === FormState::Draft ? null : self::choice('received', $form->received, $locale),
            'last' => $form->lastAt === null ? null : self::text('last', $locale, ['date' => Day::of($form->lastAt, $locale)]),
            'recipient' => $form->recipient === null ? null : self::text('steps.mail', $locale, ['address' => $form->recipient]),
            'confirms' => $form->confirms,
            'warning' => self::warning($form, $locale),
            'resendUrl' => $form->held === null || $form->recipient === null || ! SiteMail::delivers() ? null : FormLinks::resend($form->id),
            'done' => $done !== null && $done['form'] === $form->id ? $done : null,
        ];
    }

    /**
     * Where a draft comes from: the code of the site, or who made it and when.
     *
     * @param  array<int, string>  $names
     */
    private static function origin(ListedForm $form, array $names, string $locale): ?string
    {
        if ($form->state !== FormState::Draft) {
            return null;
        }

        if ($form->fromCode) {
            return self::text('from_code', $locale);
        }

        if ($form->createdAt === null) {
            return null;
        }

        $name = $form->createdBy === null ? null : ($names[$form->createdBy] ?? null);
        $date = Day::date($form->createdAt, $locale);

        return $name === null ? self::text('made_on', $locale, ['date' => $date]) : self::text('made_by', $locale, ['name' => $name, 'date' => $date]);
    }

    /**
     * What goes wrong with the mail of a form, in red: what waits and why, or that nobody gets what comes in.
     *
     * @return array{heading: string, text: string}|null
     */
    private static function warning(ListedForm $form, string $locale): ?array
    {
        if ($form->held !== null) {
            return [
                'heading' => self::choice('held.waiting', $form->held->count, $locale),
                'text' => self::whyHeld($form->held, $locale)
                    .($form->recipient === null ? ' '.self::text('no_recipient.heading', $locale).' '.self::text('no_recipient.held', $locale) : ''),
            ];
        }

        return $form->lacksRecipient()
            ? ['heading' => self::text('no_recipient.heading', $locale), 'text' => self::text('no_recipient.text', $locale)]
            : null;
    }

    /**
     * When mailing was tried last and why it failed, and whether the CMS tries again by itself.
     */
    private static function whyHeld(HeldSubmissions $held, string $locale): string
    {
        return implode(' ', array_filter([
            $held->lastAttemptAt === null ? self::text('held.not_tried', $locale) : self::text('held.last_attempt', $locale, ['moment' => Day::at($held->lastAttemptAt, $locale)]),
            $held->lastFailure === null ? null : self::text('held.reasons.'.$held->lastFailure->value, $locale),
            self::text($held->schedulerStopped ? 'held.scheduler_stopped' : 'held.tries_again', $locale),
        ]));
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, string $locale, array $replace = []): string
    {
        return (string) __('made-cms-package::forms.screen.'.$key, $replace, $locale);
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function choice(string $key, int $count, string $locale, array $replace = []): string
    {
        return trans_choice('made-cms-package::forms.screen.'.$key, $count, $replace, $locale);
    }
}
