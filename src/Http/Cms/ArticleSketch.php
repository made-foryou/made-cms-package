<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Strips\Emphasis;

/**
 * The sketch of an article in the list of the site, "zo ongeveer" (the partial `cms.news.partials.sketch`): beside the
 * photo field of Nieuw bericht and of "In de lijst". share.js redraws it while the editor chooses a photo and types the
 * summary, and the title when it is a field of the same form.
 *
 * @phpstan-import-type Photo from PhotoField
 */
final class ArticleSketch
{
    /**
     * @param  Photo  $photo  the photo field beside it (PhotoField::make())
     * @param  MediaFile|null  $file  the file of the photo field
     * @param  string  $title  the title as typed, with its words between asterisks
     * @param  string  $date  the line above the title: when it appeared or when it will
     * @param  string  $summary  the summary as typed
     * @param  string|null  $titleField  the name of the title in the same form, which the sketch follows; null keeps
     *                                   the title the server drew
     * @return array{
     *     preview: string|null,
     *     title: list<array{text: string, emphasis: bool}>,
     *     date: string,
     *     summary: string,
     *     config: array<string, mixed>,
     * }
     */
    public static function make(array $photo, ?MediaFile $file, string $title, string $date, string $summary, ?string $titleField): array
    {
        return [
            'preview' => $photo['shown'] && $file !== null ? ($file->thumb ?? $file->url) : null,
            'title' => Emphasis::parts($title),
            'date' => $date,
            'summary' => $summary,
            'config' => [
                ...$photo['config'],
                'submit' => 'always',
                'follow' => ['title' => $titleField, 'description' => 'summary', 'emphasis' => self::emphasis()],
                'focal' => true,
            ],
        ];
    }

    /**
     * The pattern of emphasis as a script reads it: Content\Strips\Emphasis without the delimiters of PHP.
     */
    private static function emphasis(): string
    {
        return (string) preg_replace('~^/\(\*UCP\)(.*)/u$~', '$1', Emphasis::PATTERN);
    }
}
