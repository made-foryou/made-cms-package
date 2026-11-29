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
 */
final class Heading extends Field
{
    /**
     * Every level a heading can have, in order.
     */
    public const array TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'span'];

    private string $tag = 'h2';

    /**
     * @var list<string>
     */
    private array $tags = self::TAGS;

    private bool $emphasis = false;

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

    public function getTag(): string
    {
        return $this->tag;
    }

    /**
     * The levels to choose from in the order of TAGS; a level that is no tag comes last, for the catalogue to refuse.
     *
     * @return list<string>
     */
    public function getTags(): array
    {
        $order = array_flip(self::TAGS);
        $tags = $this->tags;

        usort($tags, static fn (string $a, string $b): int => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX));

        return $tags;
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
     * default level, whether its text has emphasis and the label of the text in the side panel.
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
        return [
            $path => [$this->presence(), 'array:text,tag'],
            "{$path}.text" => [$this->required ? "required_with:{$path}" : 'nullable', 'string', 'max:'.Text::MAX_LENGTH],
            "{$path}.tag" => ['nullable', 'string', Rule::in($this->getTags())],
        ];
    }

    public function attributes(string $path): array
    {
        return [
            $path => $this->getLabel(),
            "{$path}.text" => $this->getLabel(),
            "{$path}.tag" => (string) __('made-cms-package::strips.heading.tag'),
        ];
    }

    /**
     * The heading with the level it has stored, or the default level when nothing is stored. An emptied heading keeps
     * a level that is not the default level, so emptying it and typing again never changes the level either. Anything
     * else is left for the validation to refuse.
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
     * Exactly a text and a level: a former text gets the default level, and so does a level that is missing,
     * unknown or no longer one of the levels to choose from. Without a text, a heading at the default level is
     * nothing (null); another level stays, so a level chosen before the text is typed is kept.
     */
    public function normalize(mixed $value): mixed
    {
        if (is_string($value)) {
            $value = ['text' => $value];
        }

        if (! is_array($value)) {
            return $value;
        }

        $text = is_string($value['text'] ?? null) && $value['text'] !== '' ? $value['text'] : null;
        $tag = $value['tag'] ?? null;
        $tag = is_string($tag) && in_array($tag, $this->tags, true) && in_array($tag, self::TAGS, true) ? $tag : $this->tag;

        return $text === null && $tag === $this->tag ? null : ['text' => $text, 'tag' => $tag];
    }

    /**
     * The heading as its text and level; without a text there is no heading to show.
     *
     * @return array{text: string, tag: string}|null
     */
    public function render(mixed $value, ?MediaFiles $media = null, ?LinkDestinations $links = null): ?array
    {
        $value = $this->normalize($value);

        if (! is_array($value) || $value['text'] === null) {
            return null;
        }

        return ['text' => $value['text'], 'tag' => $value['tag']];
    }

    public function headingLevels(mixed $value): array
    {
        $heading = $this->render($value);

        return $heading === null ? [] : [$heading['tag']];
    }
}
