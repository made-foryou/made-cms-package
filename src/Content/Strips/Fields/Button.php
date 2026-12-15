<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips\Fields;

use Closure;
use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\LinkPlace;
use Made\CmsPackage\Content\Data\MediaFiles;
use Made\CmsPackage\Content\Enums\LinkTextSource;

/**
 * A button: a text and a link, stored as {"text": "…", "link": {…}}.
 */
final class Button extends Field
{
    public static function make(string $key): self
    {
        return new self($key);
    }

    public function type(): string
    {
        return 'button';
    }

    protected function details(): array
    {
        return [
            'parts' => [
                'text' => (string) __('made-cms-package::strips.button.text'),
                'link' => (string) __('made-cms-package::strips.button.link'),
            ],
        ];
    }

    public function summary(mixed $value): ?string
    {
        return is_array($value) ? self::line($value['text'] ?? null) : null;
    }

    public function rules(string $path): array
    {
        return [
            $path => [$this->presence(), 'array:text,link'],
            "{$path}.text" => ["required_with:{$path}", 'string', 'max:'.Text::MAX_LENGTH],
            "{$path}.link" => ["required_with:{$path}", Link::SHAPE, Link::target()],
        ];
    }

    public function attributes(string $path): array
    {
        return [
            $path => $this->getLabel(),
            "{$path}.text" => (string) __('made-cms-package::strips.button.text'),
            "{$path}.link" => (string) __('made-cms-package::strips.button.link'),
        ];
    }

    public function normalize(mixed $value): mixed
    {
        if (! is_array($value) || ! array_key_exists('link', $value)) {
            return $value;
        }

        $value['link'] = Link::normalizeTarget($value['link']);

        return $value;
    }

    /**
     * The link of the button, with the text of the button as its text; without a text, the summary around it or the
     * label of the field, as a link field has.
     */
    public function linkPlaces(mixed $value, string $path, ?string $summary): array
    {
        if (! is_array($value) || ! is_array($value['link'] ?? null)) {
            return [];
        }

        $text = self::line($value['text'] ?? null);

        return [new LinkPlace(
            "{$path}.link",
            $value['link'],
            $text ?? $summary ?? $this->getLabel(),
            match (true) {
                $text !== null => LinkTextSource::Button,
                $summary !== null => LinkTextSource::Summary,
                default => LinkTextSource::Label,
            },
        )];
    }

    /**
     * Its link has no name of its own: an editor knows the place as the button.
     */
    public function placeLabels(array $rest, mixed $value): ?array
    {
        return $rest === ['link'] ? [$this->getLabel()] : parent::placeLabels($rest, $value);
    }

    public function mapLinks(mixed $value, Closure $map): mixed
    {
        if (is_array($value) && is_array($value['link'] ?? null)) {
            $value['link'] = $map($value['link']);
        }

        return $value;
    }

    /**
     * A button as its text and its link (Link::rendered()); without a text or a link a visitor can open there is no
     * button to show.
     *
     * @return array{text: string, link: array{href: string, target: string|null, rel: string|null}}|null
     */
    public function render(mixed $value, ?MediaFiles $media = null, ?LinkDestinations $links = null): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $text = $value['text'] ?? null;
        $link = Link::rendered($value['link'] ?? null, $links);

        if (! is_string($text) || $text === '' || $link === null) {
            return null;
        }

        return ['text' => $text, 'link' => $link];
    }
}
