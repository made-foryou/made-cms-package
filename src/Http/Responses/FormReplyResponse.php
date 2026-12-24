<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Made\CmsPackage\Content\Actions\FindLinks;
use Made\CmsPackage\Forms\Actions\FindVisitorForm;
use Made\CmsPackage\Forms\Actions\ReadBackAnswers;
use Made\CmsPackage\Forms\Data\AnswerRefusal;
use Made\CmsPackage\Forms\Data\ShownField;
use Made\CmsPackage\Forms\Data\TypedLine;
use Made\CmsPackage\Forms\Enums\AfterSending;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Forms\Exceptions\AnswersRefused;
use Made\CmsPackage\Forms\Exceptions\FormNotTakingSubmissions;
use Made\CmsPackage\Forms\Models\Form;
use Made\CmsPackage\Http\Session\FormSession;
use Made\CmsPackage\Http\Site\AnswerMessage;
use Made\CmsPackage\Http\Site\FormPost;
use Made\CmsPackage\Http\Site\FormReply;
use Made\CmsPackage\Http\Site\FormReplyKind;
use Made\CmsPackage\Http\Site\VisitorField;
use Made\CmsPackage\Http\Site\VisitorForm;
use Made\CmsPackage\Support\Site;

/**
 * The answer to a form a visitor sent: back to the form in its page, which shows it once (FormSession), or as JSON to a
 * script. The way back is from the root of the site, without a host: whichever address the visitor is on keeps its
 * session, and no Host header sends them elsewhere.
 */
final class FormReplyResponse
{
    /**
     * On to the page of the form, or the thanks in the place of the form when it has none a visitor can open.
     */
    public static function sent(Request $request, Form $form): JsonResponse|RedirectResponse
    {
        $page = self::thanksPage($form);

        if ($page !== null) {
            return $request->expectsJson() ? new JsonResponse(['redirect' => $page]) : new RedirectResponse($page);
        }

        return $request->expectsJson()
            ? new JsonResponse(['thanks' => VisitorForm::thanksText($form->thanks_message)])
            : self::back($request, new FormReply(FormReplyKind::Sent));
    }

    /**
     * Back to the first field that refuses its answer, so the visitor goes on typing there; in JSON as Laravel answers
     * a refused input.
     */
    public static function refused(Request $request, AnswersRefused $refused): JsonResponse|RedirectResponse
    {
        $messages = array_map(static fn (AnswerRefusal $refusal): string => AnswerMessage::of($refusal), $refused->refusals);

        if ($request->expectsJson()) {
            return new JsonResponse([
                'message' => self::text('refused'),
                'errors' => (object) array_map(static fn (string $message): array => [$message], $messages),
            ], 422);
        }

        $post = FormPost::of($request);
        $first = (string) array_key_first($refused->refusals);
        $shown = [];

        foreach ($refused->refusals as $key => $refusal) {
            $shown[$key] = ['error' => $refusal->error->value, 'text' => $messages[$key]];
        }

        $field = array_find(FindVisitorForm::run($post->anchor->key)->fields ?? [], static fn (ShownField $field): bool => $field->key === $first);

        return self::back(
            $request,
            new FormReply(FormReplyKind::Refused, sent: $post->sent, messages: $shown),
            $field === null ? null : $post->anchor->field($first, VisitorField::part($field->kind, $refused->refusals[$first]->error)),
        );
    }

    /**
     * A form that closed meanwhile gives the visitor back what they filled in; a draft and a form that is gone are not
     * there for a visitor.
     */
    public static function notTaken(Request $request, Form $form, FormNotTakingSubmissions $refused): JsonResponse|RedirectResponse
    {
        abort_unless($refused->state === FormState::Closed, 404);

        $sent = FormPost::of($request)->sent;
        $answers = array_map(static fn (TypedLine $line): array => ['label' => $line->label, 'answer' => $line->text], ReadBackAnswers::run($form, $sent));
        $notice = self::text($answers === [] ? 'just_closed_empty' : 'just_closed');

        return $request->expectsJson()
            ? new JsonResponse(['message' => $notice, 'answers' => $answers], 409)
            : self::back($request, new FormReply(FormReplyKind::Closed, $notice, answers: $answers));
    }

    /**
     * @param  array<string, mixed>  $headers  how long to wait, from the rate limiter
     */
    public static function throttled(Request $request, array $headers): JsonResponse|RedirectResponse
    {
        $seconds = is_numeric($headers['Retry-After'] ?? null) ? (int) $headers['Retry-After'] : 60;
        $minutes = max(1, (int) ceil($seconds / 60));
        $notice = trans_choice('made-cms-package::forms.visitor.throttled', $minutes);

        return $request->expectsJson()
            ? new JsonResponse(['message' => $notice], 429, $headers)
            : self::back($request, new FormReply(FormReplyKind::Throttled, $notice, FormPost::of($request)->sent));
    }

    /**
     * A page that stood open longer than the session: a new token is in the form it goes back to, or in the JSON.
     * Laravel takes a post the browser says comes from the site itself without its token, so this is for a browser that
     * does not say it, such as an old one or on a site without https.
     */
    public static function expired(Request $request): JsonResponse|RedirectResponse
    {
        $notice = self::text('expired');

        return $request->expectsJson()
            ? new JsonResponse(['message' => $notice, 'token' => $request->hasSession() ? $request->session()->token() : null], 419)
            : self::back($request, new FormReply(FormReplyKind::Expired, $notice, self::isFromElsewhere($request) ? [] : FormPost::of($request)->sent));
    }

    /**
     * Whether the browser says another site made it post: nothing in it may then read as typed by the visitor.
     */
    private static function isFromElsewhere(Request $request): bool
    {
        return $request->headers->get('Sec-Fetch-Site', 'same-origin') !== 'same-origin';
    }

    /**
     * @param  string|null  $fragment  the id it goes to; null for the form itself
     */
    private static function back(Request $request, FormReply $reply, ?string $fragment = null): RedirectResponse
    {
        $post = FormPost::of($request);
        FormSession::flash($request, $post->anchor, $reply);

        return new RedirectResponse($request->getBaseUrl().$post->page.'#'.($fragment ?? $post->anchor->form()));
    }

    private static function thanksPage(Form $form): ?string
    {
        if ($form->after_sending !== AfterSending::Page || $form->thanks_link_id === null) {
            return null;
        }

        $page = FindLinks::run([['link' => $form->thanks_link_id]])->href($form->thanks_link_id);

        return $page !== null && Site::absolute($page) !== null ? $page : null;
    }

    private static function text(string $key): string
    {
        return (string) __('made-cms-package::forms.visitor.'.$key);
    }
}
