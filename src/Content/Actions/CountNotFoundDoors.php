<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;

final class CountNotFoundDoors
{
    use AsAction;

    /**
     * How many addresses visitors found a dead door at in the window of RateNotFoundPath that an editor may act on,
     * not those only bots tried: the number of the screen Redirects, for "Wat je nu kunt doen" on another screen.
     */
    public function handle(): int
    {
        return count(ListNotFoundDoors::run()->doors);
    }
}
