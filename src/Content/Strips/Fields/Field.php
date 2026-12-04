<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips\Fields;

use BackedEnum;
use Closure;
use Illuminate\Support\Str;
use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\LinkPlace;
use Made\CmsPackage\Content\Data\MediaFiles;

/**
 * One field of a strip type. Fields are immutable: every setter returns a changed copy,
 * so a definition can never be altered by code that only reads it.
 */
abstract class Field
{
    protected ?string $label = null;

    protected ?string $hint = null;

    protected bool $required = false;

    protected mixed $default = null;

    /**
     * The choice this field shows for and its values, or null when it always shows.
     *
     * @var array{field: string, values: list<string>}|null
     */
    private ?array $showWhen = null;

    final protected function __construct(
        protected readonly string $key,
    ) {}

    public function label(string $label): static
    {
        $field = clone $this;
        $field->label = $label;

        return $field;
    }

    public function hint(string $hint): static
    {
        $field = clone $this;
        $field->hint = $hint;

        return $field;
    }

    public function required(bool $required = true): static
    {
        $field = clone $this;
        $field->required = $required;

        return $field;
    }

    public function default(mixed $value): static
    {
        $field = clone $this;
        $field->default = $value;

        return $field;
    }

    /**
     * Shows the field only while the choice above it, in the same strip or the same item of a list, has one of these
     * values: a variant within one strip. A hidden field is not checked, is wiped when the strip is stored and is empty
     * for the site.
     *
     * @param  string  $choice  the key of a Choice field above this one
     * @param  string|int|BackedEnum|list<string|int|BackedEnum>  $values
     */
    public function showWhen(string $choice, string|int|BackedEnum|array $values): static
    {
        $texts = array_map(
            static fn (string|int|BackedEnum $value): string => $value instanceof BackedEnum ? (string) $value->value : (string) $value,
            is_array($values) ? $values : [$values],
        );

        $field = clone $this;
        $field->showWhen = ['field' => $choice, 'values' => array_values(array_unique($texts))];

        return $field;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * The label an editor sees; without one, the key reads as a sentence ("gaat_naar" becomes "Gaat naar").
     */
    public function getLabel(): string
    {
        return $this->label ?? Str::ucfirst(str_replace('_', ' ', $this->key));
    }

    public function getHint(): ?string
    {
        return $this->hint;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function getDefault(): mixed
    {
        return $this->default;
    }

    /**
     * The choice this field shows for and its values as texts, or null when it always shows.
     *
     * @return array{field: string, values: list<string>}|null
     */
    public function getShowWhen(): ?array
    {
        return $this->showWhen;
    }

    /**
     * The kind of field, so the side panel knows which control to show: "text", "items", …
     */
    abstract public function type(): string;

    /**
     * The field as the side panel builds it: its key, type, label, hint, whether it is required, its default and the
     * choice it shows for, with what the type adds (the options of a choice, the fields of an item, …).
     *
     * @return array<string, mixed>
     */
    final public function describe(): array
    {
        return [
            'key' => $this->key,
            'type' => $this->type(),
            'label' => $this->getLabel(),
            'hint' => $this->hint,
            'required' => $this->required,
            'default' => $this->getDefault(),
            'show_when' => $this->showWhen,
            ...$this->details(),
        ];
    }

    /**
     * The Laravel validation rules for this field at the given path, keyed by path.
     *
     * @return array<string, list<mixed>>
     */
    abstract public function rules(string $path): array;

    /**
     * The Laravel validation rules for this field at the given path with the value it holds: the rules() of the field,
     * only a list differs, whose items each show their own fields.
     *
     * @return array<string, list<mixed>>
     */
    public function rulesFor(string $path, mixed $value): array
    {
        return $this->rules($path);
    }

    /**
     * The labels for the validation messages, keyed by path.
     *
     * @return array<string, string>
     */
    public function attributes(string $path): array
    {
        return [$path => $this->getLabel()];
    }

    /**
     * The value to validate when an editor changes this field: by default the new value replaces the stored one.
     *
     * @param  mixed  $stored  the stored value, null when there is none
     * @param  mixed  $value  the value the editor sends
     */
    public function merge(mixed $stored, mixed $value): mixed
    {
        return $value;
    }

    /**
     * The value an editor who does not choose the level of a heading sends, with the levels as stored: only a heading
     * has a level (also in a list), every other field gives the value back.
     *
     * @param  mixed  $stored  the stored value in its current form, null when there is none
     * @param  mixed  $value  the value the editor sends
     */
    public function keepLevel(mixed $stored, mixed $value): mixed
    {
        return $value;
    }

    /**
     * The value as it is stored, after validation.
     */
    public function normalize(mixed $value): mixed
    {
        return $value;
    }

    /**
     * The stored value with what it hides left empty: only a list hides something, the fields a choice in an item
     * hides (Items); every other field gives the value back. The field itself is hidden by its strip.
     */
    public function shown(mixed $value): mixed
    {
        return $value;
    }

    /**
     * The value as the site renders it, from the stored value: what a view or a front-end component gets.
     *
     * @param  MediaFiles|null  $media  the files of the library the strip uses (FindMedia); an image renders as null without them
     * @param  LinkDestinations|null  $links  the destinations of the links of the page (FindLinks); a link to one renders as null without them
     */
    public function render(mixed $value, ?MediaFiles $media = null, ?LinkDestinations $links = null): mixed
    {
        return $value;
    }

    /**
     * The ids of the files of the media library a stored value holds, each once: an image its file, a list the files
     * of its items. Fields without a file hold none.
     *
     * @return list<int>
     */
    final public function media(mixed $value): array
    {
        return array_values(array_unique(array_values($this->places($value, $this->key))));
    }

    /**
     * The files of the media library a stored value holds, by the path of their place: an image its file at the path
     * it gets, a list the files of its items by the id of the item ("kaarten.{id}.foto"), so a place stays the same
     * when the item moves. Fields without a file hold none. It is the one place that says which values are files; the
     * usage of the media library is built from it.
     *
     * @param  string  $path  the path of this field in the strip
     * @return array<string, int>
     */
    public function places(mixed $value, string $path): array
    {
        return [];
    }

    /**
     * The links a stored value holds, each at the path of its place with the text it has there: a link its value at
     * the path it gets, a button the link at ".link" with its text, a list the links of its items by the id of the item
     * ("kaarten.{id}.gaat_naar"). Fields without a link hold none. It is the one place that says which values are
     * links; the usage of links is built from it.
     *
     * @param  string  $path  the path of this field in the strip
     * @param  string|null  $summary  the summary of the item or strip the field is in: the text of a link field there
     * @return list<LinkPlace>
     */
    public function linkPlaces(mixed $value, string $path, ?string $summary): array
    {
        return [];
    }

    /**
     * The stored value with every link it holds given to the map: what ResolveLinks makes of it. Fields without a
     * link stay as they are, and so does everything around a link.
     *
     * @param  Closure(array<mixed>): array<mixed>  $map
     */
    public function mapLinks(mixed $value, Closure $map): mixed
    {
        return $value;
    }

    /**
     * The levels of the headings a visitor gets from a stored value, as render() gives them: a heading its level ("h1"
     * to "h6", or "span" at "Geen kop"), none without a text; a list those of its items in order. Fields that are no
     * heading give none.
     *
     * @return list<string>
     */
    public function headingLevels(mixed $value): array
    {
        return [];
    }

    /**
     * The labels that name a place in this field, from the rest of its path after its key: the label of the field
     * itself without a rest. A list names an item by its label and its number in the stored value. Null when the rest
     * is no place in it.
     *
     * @param  list<string>  $rest
     * @param  mixed  $value  the stored value of the field, where a list finds the number of an item
     * @return list<string>|null
     */
    public function placeLabels(array $rest, mixed $value): ?array
    {
        return $rest === [] ? [$this->getLabel()] : null;
    }

    /**
     * The text of the item a place in this field is in, to write the alt text of an image there from (the screen
     * Alt-teksten): only a list knows its items, so every other field has none and the strip speaks for itself.
     *
     * @param  list<string>  $rest  the path of the place after this field
     * @param  mixed  $value  the stored value of the field
     */
    public function textAround(array $rest, mixed $value): ?string
    {
        return null;
    }

    /**
     * The value as a short text for the lists of the CMS (the opbouw of a page, what is on a page), or null when the
     * field holds nothing to show there. Fields with text or a number say something; a link or a choice stays silent.
     */
    public function summary(mixed $value): ?string
    {
        return null;
    }

    /**
     * The running text of a stored value as plain text, a paragraph per line, or null when the field holds none: the
     * text a description in Google can be taken from (SuggestPageDescription). Only a long text and a rich text hold
     * running text; a short text, a heading or a list does not.
     */
    public function prose(mixed $value): ?string
    {
        return null;
    }

    /**
     * What a type adds to its description.
     *
     * @return array<string, mixed>
     */
    protected function details(): array
    {
        return [];
    }

    /**
     * The lines of a text with text in them, each on one line without the spaces around it, joined by line breaks; null
     * when no line holds text.
     */
    protected static function paragraphs(string $text): ?string
    {
        $lines = array_values(array_filter(
            array_map(self::line(...), preg_split('/\R/u', $text) ?: []),
            static fn (?string $line): bool => $line !== null,
        ));

        return $lines === [] ? null : implode("\n", $lines);
    }

    /**
     * A text on one line without the spaces around it, or null when nothing is left.
     */
    protected static function line(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $line = trim((string) preg_replace('/\s+/u', ' ', $value));

        return $line === '' ? null : $line;
    }

    /**
     * @return 'required'|'nullable'
     */
    protected function presence(): string
    {
        return $this->required ? 'required' : 'nullable';
    }
}
