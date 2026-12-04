<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use RuntimeException;

/**
 * A strip type of the site breaks the rules of a definition; a mistake of the developer, not of an editor.
 */
final class InvalidStripType extends RuntimeException
{
    public static function key(string $type, string $key): self
    {
        return new self("Strip type [{$type}] has an invalid key [{$key}]; use lowercase letters, digits and dashes.");
    }

    public static function emptyCategory(string $type): self
    {
        return new self("Strip type [{$type}] has an empty category; return null to leave it under \"Overig\".");
    }

    public static function categoryLines(string $type): self
    {
        return new self("Strip type [{$type}] has a category on more than one line.");
    }

    public static function categoryEdges(string $type, string $category): self
    {
        return new self("Strip type [{$type}] has the category [{$category}] with spaces at its edges.");
    }

    public static function preview(string $type, string $preview): self
    {
        return new self("Strip type [{$type}] has the picture [{$preview}]; use a path in the public folder of the site to a webp, png, jpg, gif or avif file.");
    }

    public static function fieldKey(string $type, string $field): self
    {
        return new self("Strip type [{$type}] has an invalid field key [{$field}]; use lowercase letters, digits and underscores.");
    }

    public static function reservedField(string $type, string $field): self
    {
        return new self("Strip type [{$type}] may not use the reserved field [{$field}].");
    }

    public static function duplicateField(string $type, string $field): self
    {
        return new self("Strip type [{$type}] has the field [{$field}] twice.");
    }

    public static function range(string $type, string $field): self
    {
        return new self("Strip type [{$type}] field [{$field}] has an invalid min or max.");
    }

    public static function showWhenChoice(string $type, string $field, string $choice): self
    {
        return new self("Strip type [{$type}] field [{$field}] shows for the field [{$choice}], which is no choice above it in the same strip or item.");
    }

    public static function showWhenNoValue(string $type, string $field, string $choice): self
    {
        return new self("Strip type [{$type}] field [{$field}] shows for no value of [{$choice}]; give at least one of its options.");
    }

    public static function showWhenValue(string $type, string $field, string $choice, string $value): self
    {
        return new self("Strip type [{$type}] field [{$field}] shows for the value [{$value}], which is no option of [{$choice}].");
    }

    public static function emptyChoice(string $type, string $field): self
    {
        return new self("Strip type [{$type}] field [{$field}] has no options.");
    }

    public static function emptyItems(string $type, string $field): self
    {
        return new self("Strip type [{$type}] field [{$field}] has no fields.");
    }

    public static function nestedItems(string $type, string $field): self
    {
        return new self("Strip type [{$type}] field [{$field}] is a list inside a list.");
    }

    public static function headingTag(string $type, string $field, string $tag): self
    {
        return new self("Strip type [{$type}] field [{$field}] has an unknown heading level [{$tag}]; use h1 to h6 or span.");
    }

    public static function defaultHeadingTag(string $type, string $field, string $tag): self
    {
        return new self("Strip type [{$type}] field [{$field}] has the default level [{$tag}] outside its levels.");
    }

    public static function headingStyle(string $type, string $field, string $style): self
    {
        return new self("Strip type [{$type}] field [{$field}] has the heading style [{$style}]; use h1 to h6.");
    }

    public static function headingWithoutStyles(string $type, string $field): self
    {
        return new self("Strip type [{$type}] field [{$field}] has no heading styles; give one or more of h1 to h6, or leave styles() out.");
    }

    public static function headingStyleWithoutStyles(string $type, string $field): self
    {
        return new self("Strip type [{$type}] field [{$field}] has a default style without styles; give its styles with styles().");
    }

    public static function defaultHeadingStyle(string $type, string $field, string $style): self
    {
        return new self("Strip type [{$type}] field [{$field}] has the default style [{$style}] outside its styles.");
    }

    public static function richTextHeading(string $type, string $field, string $level): self
    {
        return new self("Strip type [{$type}] field [{$field}] takes the heading level [{$level}] in its text; use h2 to h6, the page has its own h1.");
    }

    public static function richTextWithoutHeadings(string $type, string $field): self
    {
        return new self("Strip type [{$type}] field [{$field}] takes sub-headings at no level; give one or more of h2 to h6, or leave headings() out.");
    }

    public static function imageDefault(string $type, string $field): self
    {
        return new self("Strip type [{$type}] field [{$field}] is an image and cannot have a default; the id of a file differs per database.");
    }

    public static function fileDefault(string $type, string $field): self
    {
        return new self("Strip type [{$type}] field [{$field}] is a file and cannot have a default; the id of a file differs per database.");
    }

    public static function fileKinds(string $type, string $field): self
    {
        return new self("Strip type [{$type}] field [{$field}] is a file that takes no kind or an image; give it a document, a video or both, and use an image field for an image.");
    }

    public static function defaultWithMedia(string $type, string $field): self
    {
        return new self("Strip type [{$type}] field [{$field}] has a default that holds a file of the media library; the id of a file differs per database.");
    }

    public static function invalidDefault(string $type, string $field): self
    {
        return new self("Strip type [{$type}] field [{$field}] has a default it would refuse from an editor.");
    }

    public static function currency(string $type, string $field, string $currency): self
    {
        return new self("Strip type [{$type}] field [{$field}] has the currency [{$currency}]; use its code of three capitals, such as EUR.");
    }

    public static function fieldType(string $type, string $field, string $fieldType): self
    {
        return new self("Strip type [{$type}] field [{$field}] has an unknown type [{$fieldType}].");
    }
}
