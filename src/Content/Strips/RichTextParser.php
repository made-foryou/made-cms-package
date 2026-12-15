<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips;

use Closure;
use Dom\Document;
use Dom\Element;
use Dom\Node;
use Dom\Text;
use Symfony\Component\HtmlSanitizer\Parser\NativeParser;
use Symfony\Component\HtmlSanitizer\Parser\ParserInterface;

/**
 * Reads rich text for the sanitizer of RichText and takes out what the sanitizer cannot handle on its own.
 *
 * Markup nested deeper than MAX_DEPTH keeps only its text: the sanitizer follows the tree recursively, and a few
 * thousand levels exhaust the stack of PHP. A link starting with two slashes leads to another site while it looks like
 * an address on the site, so it loses its address.
 *
 * For a field that takes tables it gives every table the one shape it keeps: a header row in a thead when its first
 * row was one (in a thead, or header cells only) and other rows follow, then the rows in a tbody, each a row of
 * cells; a footer becomes its last rows and a caption a paragraph before it. A cell holds words with bold, italic
 * and links: its blocks and line breaks become spaces, a table in it its words. A table without a cell disappears.
 * Rows keep their own length: making them as long as the longest could turn a short text into a huge one.
 *
 * A heading becomes the element its level maps to, a sub-heading the field takes or a paragraph, holding its words
 * with bold, italic and links: blocks in it become spaces and its attributes go. A heading without words disappears,
 * and one inside a list, a link, bold or italic keeps only its words where it stands.
 *
 * Last it gives every link the attributes RichTextLinks says, so the sanitizer still cleans what they hold. A link
 * that gets none, one without words and one inside another link become what is in them.
 */
