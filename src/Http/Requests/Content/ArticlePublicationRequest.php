<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\Str;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * A button of the card "Publiceren" of an article without input: publishing it, taking its plan away or taking it off
 * the site. A refusal goes back to the card.
 */
final class ArticlePublicationRequest extends LauncherRequest
{
    protected function getRedirectUrl(): string
    {
        return Str::before(parent::getRedirectUrl(), '#').'#'.ArticleRedirect::PUBLICATION;
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::news.errors.'.$key);
    }
}
