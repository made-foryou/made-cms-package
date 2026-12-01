<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Models\NotFoundPath;

final class CountNotFoundDoors
{
    use AsAction;

    /**
     * How many addresses visitors found a dead door at in the window of RateNotFoundPath, not ignored and without a
     * page or a redirect: the list of the screen Redirects, for "Wat je nu kunt doen" on another screen.
     */
    public function handle(): int
    {
        return NotFoundPath::query()->listed(RateNotFoundPath::since(CarbonImmutable::now()))->count();
    }
}
