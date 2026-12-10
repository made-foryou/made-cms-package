<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\PageRedirect;

/**
 * Has no input; it turns a refusal of the action into an error in the block of the deleted pages or articles.
 */
final class RestorePageRequest extends LauncherRequest
{
    /**
     * Refuses to bring the page back. The message names it, and the address another page holds, as the block it
     * stands in lists every deleted page or article, some with the same title.
     *
     * @throws ValidationException
     */
    public function refuse(string $error, ?PagePath $path = null): never
    {
        $page = $this->route('page');

        $this->rejectWith('restore', $this->pageError($error, [
            'title' => $page instanceof Page ? Emphasis::plain($page->title) : '',
            'path' => $path === null ? '' : $path->value,
        ]));
    }

    /**
     * A refusal goes back to the block of the deleted pages or articles, low on the screen, where the editor clicked.
     */
    protected function getRedirectUrl(): string
    {
        return Str::before(parent::getRedirectUrl(), '#').'#'.PageRedirect::DELETED;
    }
}
