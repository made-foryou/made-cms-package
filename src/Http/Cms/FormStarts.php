<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Made\CmsPackage\Forms\Data\FieldDefinition;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Enums\ShortTextContent;
use Made\CmsPackage\Support\Locale;

/**
 * What an editor begins a new form with (design Formulieren 9.1): a fixed set of fields per kind of form. Visitors read
 * the labels, so they are in the language of the site; the names of the starts and of the kinds are for the editor.
 */
final class FormStarts
{
    /**
     * The field of the steps of a new form.
     */
    public const string FIELD = 'start';

    private const string QUESTION = 'question';

    private const string APPLICATION = 'application';

    /**
     * @return list<string> in the order an editor sees them
     */
    public static function all(): array
    {
        return [self::QUESTION, self::APPLICATION];
    }

    /**
     * @return list<string|In>
     */
    public static function rules(): array
    {
        return ['required', 'string', Rule::in(self::all())];
    }

    /**
     * The fields a form begins with, without keys: CreateForm makes those from the labels.
     *
     * @return list<FieldDefinition>
     */
    public static function fields(string $start): array
    {
        $name = self::field($start, FieldKind::ShortText, 'name', required: true, settings: ['content' => ShortTextContent::Name->value]);
        $email = self::field($start, FieldKind::Email, 'email', required: true);

        return match ($start) {
            self::APPLICATION => [
                $name,
                $email,
                self::field($start, FieldKind::Phone, 'phone'),
                self::field($start, FieldKind::LongText, 'remark'),
            ],
            default => [
                $name,
                $email,
                self::field($start, FieldKind::LongText, 'message', required: true),
            ],
        };
    }

    /**
     * The starts as the steps offer them, one of them always chosen.
     *
     * @param  mixed  $chosen  what the editor chose before a refusal; the first start for anything that is none
     * @return list<array{value: string, name: string, text: string, chosen: bool, fields: list<array{label: string, kind: string, required: bool}>}>
     */
    public static function options(mixed $chosen, string $locale): array
    {
        $chosen = in_array($chosen, self::all(), true) ? $chosen : self::QUESTION;

        return array_map(static fn (string $start): array => [
            'value' => $start,
            'name' => (string) __('made-cms-package::forms.starts.'.$start.'.name', [], $locale),
            'text' => (string) __('made-cms-package::forms.starts.'.$start.'.text', [], $locale),
            'chosen' => $start === $chosen,
            'fields' => array_map(static fn (FieldDefinition $field): array => [
                'label' => $field->label,
                'kind' => (string) __('made-cms-package::forms.kinds.'.$field->kind->value, [], $locale),
                'required' => $field->required,
            ], self::fields($start)),
        ], self::all());
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private static function field(string $start, FieldKind $kind, string $label, bool $required = false, array $settings = []): FieldDefinition
    {
        return new FieldDefinition(
            kind: $kind,
            label: (string) __('made-cms-package::forms.starts.'.$start.'.fields.'.$label, [], Locale::site()),
            required: $required,
            settings: $settings,
        );
    }
}
