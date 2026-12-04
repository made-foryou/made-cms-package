<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips\Fields;

use Illuminate\Validation\Rule;
use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\MediaFiles;
use Made\CmsPackage\Content\Strips\Emphasis;

/**
 * A heading: a text with its level, stored and rendered as {"text": "…", "tag": "h2"}.
 *
 * The level is the element the site prints, h1 to h6, or "span" for a text that is no heading for search engines.
 * The developer gives the level of the design (tag(), h2 by default) and may limit the levels to choose from (tags()).
 * A text stored before the field became a heading (a former Text) counts as that text with the default level.
 * With emphasis() an editor marks a word of the text with asterisks, as in a Text.
 *
 * With styles() the heading also has a style, how it looks on the site, apart from its level: {"text", "tag",
 * "style"}. The site styles the heading by its style, so a text can look like an h1 while search engines read no
 * heading. The default style is style(), else the default level.
 */
final class Heading extends Field
{
    /**
     * Every level a heading can have, in order.
     */
    public const array TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'span'];

    /**
     * Every style a heading can have, in order: the look of a heading at a level, so never "span".
     */
    public const array STYLES = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    private string $tag = 'h2';

    /**
     * @var list<string>
     */
    private array $tags = self::TAGS;

    private bool $emphasis = false;

    /**
     * The styles to choose from; null without styles().
     *
     * @var list<string>|null
     */
    private ?array $styles = null;

    private ?string $style = null;

    public static function make(string $key): self
    {
        return new self($key);
    }

    /**
     * Whether a word between asterisks is emphasis: the side panel says so, and watching along shows it as an <em>.
     */
    public function emphasis(bool $emphasis = true): self
    {
        $field = clone $this;
        $field->emphasis = $emphasis;

        return $field;
    }

    public function hasEmphasis(): bool
    {
        return $this->emphasis;
    }

    /**
     * The level of the design: what a new heading, or a text without a level, gets.
     */
    public function tag(string $tag): self
    {
        $field = clone $this;
        $field->tag = $tag;

        return $field;
    }

    /**
     * The levels an editor may choose from.
     *
     * @param  list<string>  $tags
     */
    public function tags(array $tags): self
    {
        $field = clone $this;
        $field->tags = array_values(array_unique($tags));

        return $field;
    }

    /**
     * The styles an editor may choose from; without them the heading has no style.
     *
     * @param  list<string>  $styles
     */
    public function styles(array $styles): self
    {
        $field = clone $this;
        $field->styles = array_values(array_unique($styles));

        return $field;
    }

    /**
     * The style of the design, when it is not the look of the default level.
     */
    public function style(string $style): self
    {
        $field = clone $this;
        $field->style = $style;

        return $field;
    }

    public function getTag(): string
    {
        return $this->tag;
    }

    public function hasStyles(): bool
    {
        return $this->styles !== null;
    }

    /**
     * The style a new heading, or a heading stored without one, gets.
     */
    public function getStyle(): string
    {
        return $this->style ?? $this->tag;
    }

    /**
     * Whether style() was given, which only means something with styles().
     */
    public function hasOwnStyle(): bool
    {
        return $this->style !== null;
    }

    /**
     * The levels to choose from in the order of TAGS; a level that is no tag comes last, for the catalogue to refuse.
     *
     * @return list<string>
     */
    public function getTags(): array
    {
        return self::ordered($this->tags);
    }

    /**
     * The styles to choose from in the order of STYLES; a style that is none comes last, for the catalogue to refuse.
     *
     * @return list<string>
     */
    public function getStyles(): array
    {
        return self::ordered($this->styles ?? []);
    }

    /**
     * The default as a text with its level, also when it is given as a text, so it does not matter whether
     * default() comes before or after tag().
     */
    public function getDefault(): mixed
    {
        return $this->normalize($this->default);
    }

    public function type(): string
    {
        return 'heading';
    }

    /**
     * The levels as a list of {value, label, description} (what a level means for the structure of the page), the
     * default level, the styles the same way (what a style looks like; none without styles()) with the default style,
     * whether its text has emphasis and the label of the text in the side panel.
     */
    protected function details(): array
    {
        return [
            'max_length' => Text::MAX_LENGTH,
            'emphasis' => $this->emphasis,
            'tag' => $this->tag,
            'tags' => array_map(static fn (string $tag): array => [
                'value' => $tag,
                'label' => (string) __('made-cms-package::strips.heading.tags.'.$tag),
                'description' => (string) __('made-cms-package::strips.heading.descriptions.'.$tag),
            ], $this->getTags()),
            'style' => $this->hasStyles() ? $this->getStyle() : null,
            'styles' => array_map(static fn (string $style): array => [
                'value' => $style,
                'label' => (string) __('made-cms-package::strips.heading.tags.'.$style),
                'description' => (string) __('made-cms-package::strips.heading.style_description', ['style' => __('made-cms-package::strips.heading.tags.'.$style)]),
            ], $this->getStyles()),
            'parts' => [
                'text' => (string) __('made-cms-package::strips.heading.text'),
            ],
        ];
    }

    /**
     * The text on one line, without the asterisks of its emphasis.
     */
    public function summary(mixed $value): ?string
    {
        $text = is_array($value) ? ($value['text'] ?? null) : $value;

        return self::line($this->emphasis && is_string($text) ? Emphasis::plain($text) : $text);
    }

    public function rules(string $path): array
    {
        $rules = [
            $path => [$this->presence(), $this->hasStyles() ? 'array:text,tag,style' : 'array:text,tag'],
            "{$path}.text" => [$this->required ? "required_with:{$path}" : 'nullable', 'string', 'max:'.Text::MAX_LENGTH],
            "{$path}.tag" => ['nullable', 'string', Rule::in($this->getTags())],
        ];

        if ($this->hasStyles()) {
            $rules["{$path}.style"] = ['nullable', 'string', Rule::in($this->getStyles())];
        }

        return $rules;
    }

    public function attributes(string $path): array
    {
        $attributes = [
            $path => $this->getLabel(),
            "{$path}.text" => $this->getLabel(),
            "{$path}.tag" => (string) __('made-cms-package::strips.heading.tag'),
        ];

        if ($this->hasStyles()) {
            $attributes["{$path}.style"] = (string) __('made-cms-package::strips.heading.style');
        }

        return $attributes;
    }

    /**
     * The heading with the level it has stored, or the default level when nothing is stored. An emptied heading keeps
     * a level that is not the default level, so emptying it and typing again never changes the level either. Anything
     * else is left for the validation to refuse. The style is no level: it comes as the editor sent it.
     */
    public function keepLevel(mixed $stored, mixed $value): mixed
    {
        $stored = $this->normalize($stored);
        $tag = is_array($stored) ? $stored['tag'] : $this->tag;

        if ($value === null) {
            return $tag === $this->tag ? null : ['text' => null, 'tag' => $tag];
        }

        return is_array($value) ? [...$value, 'tag' => $tag] : $value;
    }

    /**
     * Exactly a text and a level, and with styles() a style: a former text gets the default level, and so does a
     * level that is missing, unknown or no longer one of the levels to choose from; the style likewise gets the
     * default style, so a heading stored before the styles keeps the look of the design. Without a text, a heading at
     * the default level and style is nothing (null); another level or style stays, so a choice made before the text is
     * typed is kept.
     */
    public function normalize(mixed $value): mixed
    {
        return is_string($value) || is_array($value) ? $this->shaped($value) : $value;
    }

    /**
     * The heading as its text and level, and with styles() its style; without a text there is no heading to show.
     *
     * @return array{text: string, tag: string, style?: string}|null
     */
    public function render(mixed $value, ?MediaFiles $media = null, ?LinkDestinations $links = null): ?array
    {
        $heading = is_string($value) || is_array($value) ? $this->shaped($value) : null;

        return $heading === null || $heading['text'] === null ? null : [...$heading, 'text' => $heading['text']];
    }

    public function headingLevels(mixed $value): array
    {
        $heading = $this->render($value);

        return $heading === null ? [] : [$heading['tag']];
    }

    /**
     * A text or a heading in its stored form.
     *
     * @param  string|array<array-key, mixed>  $value
     * @return array{text: ?string, tag: string, style?: string}|null
     */
    private function shaped(string|array $value): ?array
    {
        if (is_string($value)) {
            $value = ['text' => $value];
        }

        $text = is_string($value['text'] ?? null) && $value['text'] !== '' ? $value['text'] : null;
        $tag = self::oneOf($value['tag'] ?? null, $this->tags, self::TAGS) ?? $this->tag;

        if (! $this->hasStyles()) {
            return $text === null && $tag === $this->tag ? null : ['text' => $text, 'tag' => $tag];
        }

        $style = self::oneOf($value['style'] ?? null, $this->getStyles(), self::STYLES) ?? $this->getStyle();

        return $text === null && $tag === $this->tag && $style === $this->getStyle() ? null : ['text' => $text, 'tag' => $tag, 'style' => $style];
    }

    /**
     * The values in the order of the known ones; a value that is not known comes last.
     *
     * @param  list<string>  $values
     * @return list<string>
     */
    private static function ordered(array $values): array
    {
        $order = array_flip(self::TAGS);

        usort($values, static fn (string $a, string $b): int => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX));

        return $values;
    }

    /**
     * The value when the developer offers it and it is known, else null.
     *
     * @param  list<string>  $offered
     * @param  list<string>  $known
     */
    private static function oneOf(mixed $value, array $offered, array $known): ?string
    {
        return is_string($value) && in_array($value, $offered, true) && in_array($value, $known, true) ? $value : null;
    }
}
