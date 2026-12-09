<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\ViewErrorBag;
use Made\CmsPackage\Http\Cms\RemovalAddress;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The screen of one article, also after a refusal of one of its cards, which brings back what the editor chose. Its
 * address holds only the step of deleting it (RemovalAddress); what it does not know is left out.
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
     * The step of deleting the article that is open; null when none is.
     */
    public function removalStep(): ?string
    {
        return RemovalAddress::step($this->query());
    }

    /**
     * The destination chosen for the visitors of the article: the id of a page or an article, RemovalAddress::NONE for
     * none, null when none was chosen or it cannot be read.
     */
    public function removalChoice(): int|string|null
    {
        return RemovalAddress::choice($this->query());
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
