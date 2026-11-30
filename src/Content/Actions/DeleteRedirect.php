<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Events\RedirectDeleted;
use Made\CmsPackage\Content\Models\Redirect;

final class DeleteRedirect
{
    use AsAction;

    /**
     * Takes a redirect away with its address, which becomes a dead door again for whoever still asks for it. Its
     * destination stays: links and other redirects may go there.
     */
    public function handle(Redirect $redirect): void
    {
        $path = PagePath::fromString((string) $redirect->route()->value('path'));

        DB::transaction(function () use ($redirect): void {
            $redirect->route()->delete();
            $redirect->delete();
        });

        RedirectDeleted::dispatch($redirect, $path);
    }
}
