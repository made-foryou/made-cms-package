<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Controllers\Access;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Made\CmsPackage\Access\Actions\MarkWhatsNewSeen;
use Made\CmsPackage\Http\Requests\Access\MarkWhatsNewSeenRequest;
use Made\CmsPackage\Http\Responses\WhatsNewResponse;

/**
 * Reading or closing Wat is er nieuw, wherever it is (the panel, the page, the edit bar): open for every editor.
 */
final class MarkWhatsNewSeenController
{
    public function __invoke(MarkWhatsNewSeenRequest $request): Response|RedirectResponse
    {
        MarkWhatsNewSeen::run($request->editor());

        return WhatsNewResponse::seen($request);
    }
}
