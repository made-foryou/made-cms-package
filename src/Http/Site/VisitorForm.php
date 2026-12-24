<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonSerializable;
use Made\CmsPackage\Content\Actions\FindLinks;
use Made\CmsPackage\Content\Data\EditMode;
use Made\CmsPackage\Forms\Actions\FindVisitorForm;
use Made\CmsPackage\Forms\Data\ShownField;
use Made\CmsPackage\Forms\Data\ShownForm;
use Made\CmsPackage\Forms\Enums\FormState;
use Made\CmsPackage\Http\Session\FormSession;

/**
 * A form as it stands in a page of the site right now: its fields with what the visitor filled in and what is wrong
 * with it, the thanks right after sending, or the sentence of a closed form. <x-made-cms::form> prints it; a page in
 * Vue or React gets toArray() (or the json of it) and draws it itself. Every sentence is in it, in the language of the
 * request.
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class VisitorForm implements Arrayable, JsonSerializable
{
    /**
     * @param  string  $id  the id of the form in the page, which the answer to the form points at
     * @param  string  $state  draft, open or closed (FormState)
     * @param  string|null  $action  where the form goes; null when it cannot be sent: closed, just sent or in the edit mode
     * @param  array<string, string>  $hidden  the hidden fields that go along, by their name
     * @param  string|null  $notice  a sentence above the fields: sent too often, or the page stood open too long
     * @param  string|null  $thanks  in place of the fields, once, right after sending
     * @param  array{text: string, answers: list<array{label: string, answer: string}>}|null  $closed  in place of the fields; with what the visitor filled in when the form closed meanwhile
     * @param  list<VisitorField>  $fields
     */
    private function __construct(
        public string $id,
        public string $key,
        public ?string $place,
        public string $state,
        public ?string $action = null,
        public array $hidden = [],
        public ?string $notice = null,
        public ?string $thanks = null,
        public ?array $closed = null,
        public array $fields = [],
    ) {}

    /**
     * Null for a key no form has and for a draft, which only an editor who edits the page sees.
     *
     * @param  string|null  $place  which of the places of this form in the page, when it stands there more than once
     *
     * @throws InvalidArgumentException for a place that cannot be part of an id
     */
    public static function find(string $key, ?string $place = null): ?self
    {
        $anchor = new FormAnchor($key, $place);
        $editing = app(EditMode::class)->active;
        $form = FindVisitorForm::run($key, $editing);

        if ($form === null) {
            return null;
        }

        $request = request();
        $reply = $editing ? null : FormSession::reply($request, $anchor);

        return match (true) {
            $reply?->kind === FormReplyKind::Sent => new self($anchor->form(), $key, $place, $form->state->value, thanks: self::thanksText($form->thanksMessage)),
            $form->state === FormState::Closed => new self($anchor->form(), $key, $place, $form->state->value, closed: self::closed($key, $reply)),
            default => new self(
                $anchor->form(),
                $key,
                $place,
                $form->state->value,
                action: $editing ? null : self::action($request, $key),
                hidden: $editing ? [] : self::hidden($request, $anchor),
                notice: $reply?->notice,
                fields: self::fields($form, $anchor, $reply),
            ),
        };
    }

    /**
     * What a visitor reads after sending: the text of the form, or the default one.
     */
    public static function thanksText(?string $message): string
    {
        return $message ?? self::text('thanks');
    }

    /**
     * Whether a field counts along while the visitor types, for the script that does.
     */
    public function counts(): bool
    {
        return array_any($this->fields, static fn (VisitorField $field): bool => $field->counter !== null);
    }

    /**
     * What the button to send it says.
     */
    public function submit(): string
    {
        return self::text('submit');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'place' => $this->place,
            'state' => $this->state,
            'action' => $this->action,
            'hidden' => $this->hidden,
            // The sentences of the CMS stand under the fields, not the balloons of the browser.
            'novalidate' => true,
            'submit' => $this->submit(),
            'notice' => $this->notice,
            'thanks' => $this->thanks,
            'closed' => $this->closed,
            'fields' => array_map(static fn (VisitorField $field): array => $field->toArray(), $this->fields),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * @return array{text: string, answers: list<array{label: string, answer: string}>}
     */
    private static function closed(string $key, ?FormReply $reply): array
    {
        // Sent back for another reason, and closed before the visitor was here again: what they filled in is still theirs.
        if ($reply !== null && $reply->sent !== []) {
            $reply = FormReply::justClosed($key, $reply->sent);
        }

        return $reply?->kind === FormReplyKind::Closed && $reply->notice !== null
            ? ['text' => $reply->notice, 'answers' => $reply->answers]
            : ['text' => self::text('closed'), 'answers' => []];
    }

    /**
     * From the root of the site, so it holds on every address the site answers at.
     */
    private static function action(Request $request, string $key): string
    {
        return $request->getBaseUrl().route('made-cms-package.forms.submit', ['form' => $key], false);
    }

    /**
     * @return array<string, string>
     */
    private static function hidden(Request $request, FormAnchor $anchor): array
    {
        return [
            FormPost::TOKEN => $request->hasSession() ? $request->session()->token() : '',
            FormPost::PAGE => self::page($request),
            FormPost::PLACE => $anchor->place ?? '',
        ];
    }

    /**
     * The page the form stands in, from the root of the site. A post that draws a part of that page again, as a Livewire
     * component does, has an address of its own nobody can open: the page is then the one it came from.
     */
    private static function page(Request $request): string
    {
        if ($request->isMethodSafe()) {
            $query = $request->getQueryString();

            return $request->getPathInfo().($query === null ? '' : '?'.$query);
        }

        $previous = parse_url(url()->previous());

        if ($previous === false || ($previous['host'] ?? null) !== $request->getHost()) {
            return '/';
        }

        $path = Str::chopStart($previous['path'] ?? '/', $request->getBaseUrl());

        return $path.(isset($previous['query']) ? '?'.$previous['query'] : '');
    }

    /**
     * @return list<VisitorField>
     */
    private static function fields(ShownForm $form, FormAnchor $anchor, ?FormReply $reply): array
    {
        $links = FindLinks::run(array_values(array_map(
            static fn (ShownField $field): array => ['link' => $field->parts->linkId],
            array_filter($form->fields, static fn (ShownField $field): bool => $field->parts->linkId !== null),
        )));
        $first = array_find($form->fields, static fn (ShownField $field): bool => isset($reply?->messages[$field->key]));

        return array_map(static fn (ShownField $field): VisitorField => VisitorField::of(
            $field,
            $anchor,
            $field->kind->rules()->typed($reply?->sent[$field->key] ?? null),
            $reply?->messages[$field->key] ?? null,
            $field === $first,
            $links,
        ), $form->fields);
    }

    private static function text(string $key): string
    {
        return (string) __('made-cms-package::forms.visitor.'.$key);
    }
}
