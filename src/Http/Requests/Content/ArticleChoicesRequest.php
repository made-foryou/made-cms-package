<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * What the picker of a link searches the articles for (`q`), in their title or address. A search it cannot use
 * finds every article, never an error: the picker asks while the editor types.
 */
final class ArticleChoicesRequest extends LauncherRequest
{
    private const int MAX_SEARCH = 255;

    public function toData(): string
    {
        $search = $this->query('q');

        return is_string($search) ? mb_substr(trim($search), 0, self::MAX_SEARCH) : '';
    }
}
