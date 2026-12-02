<?php

declare(strict_types=1);

namespace Made\CmsPackage\Support;

use Carbon\CarbonImmutable;

/**
 * The notes for editors per version, from lang/releases.php in the language asked, so a host may change them like any
 * other text and a published copy gets the versions that came later. Read leniently: a version that is no x.y.z, has
 * no title or no day (Y-m-d), and an item without a title, are passed by, and the rest is read. Bound once in the
 * provider, so a test puts other notes in its place.
 */
final readonly class ReleaseNotes
{
    private const string VERSION = '/^\d+\.\d+\.\d+$/';

    private const string DAY = '/^\d{4}-\d{2}-\d{2}$/';

    /**
     * @param  array<array-key, mixed>|null  $lines  the notes by version for every language, instead of lang/releases.php
     */
    public function __construct(
        private ?array $lines = null,
    ) {}

    /**
     * @return list<ReleaseNote> the newest version first
     */
    public function for(string $locale): array
    {
        $lines = $this->lines ?? __('made-cms-package::releases', [], $locale);

        if (! is_array($lines)) {
            return [];
        }

        $notes = [];

        foreach ($lines as $version => $note) {
            $read = is_array($note) ? self::note((string) $version, $note) : null;

            if ($read instanceof ReleaseNote) {
                $notes[] = $read;
            }
        }

        usort($notes, fn (ReleaseNote $a, ReleaseNote $b): int => version_compare($b->version, $a->version));

        return $notes;
    }

    /**
     * @param  array<array-key, mixed>  $note
     */
    private static function note(string $version, array $note): ?ReleaseNote
    {
        $title = self::text($note['title'] ?? null);
        $day = self::text($note['date'] ?? null);

        if (preg_match(self::VERSION, $version) !== 1 || $title === null || $day === null || preg_match(self::DAY, $day) !== 1) {
            return null;
        }

        return new ReleaseNote(
            version: $version,
            date: CarbonImmutable::parse($day.' 00:00', config()->string('app.timezone')),
            title: $title,
            lead: self::text($note['lead'] ?? null) ?? '',
            announcement: self::text($note['announcement'] ?? null),
            bar: self::text($note['bar'] ?? null),
            new: self::items($note['new'] ?? null),
            improved: self::lines($note['improved'] ?? null),
            fixed: self::lines($note['fixed'] ?? null),
        );
    }

    /**
     * @return list<ReleaseNoteItem>
     */
    private static function items(mixed $items): array
    {
        $read = [];

        foreach (is_array($items) ? $items : [] as $item) {
            $title = is_array($item) ? self::text($item['title'] ?? null) : null;

            if (is_array($item) && $title !== null) {
                $read[] = new ReleaseNoteItem($title, self::text($item['text'] ?? null) ?? '', self::text($item['screen'] ?? null));
            }
        }

        return $read;
    }

    /**
     * @return list<string>
     */
    private static function lines(mixed $lines): array
    {
        return array_values(array_filter(array_map(self::text(...), is_array($lines) ? $lines : []), is_string(...)));
    }

    private static function text(mixed $text): ?string
    {
        return is_string($text) && trim($text) !== '' ? $text : null;
    }
}
