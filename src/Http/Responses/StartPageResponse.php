<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Made\CmsPackage\Access\Data\WhatsNew;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\ReleaseNoteCards;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Cms\StartPageSample;
use Made\CmsPackage\Http\Launcher\Endpoints;
use Made\CmsPackage\Support\Locale;

/**
 * The start page: a note of the day in the editor's words, the card that announces news (design 1.1), then the same
 * four blocks for every role, and at its foot the version this site runs, which opens the panel of Wat is er nieuw.
 */
final class StartPageResponse
{
    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     */
    public static function make(Editor $editor, array $screens, WhatsNew $whatsNew): Response
    {
        $now = Carbon::now();
        $locale = Locale::launcher();
        $news = ReleaseNoteCards::announcement($whatsNew);

        return Shell::respond('made-cms-package-launcher::cms.start', $editor, $screens, null, [
            'today' => Str::ucfirst($now->settings(['locale' => $locale])->isoFormat('dddd D MMMM')),
            'greeting' => self::greeting($now->hour),
            'blocks' => StartPageSample::for($editor->roles->all(), $screens, Shell::helpUrl()),
            'news' => $news === null ? null : [...$news, 'dismiss' => Endpoints::url('made-cms-package.whats-new.seen')],
            'running' => $whatsNew->version === null || $whatsNew->since === null
                ? null
                : ['version' => $whatsNew->version, 'date' => Day::date($whatsNew->since, $locale)],
        ], whatsNew: $whatsNew, offersWhatsNew: true);
    }

    /**
     * @return 'morning'|'afternoon'|'evening'
     */
    private static function greeting(int $hour): string
    {
        return match (true) {
            $hour >= 6 && $hour < 12 => 'morning',
            $hour >= 12 && $hour < 18 => 'afternoon',
            default => 'evening',
        };
    }
}
