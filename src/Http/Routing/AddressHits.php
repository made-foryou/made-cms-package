<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Routing;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Made\CmsPackage\Content\Actions\RecordAddressHit;
use Made\CmsPackage\Content\Actions\RecordRedirectUse;
use Made\CmsPackage\Content\Data\AddressVisit;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\VisitClues;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Support\HttpProbe;
use Made\CmsPackage\Support\Site;

use function Illuminate\Support\defer;

/**
 * Counts a visit of an address the package answered, after the answer went out: the visitor never waits for it, and
 * a count that fails is reported, never an error on the page. Always, also after a 404: Laravel leaves a deferred
 * callback out after an answer from 400 on unless it is told so. Never for the check of the links of the site itself
 * (HttpProbe): a dead link would note a dead door every night, and a redirect it asks would never look unused.
 */
final class AddressHits
{
    public static function count(Request $request, HitOutcome $outcome, PagePath $path, bool $editing = false): void
    {
        if (self::isTheLinkCheck($request)) {
            return;
        }

        $route = $request->route();

        $visit = new AddressVisit(
            SiteRoutes::prefix($route instanceof Route ? $route : null),
            $path,
            $outcome,
            new VisitClues(
                $request->userAgent(),
                $request->headers->get('referer'),
                array_values(array_unique([$request->getHost(), Site::host()])),
            ),
            $editing,
        );

        defer(static fn (): bool => RecordAddressHit::run($visit), always: true);
    }

    /**
     * A visit a redirect sent on: counted as such, and noted on the redirect as its last use.
     */
    public static function redirected(Request $request, PagePath $path, int $redirectId, bool $editing = false): void
    {
        if (self::isTheLinkCheck($request)) {
            return;
        }

        self::count($request, HitOutcome::Redirected, $path, $editing);

        defer(static fn (): bool => RecordRedirectUse::run($redirectId, $editing), always: true);
    }

    private static function isTheLinkCheck(Request $request): bool
    {
        return str_contains((string) $request->userAgent(), HttpProbe::AGENT);
    }
}
