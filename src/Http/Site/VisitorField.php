<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;
use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Strips\Fields\Link;
use Made\CmsPackage\Forms\Data\ShownField;
use Made\CmsPackage\Forms\Data\TypedAnswer;
use Made\CmsPackage\Forms\Enums\AnswerError;
use Made\CmsPackage\Forms\Enums\FieldKind;
use Made\CmsPackage\Forms\Kinds\ChoiceRules;

/**
 * A field of a form on the site, with everything a view needs to draw it: the names and ids of its inputs, their
 * attributes, what the visitor filled in before and the sentence that says what is wrong with it.
 *
 * @phpstan-type FieldOption array{id: string, value: string, label: string, chosen: bool}
 * @phpstan-type FieldAttributes array<string, string|int|true>
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class VisitorField implements Arrayable, JsonSerializable
{
    /**
     * @param  string|null  $optional  what stands after the label of a field a visitor may leave empty
     * @param  bool  $focus  whether this is the first field that refuses its answer
     * @param  string  $id  the id of the input, or of the first option of a choice and choices
     * @param  string|bool|null  $value  what the visitor typed, or whether a checkbox is ticked; the options say what is chosen
     * @param  FieldAttributes  $attributes  the attributes of the input, or of every option of a choice and choices
     * @param  array<string, string>|null  $group  the attributes of the fieldset around the options of a choice and choices
     * @param  list<FieldOption>  $options
     * @param  string|null  $placeholder  the empty option of a select
     * @param  array{id: string, name: string, label: string, value: string|null, message: string|null, attributes: FieldAttributes}|null  $again  the second input of an e-mail address asked twice
     * @param  array{id: string, name: string, label: string, value: string|null, attributes: FieldAttributes}|null  $other  the input for something else than the options
     * @param  array{max: int, limit: string, text: string}|null  $counter  the sentence without a script, and the one a script puts the count in (:count)
     * @param  array{href: string, text: string, target: string, rel: string}|null  $link  behind the label of a checkbox
     * @param  array{message: string, help: string, counter: string}  $ids  the ids the attributes point at
     */
    public function __construct(
        public string $key,
        public string $kind,
        public string $label,
        public ?string $optional,
        public ?string $help,
        public ?string $message,
        public bool $focus,
        public string $id,
        public string $name,
        public string|bool|null $value,
        public array $attributes,
        public ?array $group,
        public array $options,
        public ?string $placeholder,
        public ?array $again,
        public ?array $other,
        public ?string $unit,
        public ?array $counter,
        public ?array $link,
        public array $ids,
    ) {}

    /**
     * @param  array{error: string, text: string}|null  $refusal  what is wrong with what the visitor sent
     * @param  bool  $focus  whether this is the first field that refuses its answer
     */
    public static function of(ShownField $field, FormAnchor $anchor, TypedAnswer $typed, ?array $refusal, bool $focus, LinkDestinations $links): self
    {
        $error = AnswerError::tryFrom($refusal['error'] ?? '');
        $wrong = $error === null ? null : self::part($field->kind, $error);
        $isWrong = static fn (?string $part): bool => $error !== null && $wrong === $part;

        $parts = $field->parts;
        $isGroup = in_array($field->kind, [FieldKind::Choice, FieldKind::Choices], true);
        $ids = ['message' => $anchor->field($field->key, 'message'), 'help' => $anchor->field($field->key, 'help'), 'counter' => $anchor->field($field->key, 'counter')];

        $about = array_filter([
            $error !== null && $wrong !== 'again' ? $ids['message'] : null,
            $parts->counted === null ? null : $ids['counter'],
            $field->help === null ? null : $ids['help'],
        ]);
        $describedBy = $about === [] ? [] : ['aria-describedby' => implode(' ', $about)];
        $invalid = $isWrong(null) ? ['aria-invalid' => 'true'] : [];
        $pointsAtMessage = ['aria-invalid' => 'true', 'aria-describedby' => $ids['message']];

        return new self(
            key: $field->key,
            kind: $field->kind->value,
            label: $field->label,
            optional: $field->required ? null : self::text('optional'),
            help: $field->help,
            message: $wrong === 'again' ? null : ($refusal['text'] ?? null),
            focus: $focus,
            id: $anchor->field($field->key),
            name: $field->key.match (true) {
                $parts->twice => '[address]',
                $parts->other => '[option]',
                $field->kind === FieldKind::Choices => '[]',
                default => '',
            },
            value: $field->kind === FieldKind::Checkbox ? $typed->ticked : $typed->text,
            attributes: [
                ...match ($field->kind) {
                    FieldKind::Choice => ['type' => 'radio'],
                    FieldKind::Choices, FieldKind::Checkbox => ['type' => 'checkbox'],
                    default => [],
                },
                ...$field->attributes,
                ...($isGroup ? [] : $describedBy),
                ...($field->kind === FieldKind::Choice ? [] : $invalid),
            ],
            group: ! $isGroup ? null : [
                // A radio button cannot be wrong by itself, the group around it can; a box of choices can.
                ...($field->kind === FieldKind::Choice ? ['role' => 'radiogroup', ...$invalid] : []),
                ...$describedBy,
            ],
            options: self::options($field, $anchor, $typed),
            placeholder: $field->kind === FieldKind::Select ? ($parts->placeholder ?? self::text('select')) : null,
            again: ! $parts->twice ? null : [
                'id' => $anchor->field($field->key, 'again'),
                'name' => $field->key.'[again]',
                'label' => self::text('again', ['label' => $field->label]),
                'value' => $typed->again,
                'message' => $wrong === 'again' ? ($refusal['text'] ?? null) : null,
                'attributes' => [...$field->attributes, ...($isWrong('again') ? $pointsAtMessage : [])],
            ],
            other: ! $parts->other ? null : [
                'id' => $anchor->field($field->key, 'other'),
                'name' => $field->key.'[other]',
                'label' => self::text('other'),
                'value' => $typed->other,
                'attributes' => ['type' => 'text', 'maxlength' => ChoiceRules::OPTION_MAX_LENGTH, ...($isWrong('other') ? $pointsAtMessage : [])],
            ],
            unit: $parts->unit,
            counter: $parts->counted === null ? null : [
                'max' => $parts->counted,
                'limit' => self::text('counter.limit', ['max' => (string) $parts->counted]),
                'text' => self::text('counter.text', ['max' => (string) $parts->counted]),
            ],
            link: self::link($parts->linkId, $links),
            ids: $ids,
        );
    }

    /**
     * Which input of a field an error is about, where a visitor goes on typing: the second address, the text at
     * something else, or null for the field itself.
     */
    public static function part(FieldKind $kind, AnswerError $error): ?string
    {
        return match (true) {
            $error === AnswerError::EmailsDiffer => 'again',
            $error === AnswerError::OtherMissing, $kind === FieldKind::Choice && $error === AnswerError::TooLong => 'other',
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * @return list<FieldOption>
     */
    private static function options(ShownField $field, FormAnchor $anchor, TypedAnswer $typed): array
    {
        $labels = array_map(static fn (string $option): array => [$option, $option], $field->parts->options);

        if ($field->parts->other) {
            $labels[] = [ChoiceRules::OTHER, self::text('other')];
        }

        $options = [];

        foreach ($labels as $index => [$value, $label]) {
            $options[] = [
                // The first option has the id of the field: that is where an answer to the form points at.
                'id' => $anchor->field($field->key, $index === 0 ? null : (string) ($index + 1)),
                'value' => $value,
                'label' => $label,
                'chosen' => in_array($value, $typed->chosen, true),
            ];
        }

        return $options;
    }

    /**
     * As its destination says, but always in a new tab, so what the visitor filled in stays.
     *
     * @return array{href: string, text: string, target: string, rel: string}|null
     */
    private static function link(?int $id, LinkDestinations $links): ?array
    {
        $link = Link::rendered(['link' => $id, 'new_tab' => true], $links);

        return $link === null ? null : ['href' => $link['href'], 'text' => self::text('link'), 'target' => (string) $link['target'], 'rel' => (string) $link['rel']];
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::forms.visitor.'.$key, $replace);
    }
}
