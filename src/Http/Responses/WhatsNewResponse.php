<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The answers of Wat is er nieuw.
 */
final class WhatsNewResponse
{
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