final readonly class RichTextParser implements ParserInterface
{
    public const int MAX_DEPTH = 100;

    /**
     * Elements that end the words before them; in a cell they become spaces.
     */
    private const array ENDS_WORDS = [
        'address', 'article', 'aside', 'blockquote', 'br', 'caption', 'dd', 'div', 'dl', 'dt', 'figcaption',
        'figure', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'li', 'main', 'nav', 'ol', 'p', 'pre',
        'section', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr', 'ul',
    ];

    /**
     * Elements in which a heading keeps only its words: a block of its own cannot stand there.
     */
    private const string HOLDS_WORDS_ONLY = 'li, ul, ol, a, strong, em';

    private NativeParser $parser;

    /**
     * @param  list<string>  $keepsText  with tables: the elements whose text the sanitizer keeps; in a cell every other
     *                                   element goes with its text before the words of the cell are trimmed; the
     *                                   same holds for the words of a heading
     * @param  array<string, string>  $headings  h1 to h6 => the element a heading of that level becomes; empty leaves
     *                                           headings to the sanitizer
     * @param  (Closure(Element): (array<string, string>|null))|null  $links  the attributes of a link, null for none;
     *                                                                        without it links stay as they are
     */
    public function __construct(
        private bool $tables = false,
        private array $keepsText = [],
        private array $headings = [],
        private ?Closure $links = null,
    ) {
        $this->parser = new NativeParser;
    }

    public function parse(string $html, string $context = 'body'): ?Node
    {
        $root = $this->parser->parse($html, $context);

        if (! $root instanceof Node) {
            return null;
        }

        // Walks the tree with a list of its own instead of recursion, for the same reason as the limit.
        $open = [[$root, 0]];

        while ($open !== []) {
            [$node, $depth] = array_pop($open);
            $child = $node->firstChild;

            while ($child instanceof Node) {
                $next = $child->nextSibling;

                if ($child instanceof Element && $depth >= self::MAX_DEPTH) {
                    // Unwrapped from the top, so only empty elements are removed: PHP frees a removed tree
                    // recursively too. Its children take its place and are looked at next.
                    $next = $child->firstChild ?? $next;
                    $child->replaceWith(...iterator_to_array($child->childNodes));
                } elseif ($child instanceof Element) {
                    if ($child->localName === 'a' && preg_match('~^[\x00-\x20]*[/\\\\]{2}~', $child->getAttribute('href') ?? '') === 1) {
                        $child->removeAttribute('href');
                    }

                    $open[] = [$child, $depth + 1];
                }

                $child = $next;
            }
        }

        if ($this->tables && $root instanceof Element) {
            foreach (iterator_to_array($root->querySelectorAll('table')) as $table) {
                // A table in a cell of another one became words when that one was shaped.
                if ($table->parentNode !== null) {
                    $this->shape($table);
                }
            }
        }

        if ($this->headings !== [] && $root instanceof Element) {
            $this->shapeHeadings($root);
        }

        if ($this->links instanceof Closure && $root instanceof Element) {
            $this->shapeLinks($root, $this->links);
        }

        return $root;
    }

    /**
     * Gives every link its new attributes, and only those.
     *
     * @param  Closure(Element): (array<string, string>|null)  $links
     */
    private function shapeLinks(Element $root, Closure $links): void
    {
        foreach (iterator_to_array($root->querySelectorAll('a')) as $link) {
            $attributes = $this->holdsWords($link) && $link->parentElement?->closest('a') === null ? $links($link) : null;

            if ($attributes === null) {
                $link->replaceWith(...iterator_to_array($link->childNodes));

                continue;
            }

            foreach ($link->getAttributeNames() as $name) {
                $link->removeAttribute($name);
            }

            foreach ($attributes as $name => $value) {
                $link->setAttribute($name, $value);
            }
        }
    }

    private function holdsWords(Element $element): bool
    {
        return preg_match('/[^\s\x{a0}]/u', $element->textContent ?? '') === 1;
    }

    /**
     * Gives every heading the element its level maps to. Runs after the tables, so a heading in a cell is words already.
     */
    private function shapeHeadings(Element $root): void
    {
        foreach (iterator_to_array($root->querySelectorAll(implode(', ', array_keys($this->headings)))) as $heading) {
            // A heading inside another one became words of that one.
            if ($heading->parentNode === null) {
                continue;
            }

            if ($heading->parentElement?->closest(self::HOLDS_WORDS_ONLY) !== null) {
                $heading->replaceWith(...iterator_to_array($heading->childNodes));

                continue;
            }

            $this->keepWords($heading);

            if (! $this->holdsWords($heading)) {
                $heading->remove();

                continue;
            }

            $shaped = $heading->ownerDocument?->createElement($this->headings[$heading->localName] ?? 'p');

            if ($shaped instanceof Element) {
                $shaped->append(...iterator_to_array($heading->childNodes));
                $heading->replaceWith($shaped);
            }
        }
    }

    private function shape(Element $table): void
    {
        $document = $table->ownerDocument;

        if ($document === null) {
            return;
        }

        $head = [];
        $rows = [];
        $foot = [];

        // A thead shows at the top and a tfoot at the bottom, wherever they stand in the markup.
        foreach ($this->childElementsOf($table) as $part) {
            if ($part->localName === 'caption') {
                $this->paragraphBefore($document, $table, $part);
            } elseif ($part->localName === 'thead') {
                array_push($head, ...$this->rowsOf($part));
            } elseif ($part->localName === 'tbody') {
                array_push($rows, ...$this->rowsOf($part));
            } elseif ($part->localName === 'tfoot') {
                array_push($foot, ...$this->rowsOf($part));
            }
        }

        $all = array_values(array_filter([...$head, ...$rows, ...$foot], fn (Element $row): bool => $this->cellsOf($row) !== []));

        if ($all === []) {
            $table->remove();

            return;
        }

        $shaped = $document->createElement('table');
        $first = $all[0];

        if (count($all) > 1 && (in_array($first, $head, true) || $this->holdsHeaderCellsOnly($first))) {
            $header = $document->createElement('thead');
            $header->append($this->row($document, $first, 'th'));
            $shaped->append($header);
            array_shift($all);
        }

        $body = $document->createElement('tbody');

        foreach ($all as $row) {
            $body->append($this->row($document, $row, 'td'));
        }

        $shaped->append($body);
        $table->replaceWith($shaped);
    }

    /**
     * @return list<Element>
     */
    private function rowsOf(Element $group): array
    {
        return array_values(array_filter($this->childElementsOf($group), static fn (Element $child): bool => $child->localName === 'tr'));
    }

    /**
     * @return list<Element>
     */
    private function cellsOf(Element $row): array
    {
        return array_values(array_filter(
            $this->childElementsOf($row),
            static fn (Element $child): bool => $child->localName === 'td' || $child->localName === 'th',
        ));
    }

    /**
     * The elements right below the parent, in order.
     *
     * @return list<Element>
     */
    private function childElementsOf(Element $parent): array
    {
        $elements = [];

        foreach ($parent->children as $child) {
            $elements[] = $child;
        }

        return $elements;
    }

    private function holdsHeaderCellsOnly(Element $row): bool
    {
        return array_all($this->cellsOf($row), static fn (Element $cell): bool => $cell->localName === 'th');
    }

    /**
     * A row of new cells of the one kind, without attributes, each holding the words of the cell it replaces.
     */
    private function row(Document $document, Element $row, string $kind): Element
    {
        $shaped = $document->createElement('tr');

        foreach ($this->cellsOf($row) as $cell) {
            $this->keepWords($cell);
            $new = $document->createElement($kind);
            $new->append(...iterator_to_array($cell->childNodes));
            $shaped->append($new);
        }

        return $shaped;
    }

    private function paragraphBefore(Document $document, Element $table, Element $caption): void
    {
        $this->keepWords($caption);

        if (trim($caption->textContent ?? '') !== '') {
            $paragraph = $document->createElement('p');
            $paragraph->append(...iterator_to_array($caption->childNodes));
            $table->before($paragraph);
        }

        $caption->remove();
    }

    /**
     * Leaves only words with their inline markup in the element: blocks become spaces, what the sanitizer drops and
     * markup without words go now, and every run of spaces becomes one, without spaces at the start or the end.
     */
    private function keepWords(Element $element): void
    {
        foreach (iterator_to_array($element->querySelectorAll(implode(',', self::ENDS_WORDS))) as $block) {
            $block->replaceWith(...[' ', ...iterator_to_array($block->childNodes), ' ']);
        }

        foreach (iterator_to_array($element->querySelectorAll('*')) as $inline) {
            // Markup without words, such as the anchor Word puts in a heading, holds nothing to keep.
            if (! in_array($inline->localName, $this->keepsText, true) || $inline->textContent === '') {
                $inline->remove();
            }
        }

        $element->normalize();
        $texts = $this->textsIn($element);

        foreach ($texts as $text) {
            $text->data = (string) preg_replace('/[ \t\n\r\f]+/', ' ', $text->data);
        }

        foreach ($texts as $text) {
            $text->data = ltrim($text->data, ' ');

            if ($text->data !== '') {
                break;
            }
        }

        foreach (array_reverse($texts) as $text) {
            $text->data = rtrim($text->data, ' ');

            if ($text->data !== '') {
                break;
            }
        }
    }

    /**
     * The text nodes in the element, in the order they are read.
     *
     * @return list<Text>
     */
    private function textsIn(Element $element): array
    {
        $texts = [];
        $open = array_reverse(iterator_to_array($element->childNodes));

        while ($open !== []) {
            $node = array_pop($open);

            if ($node instanceof Text) {
                $texts[] = $node;
            } elseif ($node instanceof Element) {
                array_push($open, ...array_reverse(iterator_to_array($node->childNodes)));
            }
        }

        return $texts;
    }
}
