<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Session;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use JsonException;
use Made\CmsPackage\Http\Site\FormAnchor;
use Made\CmsPackage\Http\Site\FormReply;
use Made\CmsPackage\Http\Site\FormReplyKind;

/**
 * Carries the answer to a form to the next page, once, for that form at that place alone: never the old input of the
 * site, which another form in the page would fill itself with. Encrypted, as what a visitor sends is wherever the CMS
 * keeps it: a session often lives in a table or a file.
 */
final class FormSession
{
    private const string KEY = 'made-cms-package.form.';

    public static function flash(Request $request, FormAnchor $anchor, FormReply $reply): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $request->session()->flash(self::KEY.$anchor->form(), Crypt::encryptString(json_encode([
            'kind' => $reply->kind->value,
            'notice' => $reply->notice,
            'sent' => $reply->sent,
            'messages' => $reply->messages,
            'answers' => $reply->answers,
        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)));
    }

    public static function reply(Request $request, FormAnchor $anchor): ?FormReply
    {
        $value = $request->hasSession() ? $request->session()->get(self::KEY.$anchor->form()) : null;

        if (! is_string($value)) {
            return null;
        }

        try {
            /** @var array{kind: string, notice: string|null, sent: array<array-key, mixed>, messages: array<array-key, array{error: string, text: string}>, answers: list<array{label: string, answer: string}>} $reply */
            $reply = json_decode(Crypt::decryptString($value), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return null;
        }

        return new FormReply(FormReplyKind::from($reply['kind']), $reply['notice'], $reply['sent'], $reply['messages'], $reply['answers']);
    }
}
