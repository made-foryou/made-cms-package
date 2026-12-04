<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips\Fields;

use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Data\MediaFiles;
use Made\CmsPackage\Content\Strips\RichTextParser;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Text with a fixed set of markup: paragraphs, bold, italic, links and lists, and sub-headings and tables when it
 * takes them.
 *
 * It is stored as cleaned HTML and cleaned again when it renders, so every stack prints it as it is. Common text
 * markup outside the set (divs, spans, tables it does not take …) loses its tags but keeps its text; everything else,
 * such as scripts, styles and embeds, disappears with its content. A heading becomes a sub-heading it takes, or else a
 * paragraph, with its words (headingMap()). A table it takes has the one shape RichTextParser gives it.
 */
final class RichText extends Field
{
    public const int MAX_LENGTH = 65535;

    /**
     * Every level a sub-heading can have: the page has its own h1.
     */
    public const array LEVELS = ['h2', 'h3', 'h4', 'h5', 'h6'];

    /**
     * Elements whose tags are removed while their text stays, e.g. when pasting from Word or another site.
     */
    private const array KEEP_TEXT_OF = [
        'abbr', 'address', 'article', 'aside', 'b', 'blockquote', 'br', 'caption', 'center', 'cite',
        'code', 'dd', 'div', 'dl', 'dt', 'figcaption', 'figure', 'font', 'footer', 'h1', 'h2', 'h3',
        'h4', 'h5', 'h6', 'header', 'i', 'label', 'main', 'mark', 'nav', 'pre', 'q', 's', 'section',
        'small', 'span', 'sub', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'time', 'tr', 'u',
    ];

    /**
     * The elements of a table it takes; they are left out of KEEP_TEXT_OF then, since blocking one undoes allowing it.
     */
    private const array TABLE = ['table', 'tbody', 'td', 'th', 'thead', 'tr'];

    /**
     * Every level a heading in pasted or stored markup may have.
     */
    private const array HEADINGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    /**
     * Tags that end a block of the text: in its summary and running text they separate the words around them.
     */
    private const string ENDS_BLOCK = '/<(?:\/?(?:p|li|ul|ol|h[1-6])|br)\b[^>]*>/i';

    /**
     * One sanitizer per combination of tables and sub-heading levels, each made once.
     *
     * @var array<string, HtmlSanitizer>
     */
    private static array $sanitizers = [];

    private bool $tables = false;

    /**
     * @var list<string>|null
     */
    private ?array $headings = null;

    public static function make(string $key): self
    {
        return new self($key);
    }

    public function type(): string
    {
        return 'rich_text';
    }

    /**
     * Lets an editor make tables in the text: a header row, rows and columns, with text, bold, italic and links in a
     * cell.
     */
    public function tables(bool $tables = true): self
    {
        $field = clone $this;
        $field->tables = $tables;

        return $field;
    }

    public function hasTables(): bool
    {
        return $this->tables;
    }

    /**
     * Lets an editor make sub-headings at these levels, h2 to h6. A heading at another level, pasted or stored, becomes
     * one of them (headingMap()).
     *
     * @param  list<string>  $levels
     */
    public function headings(array $levels): self
    {
        $field = clone $this;
        $field->headings = array_values(array_unique($levels));

        return $field;
    }

    /**
     * The levels of its sub-headings from high to low, a level that is no heading last for the catalogue to refuse;
     * null when it takes no sub-headings.
     *
     * @return list<string>|null
     */
    public function getHeadings(): ?array
    {
        if ($this->headings === null) {
            return null;
        }

        $order = array_flip(self::HEADINGS);
        $levels = $this->headings;

        usort($levels, static fn (string $a, string $b): int => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX));

