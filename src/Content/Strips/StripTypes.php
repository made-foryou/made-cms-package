<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Strips;

use Illuminate\Container\Container;
use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Exceptions\DuplicateStripType;
use Made\CmsPackage\Content\Exceptions\InvalidStripType;
use Made\CmsPackage\Content\Exceptions\UnknownStripType;
use Made\CmsPackage\Content\Strips\Fields\Choice;
use Made\CmsPackage\Content\Strips\Fields\Field;
use Made\CmsPackage\Content\Strips\Fields\File;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Content\Strips\Fields\Image;
use Made\CmsPackage\Content\Strips\Fields\Items;
use Made\CmsPackage\Content\Strips\Fields\Money;
use Made\CmsPackage\Content\Strips\Fields\Number;
use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Support\ClassesInFolder;

/**
 * The catalogue of strip types the site defines; editors pick from it to build a page.
 *
 * Every definition is checked when the catalogue is built, so a mistake in a strip type
 * shows up at once instead of when an editor first uses it.
 */
final class StripTypes
{
    /**
     * Field names the rendered data of a strip already uses.
     */
    public const array RESERVED_FIELDS = ['id', 'type', 'visible'];

    /**
     * Field names the stored and rendered items of a list already use.
     */
    public const array RESERVED_ITEM_FIELDS = ['id'];

    /**
     * The form of the key of a strip type, also of a page type.
     */
    public const string KEY_PATTERN = '/^[a-z][a-z0-9-]*$/';

    private const string FIELD_KEY_PATTERN = '/^[a-z][a-z0-9_]*$/';

    /**
     * A picture of a strip type: a path in the public folder of the site to a file whose size PHP reads, so not
     * from the root, at an address or with a backslash.
     */
    private const string PREVIEW_PATTERN = '~^[^/\\\\:][^\\\\:]*\.(?:webp|png|jpe?g|gif|avif)\z~i';

    /**
     * @var array<string, StripType>
     */
    private array $types = [];

    /**
     * @param  list<StripType>  $types
     * @param  list<string>  $categories  the order of the categories the site lists; the others follow by name
     */
    public function __construct(array $types, array $categories = [])
    {
        foreach ($types as $type) {
            self::check($type);

            $key = $type->key();

            if (isset($this->types[$key])) {
                throw DuplicateStripType::key($key, $this->types[$key]::class, $type::class);
            }

            $this->types[$key] = $type;
        }

        $this->sort($categories);
    }

    /**
     * Builds the catalogue from the strip type classes in a folder and its sub-folders.
     *
     * Class names follow the folder structure under the namespace (PSR-4). Abstract classes
     * and classes that are no strip type are skipped; a missing folder gives an empty catalogue.
     *
     * @param  list<string>  $categories  the order of the categories the site lists; the others follow by name
     */
    public static function discover(string $path, string $namespace, array $categories = []): self
    {
        $container = Container::getInstance();

        return new self(array_map(
            static fn (string $class): StripType => $container->make($class),
            ClassesInFolder::find($path, $namespace, StripType::class),
        ), $categories);
    }

    /**
     * Every strip type in the order of the catalogue: by category (the ones the site lists in its order, then the
     * others by name, the types without one last), then by label.
     *
     * @return list<StripType>
     */
    public function all(): array
    {
        return array_values($this->types);
    }

    public function has(string $key): bool
    {
        return isset($this->types[$key]);
    }

    /**
     * @throws UnknownStripType
     */
    public function find(string $key): StripType
    {
        return $this->types[$key] ?? throw UnknownStripType::key($key);
    }

    /**
     * @param  list<string>  $categories
     */
    private function sort(array $categories): void
    {
        $listed = array_flip($categories);
        $rank = static fn (?string $category): int => $category === null ? PHP_INT_MAX : ($listed[$category] ?? count($listed));

        uasort($this->types, static fn (StripType $a, StripType $b): int => $rank($a->category()) <=> $rank($b->category())
            ?: strnatcasecmp($a->category() ?? '', $b->category() ?? '')
            ?: strcmp($a->category() ?? '', $b->category() ?? '')
            ?: strnatcasecmp($a->label(), $b->label())
            ?: strcmp($a->key(), $b->key()));
    }

