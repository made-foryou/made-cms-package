<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Data\ArticleFeaturing;
use Made\CmsPackage\Http\Cms\NewsAddress;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * The star of a row of the news screen: whether the article is featured from now on. It carries the address of the
 * list it stood in (NewsAddress::CARRIED), so the answer and a refusal go back to the list as it was, and `undo` when
 * it is the button Ongedaan maken of the notice.
 */
final class SetArticleFeaturedRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'featured' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'featured.required' => $this->error('featured_invalid'),
            'featured.boolean' => $this->error('featured_invalid'),
        ];
    }

    public function toData(): ArticleFeaturing
    {
        return new ArticleFeaturing(featured: $this->boolean('featured'), editorId: $this->editorId());
    }

    /**
     * Whether the button Ongedaan maken of the notice sent it, which puts back what the star changed.
     */
    public function isUndo(): bool
    {
        return $this->boolean('undo');
    }

    /**
     * The address of the list the star stood in, without what is no option.
     */
    public function listUrl(): string
    {
        return NewsAddress::carried($this->input(NewsAddress::CARRIED));
    }

    protected function getRedirectUrl(): string
    {
        return $this->listUrl().'#'.ArticleRedirect::NOTICE;
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::news.errors.'.$key);
    }
}