        return $levels;
    }

    public function hasHeadings(): bool
    {
        return $this->levels() !== [];
    }

    /**
     * What a heading of each level becomes, the one rule for it: the first level it takes at or below its own, or else
     * its lowest; a paragraph when it takes no sub-headings. The parser applies it, the side panel gets it.
     *
     * @return array<string, string>
     */
    public function headingMap(): array
    {
        $levels = $this->levels();
        $map = [];

        foreach (self::HEADINGS as $heading) {
            $map[$heading] = $levels === []
                ? 'p'
                : array_find($levels, static fn (string $level): bool => $level >= $heading) ?? $levels[count($levels) - 1];
        }

        return $map;
    }

    /**
     * Whether it takes tables, the blocks an editor chooses from (a paragraph and each level, empty without
     * sub-headings) and what a heading becomes.
     */
    protected function details(): array
    {
        return [
            'max_length' => self::MAX_LENGTH,
            'tables' => $this->tables,
            'blocks' => $this->blocks(),
            'heading_map' => $this->headingMap(),
        ];
    }

    /**
     * @return list<array{value: string, label: string, level: string|null}>
     */
    private function blocks(): array
    {
        $levels = $this->levels();

        if ($levels === []) {
            return [];
        }

        $blocks = [['value' => 'p', 'label' => (string) __('made-cms-package::strips.rich_text.paragraph'), 'level' => null]];

        foreach ($levels as $index => $level) {
            $blocks[] = [
                'value' => $level,
                'label' => (string) __('made-cms-package::strips.rich_text.'.($index === 0 ? 'heading' : 'subheading')),
                'level' => (string) __('made-cms-package::strips.heading.tags.'.$level),
            ];
        }

        return $blocks;
    }

    /**
     * The levels of its sub-headings it can have, from high to low.
     *
     * @return list<string>
     */
    private function levels(): array
    {
        return array_values(array_intersect(self::LEVELS, $this->headings ?? []));
    }

    /**
     * The text without its markup; blocks and line breaks become spaces. A table is no running text, so it is left out.
     */
    public function summary(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $text = strip_tags((string) preg_replace(self::ENDS_BLOCK, ' ', $this->withoutTables($value, ' ')));

        return self::line(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * The text without its markup, every block and line break on a line of its own. A table is no running text, so it
     * is left out.
     */
    public function prose(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $text = strip_tags((string) preg_replace(self::ENDS_BLOCK, "\n", $this->withoutTables($value, "\n")));

        return self::paragraphs(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public function rules(string $path): array
    {
        return [$path => [$this->presence(), 'string', 'max:'.self::MAX_LENGTH]];
    }

    public function normalize(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return $this->sanitizer()->sanitize($value);
    }

    /**
     * The stored HTML cleaned once more, because not every value passed normalize(): a seeder or an import writes the
     * strips directly, a field may have been another type before, and a default is never stored. A value that is not
     * a string renders as nothing. Cleaning stays the last step of rendering, also when links get their address here.
     */
    public function render(mixed $value, ?MediaFiles $media = null, ?LinkDestinations $links = null): ?string
    {
        return is_string($value) ? $this->sanitizer()->sanitize($value) : null;
    }

    /**
     * The HTML with every table in its place replaced by the separator; only a field that takes tables stores them.
     */
    private function withoutTables(string $html, string $separator): string
    {
        return $this->tables ? (string) preg_replace('/<table\b.*?<\/table\s*>/is', $separator, $html) : $html;
    }

    private function sanitizer(): HtmlSanitizer
    {
        $levels = $this->levels();
        $key = ($this->tables ? 'tables' : 'text').':'.implode(',', $levels);

        if (array_key_exists($key, self::$sanitizers)) {
            return self::$sanitizers[$key];
        }

        // Blocking an element it allows would undo allowing it.
        $allowed = [...($this->tables ? self::TABLE : []), ...$levels];

        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Drop)
            ->allowElement('p')
            ->allowElement('strong')
            ->allowElement('em')
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('a', ['href'])
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            // The validation limits the length. Cleaning makes a text longer (' becomes &#039;), so a limit here
            // would cut the end off a stored text when it renders.
            ->withMaxInputLength(-1);

        foreach (self::KEEP_TEXT_OF as $element) {
            if (! in_array($element, $allowed, true)) {
                $config = $config->blockElement($element);
            }
        }

        foreach ($allowed as $element) {
            $config = $config->allowElement($element);
        }

        $parser = new RichTextParser($this->tables, [...self::KEEP_TEXT_OF, 'a', 'em', 'strong'], $this->headingMap());

        return self::$sanitizers[$key] = new HtmlSanitizer($config, $parser);
    }
}
