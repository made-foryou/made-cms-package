<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Closure;
use Illuminate\Validation\Rule;
use Made\CmsPackage\Content\Actions\ListPages;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PageTree;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Forms\Actions\CheckFormDefinition;
use Made\CmsPackage\Forms\Actions\PruneHeldSubmissions;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\MailAddress;

/**
 * What happens with a submission of a form as an editor sets it (design Formulieren 9.4, the partial
 * cms/forms/partials/settings): who gets the mail, whether the sender gets a confirmation and what a visitor sees
 * after sending. One place for its fields, for every screen that shows them.
 */
final class FormSettings
{
    public const string MAIL_TO = 'mail_to';

    public const string CONFIRMS = 'confirms';

    public const string AFTER_SENDING = 'after_sending';

    public const string THANKS_MESSAGE = 'thanks_message';

    public const string THANKS_PAGE = 'thanks_page';

    /**
     * @param  bool  $needsAddress  whether the form needs an address of its own: the site has no default one
     * @return array<string, list<mixed>>
     */
    public static function rules(bool $needsAddress): array
    {
        return [
            self::MAIL_TO => [$needsAddress ? 'required' : 'nullable', 'string', self::takesMail(...)],
            self::CONFIRMS => ['nullable', 'boolean'],
            self::AFTER_SENDING => ['required', Rule::enum(AfterSending::class)],
            self::THANKS_MESSAGE => ['exclude_unless:'.self::AFTER_SENDING.','.AfterSending::Message->value, 'nullable', 'string'],
            self::THANKS_PAGE => ['exclude_unless:'.self::AFTER_SENDING.','.AfterSending::Page->value, 'bail', 'required', 'integer', 'min:1', self::isOffered(...)],
        ];
    }

    /**
     * What the partial shows. What the editor filled in before a refusal, the fields read themselves.
     *
     * @param  PageTree  $pages  the pages of the site (ListPages)
     * @param  string|null  $defaultAddress  who gets the mail of a form without an address (FindDefaultRecipient)
     * @return array{needsAddress: bool, addressHint: string, messageHint: string, subject: string, afterSending: string, thanksPage: string, thanksLimit: int, pages: list<array{id: int, label: string}>}
     */
    public static function make(PageTree $pages, ?string $defaultAddress, string $locale): array
    {
        $afterSending = old(self::AFTER_SENDING);
        $thanksPage = old(self::THANKS_PAGE);

        return [
            'needsAddress' => $defaultAddress === null,
            'addressHint' => implode(' ', [
                $defaultAddress === null ? self::text('mail.no_default', $locale) : self::text('mail.default', $locale, ['address' => $defaultAddress]),
                self::text('mail.held', $locale, ['days' => PruneHeldSubmissions::KEEP_DAYS]),
            ]),
            // What visitors read is in the language of the site.
            'messageHint' => self::text('thanks.message_hint', $locale, ['text' => (string) __('made-cms-package::forms.visitor.thanks', [], Locale::site())]),
            'subject' => (string) __('made-cms-package::mail.form_confirmation.subject', [], Locale::site()),
            'afterSending' => $afterSending === AfterSending::Page->value ? $afterSending : AfterSending::Message->value,
            'thanksPage' => is_string($thanksPage) ? $thanksPage : '',
            'thanksLimit' => CheckFormDefinition::THANKS_MAX_LENGTH,
            'pages' => array_map(static fn (PageNode $page): array => [
                'id' => $page->id,
                'label' => self::text($page->status === PageStatus::Published ? 'thanks.page_choice' : 'thanks.page_draft', $locale, [
                    'title' => Emphasis::plain($page->title),
                    'path' => $page->path->value ?? '',
                ]),
            ], self::pages($pages)),
        ];
    }

    /**
     * Forms refuses such an address too (CheckFormDefinition), but only once the rest is right: asked here, the editor
     * reads every message at once.
     */
    private static function takesMail(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && ! MailAddress::isValid(trim($value))) {
            $fail((string) __('made-cms-package::forms.errors.address_invalid'));
        }
    }

    /**
     * Whether a visitor can be sent to this page after sending: a page the choice shows, unless it is gone by now.
     */
    private static function isOffered(string $attribute, mixed $value, Closure $fail): void
    {
        if (! array_any(self::pages(ListPages::run()), static fn (PageNode $page): bool => (string) $page->id === (string) $value)) {
            $fail((string) __('made-cms-package::forms.errors.thanks_page_gone'));
        }
    }

    /**
     * The pages with an address, drafts included: a form can be made before its thank-you page is on the site.
     *
     * @return list<PageNode>
     */
    private static function pages(PageTree $pages): array
    {
        return array_values(array_filter($pages->flatten(), static fn (PageNode $page): bool => $page->path !== null));
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    private static function text(string $key, string $locale, array $replace = []): string
    {
        return (string) __('made-cms-package::forms.settings.'.$key, $replace, $locale);
    }
}
