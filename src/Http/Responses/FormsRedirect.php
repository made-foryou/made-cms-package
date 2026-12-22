<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Forms\Data\MailRound;
use Made\CmsPackage\Http\Cms\FormLinks;
use Made\CmsPackage\Support\Locale;

/**
 * Back to the screen Formulieren after an action, at the row of the form, which says once what happened.
 */
final class FormsRedirect
{
    private const string DONE = 'made-cms-package.forms_done';

    /**
     * How sending what waits went. Why a mail failed, the row says itself, with what still waits.
     */
    public static function resent(int $formId, MailRound $round): RedirectResponse
    {
        $sent = $round->mailed === 0 ? '' : trans_choice('made-cms-package::forms.screen.done.sent', $round->mailed, [], Locale::launcher());
        $failed = $round->failed === 0 ? '' : (string) __('made-cms-package::forms.screen.done.'.($round->mailed === 0 ? 'failed' : 'rest_failed'), [], Locale::launcher());
        $text = trim($sent.' '.$failed);

        return redirect()->to(FormLinks::row($formId))->with(self::DONE, [
            'form' => $formId,
            'text' => $text === '' ? (string) __('made-cms-package::forms.screen.done.nothing', [], Locale::launcher()) : $text,
            'worked' => $round->failed === 0,
        ]);
    }

    /**
     * @return array{form: int, text: string, worked: bool}|null
     */
    public static function justDone(Request $request): ?array
    {
        $done = $request->hasSession() ? $request->session()->get(self::DONE) : null;

        return is_array($done) && is_int($done['form'] ?? null) && is_string($done['text'] ?? null) && is_bool($done['worked'] ?? null)
            ? ['form' => $done['form'], 'text' => $done['text'], 'worked' => $done['worked']]
            : null;
    }
}
