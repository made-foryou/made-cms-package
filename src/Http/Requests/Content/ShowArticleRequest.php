<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\ViewErrorBag;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The screen of one article, also after a refusal of one of its cards, which brings back what the editor chose. It
 * reads nothing from its address.
 */
final class ShowArticleRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The photo of "In de lijst": the one the editor chose before a refusal of that card, also none, else the photo the
     * article has ($stored). A refused photo is not brought back: the field shows the photo of the article and its
     * error says why.
     */
    public function chosenPhoto(?int $stored): ?int
    {
        $old = $this->hasSession() ? $this->session()->getOldInput() : [];
        $errors = $this->hasSession() ? $this->session()->get('errors') : null;

        if (! is_array($old) || ! array_key_exists('photo', $old) || ($errors instanceof ViewErrorBag && $errors->has('photo'))) {
            return $stored;
        }

        $photo = $old['photo'];

        return is_string($photo) && ctype_digit($photo) && (int) $photo > 0 ? (int) $photo : null;
    }
}
