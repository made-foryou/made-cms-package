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
 * Text with a fixed set of markup: paragraphs, bold, italic, links and lists, and tables when it takes them.
 *
 * It is stored as cleaned HTML and cleaned again when it renders, so every stack prints it as it is. Common text
 * markup outside the set (divs, spans, tables it does not take …) loses its tags but keeps its text; everything else,
 * such as scripts, styles and embeds, disappears with its content. A heading becomes a paragraph with its words. A
 * table it takes has the one shape RichTextParser gives it.
 */
final class RichText extends Field
{
    public const int MAX_LENGTH = 65535;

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
     * One sanitizer without tables (false) and one with them (true), each made once.
     *
     * @var array<int, HtmlSanitizer>
     */
    private static array $sanitizers = [];

    private bool $tables = false;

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

    protected function details(): array
    {
        return ['max_length' => self::MAX_LENGTH, 'tables' => $this->tables];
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
     * What a heading of each level becomes: a paragraph.
     *
     * @return array<string, string>
     */
    public function headingMap(): array
    {
        return array_fill_keys(self::HEADINGS, 'p');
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
        $tables = $this->tables;

        if (array_key_exists((int) $tables, self::$sanitizers)) {
            return self::$sanitizers[(int) $tables];
        }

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
            if (! $tables || ! in_array($element, self::TABLE, true)) {
                $config = $config->blockElement($element);
            }
        }

        foreach ($tables ? self::TABLE : [] as $element) {
            $config = $config->allowElement($element);
        }

        $parser = new RichTextParser($tables, [...self::KEEP_TEXT_OF, 'a', 'em', 'strong'], $this->headingMap());

        return self::$sanitizers[(int) $tables] = new HtmlSanitizer($config, $parser);
    }
}
