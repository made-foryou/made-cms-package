<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Data\AltRoundStep;
use Made\CmsPackage\Content\Enums\AltStanding;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Http\Cms\AltTextLinks;

/**
 * Where the screen Alt-teksten goes after saving an image: the next image of the round, a new round once it is
 * through (the images passed by, or the finished screen), or back to an image that was not in the round. Every way
 * lands on the panel, which says once what was saved, so the editor sees it where the editor goes on.
 */
final class AltRedirect
{
    /** The flash that makes the panel say once which image it saved, and how its alt text stands now. */
    private const string SAVED = 'made-cms-package.alt_saved';

    private const string STANDING = 'made-cms-package.alt_saved_standing';

    public static function saved(Media $media, AltRoundStep $step, int $done): RedirectResponse
    {
        $url = match (true) {
            ! $step->inRound => AltTextLinks::screen($step->filter, $media->id, $done, panel: true),
            $step->next !== null => AltTextLinks::screen($step->filter, $step->next, $done + ($step->settled ? 1 : 0), panel: true),
            $step->filter->isWork() => AltTextLinks::screen($step->filter, panel: true),
            default => AltTextLinks::screen(panel: true),
        };

        return redirect()->to($url)->with(self::SAVED, $media->name)->with(self::STANDING, $step->standing->value);
    }

    /**
     * The image the panel just saved, once: its name and how its alt text stands now.
     *
     * @return array{name: string, standing: AltStanding}|null
     */
    public static function justSaved(Request $request): ?array
    {
        $name = $request->hasSession() ? $request->session()->get(self::SAVED) : null;
        $standing = $request->hasSession() ? $request->session()->get(self::STANDING) : null;

        return is_string($name)
            ? ['name' => $name, 'standing' => AltStanding::tryFrom(is_string($standing) ? $standing : '') ?? AltStanding::Described]
            : null;
    }
}