    /**
     * @throws InvalidStripType
     */
    private static function check(StripType $type): void
    {
        if (preg_match(self::KEY_PATTERN, $type->key()) !== 1) {
            throw InvalidStripType::key($type::class, $type->key());
        }

        self::checkCategory($type::class, $type->category());
        self::checkPreview($type::class, $type->preview());
        self::checkFields($type::class, $type->fields(), inItems: false);
    }

    /**
     * A category is a heading in the catalogue: a name on one line, without spaces at its edges, so a type never
     * lands under a heading of its own that looks the same.
     *
     * @throws InvalidStripType
     */
    private static function checkCategory(string $type, ?string $category): void
    {
        if ($category === null) {
            return;
        }

        if (trim($category) === '') {
            throw InvalidStripType::emptyCategory($type);
        }

        if (preg_match('/\v/', $category) === 1) {
            throw InvalidStripType::categoryLines($type);
        }

        if (trim($category) !== $category) {
            throw InvalidStripType::categoryEdges($type, $category);
        }
    }

    /**
     * Only the form of the path: a file that is missing shows the type without a picture, so it never breaks the
     * edit shell.
     *
     * @throws InvalidStripType
     */
    private static function checkPreview(string $type, ?string $preview): void
    {
        if ($preview === null) {
            return;
        }

        if (preg_match(self::PREVIEW_PATTERN, $preview) !== 1 || in_array('..', explode('/', $preview), true)) {
            throw InvalidStripType::preview($type, $preview);
        }
    }

    /**
     * @param  list<Field>  $fields
     *
     * @throws InvalidStripType
     */
    private static function checkFields(string $type, array $fields, bool $inItems): void
    {
        $seen = [];
        $choices = [];

        foreach ($fields as $field) {
            $key = $field->getKey();

            if (preg_match(self::FIELD_KEY_PATTERN, $key) !== 1) {
                throw InvalidStripType::fieldKey($type, $key);
            }

            if (in_array($key, $inItems ? self::RESERVED_ITEM_FIELDS : self::RESERVED_FIELDS, true)) {
                throw InvalidStripType::reservedField($type, $key);
            }

            if (isset($seen[$key])) {
                throw InvalidStripType::duplicateField($type, $key);
            }

            $seen[$key] = true;

            self::checkShowWhen($type, $field, $choices);

            if ($field instanceof Choice && $field->getOptions() === []) {
                throw InvalidStripType::emptyChoice($type, $key);
            }

            if ($field instanceof Choice) {
                $choices[$key] = $field;
            }

            if ($field instanceof Heading) {
                self::checkHeading($type, $field);
            }

            if ($field instanceof RichText) {
                self::checkRichText($type, $field);
            }

            if ($field instanceof Image && $field->getDefault() !== null) {
                throw InvalidStripType::imageDefault($type, $key);
            }

            if ($field instanceof File) {
                self::checkFile($type, $field);
            }

            if ($field instanceof Number || $field instanceof Money) {
                self::checkNumber($type, $field);
            }

            if ($field instanceof Items) {
                self::checkItems($type, $field, $inItems);

                if ($field->media($field->getDefault()) !== []) {
                    throw InvalidStripType::defaultWithMedia($type, $key);
                }
            }
        }
    }

    /**
     * A field shows for a choice above it in the same list (the strip, or one item of a list), so it never depends on
     * itself or on a field that depends on it, and only for values that choice has.
     *
     * @param  array<string, Choice>  $choices  the choices above the field, by key
     *
     * @throws InvalidStripType
     */
    private static function checkShowWhen(string $type, Field $field, array $choices): void
    {
        $showWhen = $field->getShowWhen();

        if ($showWhen === null) {
            return;
        }

        $choice = $choices[$showWhen['field']] ?? throw InvalidStripType::showWhenChoice($type, $field->getKey(), $showWhen['field']);

        if ($showWhen['values'] === []) {
            throw InvalidStripType::showWhenNoValue($type, $field->getKey(), $showWhen['field']);
        }

        $options = array_map(strval(...), array_keys($choice->getOptions()));

        foreach ($showWhen['values'] as $value) {
            if (! in_array($value, $options, true)) {
                throw InvalidStripType::showWhenValue($type, $field->getKey(), $showWhen['field'], $value);
            }
        }
    }

