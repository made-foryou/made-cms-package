<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Made\CmsPackage\Access\Actions\CheckConfirmation;
use Made\CmsPackage\Access\Data\ConfirmationCheck;
use Made\CmsPackage\Http\Responses\AccountRedirect;
use Made\CmsPackage\Http\Session\EditorSession;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards a sensitive change of the account (the password): an editor who did not confirm it is them recently goes to
 * the window that asks it, and from there on to the window of the change.
 */
final class RequireConfirmation
{
    /**
     * @param  string  $window  the window of Je account the change is made in, such as AccountDialog::PASSWORD
     */
    public static function for(string $window): string
    {
        return self::class.':'.$window;
    }

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $window): Response
    {
        if (CheckConfirmation::run(new ConfirmationCheck(EditorSession::of($request)->verifiedAt()))) {
            return $next($request);
        }

        return redirect()->to(AccountRedirect::confirm($window));
    }
}
