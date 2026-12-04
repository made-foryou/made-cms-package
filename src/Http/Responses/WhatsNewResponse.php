<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Data\WhatsNew;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Cms\ReleaseNoteCards;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;
use Made\CmsPackage\Support\Locale;

/**
 * The answers of Wat is er nieuw.
 */
final class WhatsNewResponse
{
    /**
     * The page with every version up to the one that runs (design 1.5): which version this site runs and since when,
     * then a card per version, the newest first, and the script that opens and closes an earlier version. The page
     * notes the version as seen before it is read, so only the version that runs stands open.
     *
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     */
    public static function page(Editor $editor, array $screens, WhatsNew $whatsNew): Response
    {
        $locale = Locale::launcher();

        return Shell::respond('made-cms-package-launcher::cms.whats-new', $editor, $screens, null, [
            'version' => $whatsNew->version,
            'updated' => $whatsNew->since === null ? null : Day::date($whatsNew->since, $locale),
            'cards' => ReleaseNoteCards::of($whatsNew, $screens, $locale),
            'foldScript' => LauncherAssetController::url('whats-new.js'),
        ], whatsNew: $whatsNew);
    }

    /**
     * Seen: nothing to show for a script (the panel and the edit bar close by themselves), back to the page for a plain
     * form.
     */
    public static function seen(Request $request): Response|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->back();
        }

        $response = new Response('', Response::HTTP_NO_CONTENT);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
