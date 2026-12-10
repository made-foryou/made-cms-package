<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Actions\FindFreeSlug;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\PageSlugTooLong;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\PageScreen;
use Made\CmsPackage\Http\Launcher\Visitor;
use Made\CmsPackage\Http\Session\LoginSession;

/**
 * A request from the launcher. Validates its input, translates it into the Data of an Access action
 * and turns a rejection by that action into a message under the field, in the launcher's language.
 */
abstract class LauncherRequest extends FormRequest
{
    /**
     * The fields the exception handler never flashes back to a form, as it leaves them out.
     */
    private const array NEVER_FLASHED = ['current_password', 'password', 'password_confirmation'];

    /**
     * Who may do what is decided by the Access actions, never here.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Refuses the request with a message under a field, back where a refusal of its validation goes and in the same
     * error bag, so a form that goes back to its card (a fragment) does so for a refusal of the action too. Input
     * given here replaces what the editor sent, in the form it goes back to.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function reject(string $field, string $error, array $input = []): never
    {
        $exception = ValidationException::withMessages([$field => $this->error($error)])
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());

        if ($input !== []) {
            // The handler would flash the input as it was sent; this refusal goes back with what it proposes instead.
            $exception->response = redirect()->to($this->getRedirectUrl())
                ->withInput([...$this->except(self::NEVER_FLASHED), ...$input])
                ->withErrors($exception->errors(), $this->errorBag);
        }

        throw $exception;
    }

    /**
     * Refuses an address another page holds, with the first free address under the same parent in the field
     * (FindFreeSlug), so the editor goes on with it or changes it. Without a free address that fits, it only says the
     * address is taken.
     *
     * @param  string  $error  the message that tells a free address is filled in
     * @param  string  $taken  the message without one
     *
     * @throws ValidationException
     */
    public function rejectTakenPath(string $field, PagePathTaken $exception, string $error, string $taken): never
    {
        try {
            $free = FindFreeSlug::run($exception->path->parent(), $exception->path->last());
        } catch (PagePathTooLong|PageSlugTooLong) {
            $this->reject($field, $taken);
        }

        $this->reject($field, $error, [$field => $free->value]);
    }

    /**
     * Refuses the request with a message an Action made (it names what it refuses), back where reject() goes.
     *
     * @throws ValidationException
     */
    public function rejectWith(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message])
            ->errorBag($this->errorBag)
            ->redirectTo($this->getRedirectUrl());
    }

    /**
     * The editor who sends the request, for the Actions that note who changed something. The routes that change
     * content open only for an editor; without one the session expired.
     *
     * @throws ValidationException
     */
    public function editorId(): int
    {
        return Visitor::requireEditor($this)->id;
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::launcher.errors.'.$key);
    }

    /**
     * A refusal about the page of the route, in the words of the screen it belongs to (PageScreen): those of an
     * article where they say something else, else those of a page.
     *
     * @param  array<string, string>  $replace
     */
    protected function pageError(string $key, array $replace = []): string
    {
        $page = $this->route('page');

        return PageScreen::text($page instanceof Page ? PageScreen::of($page) : Screen::Pages, 'errors.'.$key, $replace);
    }

    /**
     * The keys of a group of switches that are on, such as menus[footer]: each sends "0" when off and "1" when on.
     *
     * @return list<string>
     */
    protected function switchedOn(string $group): array
    {
        $switches = $this->input($group);
        $on = [];

        foreach (is_array($switches) ? $switches : [] as $key => $value) {
            if (is_string($key) && filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                $on[] = $key;
            }
        }

        return $on;
    }

    /**
     * The ids of the ticked boxes of a list, such as tags[]: every value that is a number, the rest left out.
     *
     * @return list<int>
     */
    protected function ticked(string $list): array
    {
        $values = $this->input($list, []);

        return array_values(array_map(intval(...), is_array($values) ? array_filter($values, is_numeric(...)) : []));
    }

    protected function login(): LoginSession
    {
        return LoginSession::of($this);
    }
}