    /**
     * @throws InvalidStripType
     */
    private static function checkFile(string $type, File $file): void
    {
        $key = $file->getKey();

        if ($file->getDefault() !== null) {
            throw InvalidStripType::fileDefault($type, $key);
        }

        if ($file->getKinds() === [] || in_array(MediaKind::Image, $file->getKinds(), true)) {
            throw InvalidStripType::fileKinds($type, $key);
        }
    }

    /**
     * @throws InvalidStripType
     */
    private static function checkNumber(string $type, Number|Money $field): void
    {
        $key = $field->getKey();

        if ($field instanceof Money && preg_match('/^[A-Z]{3}$/', $field->getCurrency()) !== 1) {
            throw InvalidStripType::currency($type, $key, $field->getCurrency());
        }

        $min = $field->getMin();
        $max = $field->getMax();

        if ($min !== null && $max !== null && $min > $max) {
            throw InvalidStripType::range($type, $key);
        }

        if (! $field->hasValidDefault()) {
            throw InvalidStripType::invalidDefault($type, $key);
        }
    }

    /**
     * Sub-headings in a text sit below the h1 of the page, at one level or more.
     *
     * @throws InvalidStripType
     */
    private static function checkRichText(string $type, RichText $text): void
    {
        $levels = $text->getHeadings();

        if ($levels === []) {
            throw InvalidStripType::richTextWithoutHeadings($type, $text->getKey());
        }

        foreach ($levels ?? [] as $level) {
            if (! in_array($level, RichText::LEVELS, true)) {
                throw InvalidStripType::richTextHeading($type, $text->getKey(), $level);
            }
        }
    }

    /**
     * @throws InvalidStripType
     */
    private static function checkHeading(string $type, Heading $heading): void
    {
        $key = $heading->getKey();

        foreach ([...$heading->getTags(), $heading->getTag()] as $tag) {
            if (! in_array($tag, Heading::TAGS, true)) {
                throw InvalidStripType::headingTag($type, $key, $tag);
            }
        }

        if (! in_array($heading->getTag(), $heading->getTags(), true)) {
            throw InvalidStripType::defaultHeadingTag($type, $key, $heading->getTag());
        }

        if (! $heading->hasStyles()) {
            if ($heading->hasOwnStyle()) {
                throw InvalidStripType::headingStyleWithoutStyles($type, $key);
            }

            return;
        }

        if ($heading->getStyles() === []) {
            throw InvalidStripType::headingWithoutStyles($type, $key);
        }

        foreach ($heading->getStyles() as $style) {
            if (! in_array($style, Heading::STYLES, true)) {
                throw InvalidStripType::headingStyle($type, $key, $style);
            }
        }

        if (! in_array($heading->getStyle(), $heading->getStyles(), true)) {
            throw InvalidStripType::defaultHeadingStyle($type, $key, $heading->getStyle());
        }
    }

    /**
     * @throws InvalidStripType
     */
    private static function checkItems(string $type, Items $items, bool $inItems): void
    {
        $key = $items->getKey();

        if ($inItems) {
            throw InvalidStripType::nestedItems($type, $key);
        }

        $min = $items->getMin();
        $max = $items->getMax();

        if (($min !== null && $min < 0) || ($max !== null && $max < 1) || ($min !== null && $max !== null && $min > $max)) {
            throw InvalidStripType::range($type, $key);
        }

        if ($items->getFields() === []) {
            throw InvalidStripType::emptyItems($type, $key);
        }

        self::checkFields($type, $items->getFields(), inItems: true);
    }
}
