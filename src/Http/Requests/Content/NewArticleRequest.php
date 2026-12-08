<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\ViewErrorBag;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Session\MediaFolderMemory;

/**
 * The steps of a new article, also after a refusal, which brings back what the editor chose.
 */
final class NewArticleRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The photo the editor chose before a refusal, so the field shows it again. A refused photo is not brought back:
     * the field starts empty and its error says why.
     */
    public function chosenPhoto(): ?int
    {
        $errors = $this->hasSession() ? $this->session()->get('errors') : null;
        $photo = $this->old('photo');

        if ($errors instanceof ViewErrorBag && $errors->has('photo')) {
            return null;
        }

        return is_string($photo) && ctype_digit($photo) && (int) $photo > 0 ? (int) $photo : null;
    }

    /**
     * The folder of the media library the editor opened last, where an upload goes.
     */
    public function folderId(): ?int
    {
        return MediaFolderMemory::of($this)->id();
    }
}
