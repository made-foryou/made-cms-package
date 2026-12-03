<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\WhatsNew;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Support\Locale;
use Made\CmsPackage\Support\ReleaseNote;
use Made\CmsPackage\Support\ReleaseNotes;

final class DescribeWhatsNew
{
    use AsAction;

    /**
     * What an account from before Wat is er nieuw (whats_new_seen null) counts as having seen: 0.2.0, the last version
     * without it, which MADE announced by mail.
     */
    public const string SEEN_BEFORE = '0.2.0';

    public function __construct(
        private readonly ReleaseNotes $notes,
    ) {}

    /**
     * The one place that says what an editor reads in Wat is er nieuw, in the language of the launcher. The news is
     * the newest version the editor did not see with something new or improved: a version that only fixes is on the
     * page and in the panel, but never announced.
     */
    public function handle(Editor $editor): WhatsNew
    {
        $version = FindRunningVersion::run();

        if ($version === null) {
            return new WhatsNew(version: null, since: null, versions: [], unseen: [], news: null);
        }

        $seen = $editor->whats_new_seen ?? self::SEEN_BEFORE;
        $versions = array_values(array_filter(
            $this->notes->for(Locale::launcher()),
            fn (ReleaseNote $note): bool => version_compare($note->version, $version, '<='),
        ));
        $unseen = array_values(array_filter(
            $versions,
            fn (ReleaseNote $note): bool => version_compare($note->version, $seen, '>'),
        ));

        return new WhatsNew(
            version: $version,
            since: NoteSiteVersion::run($version),
            versions: $versions,
            unseen: array_reverse(array_map(fn (ReleaseNote $note): string => $note->version, $unseen)),
            news: array_find($unseen, fn (ReleaseNote $note): bool => $note->new !== [] || $note->improved !== []),
        );
    }
}
