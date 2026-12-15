<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * One strip of the working copy as the edit shell shows it: which strip it is, what its type is called and a few words
 * of what it holds. A strip whose type left the catalogue is not known: its content is kept, the site does not show it.
 *
 * @phpstan-type EditableStripArray array{id: string, type: string, label: string, visible: bool, known: bool, fields: int, summary: string|null, headings: list<array{path: string, list: string|null}>, heading_texts: list<array{path: string, list: string|null}>}
 */
final readonly class EditableStrip
{
    /**
     * @param  string  $label  the name of the strip type editors see; the stored key for an unknown type
     * @param  bool  $known  whether the type of the strip is in the catalogue
     * @param  int  $fields  the number of fields of the strip type
     * @param  string|null  $summary  the strip in a few words (StripType::summary()), null when it holds no text yet
     * @param  list<array{path: string, list: string|null}>  $headings  the fields that are a heading (StripType::headings())
     * @param  list<array{path: string, list: string|null}>  $headingTexts  the rich text that takes sub-headings
     *                                                                      (StripType::headingTexts())
     * @param  string  $anchor  the part of an address after "#" that lands a visitor on the strip (AnchorStrips)
     */
    public function __construct(
        public string $id,
        public string $type,
        public string $label,
        public bool $visible,
        public bool $known,
        public int $fields,
        public ?string $summary,
        public array $headings,
        public array $headingTexts,
        public string $anchor,
    ) {}

    /**
     * @return EditableStripArray
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'label' => $this->label,
            'visible' => $this->visible,
            'known' => $this->known,
            'fields' => $this->fields,
            'summary' => $this->summary,
            'headings' => $this->headings,
            'heading_texts' => $this->headingTexts,
            'anchor' => $this->anchor,
        ];
    }
}
