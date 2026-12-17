<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\IncomingRedirect;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\HitOutcome;
use Made\CmsPackage\Content\Models\AddressHit;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Redirect;

final class ListIncomingRedirects
{
    use AsAction;

    /**
     * The redirects that send their visitors to a destination, the most used first in the window of the screen
     * Redirects.
     *
     * @return list<IncomingRedirect>
     */
    public function handle(Link $link): array
    {
        $paths = [];

        foreach (Redirect::query()->pointingAt($link)->with('route')->get() as $redirect) {
            if ($redirect->route !== null) {
                $paths[] = PagePath::fromString($redirect->route->path);
            }
        }

        if ($paths === []) {
            return [];
        }

        $uses = AddressHit::query()
            ->outcome(HitOutcome::Redirected)
            ->since(RateNotFoundPath::since(now()->toImmutable()))
            ->atPaths($paths)
            ->hitsPerPath();

        $redirects = array_map(static fn (PagePath $path): IncomingRedirect => new IncomingRedirect($path, $uses[$path->value] ?? 0), $paths);
        usort($redirects, static fn (IncomingRedirect $a, IncomingRedirect $b): int => [$b->uses, $a->from->value] <=> [$a->uses, $b->from->value]);

        return $redirects;
    }
}
