<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Data\ArticleFeaturing;
use Made\CmsPackage\Http\Cms\NewsAddress;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * The star of a row of the news screen, or the switch Uitgelicht of the card Publiceren (`back` is `article`): whether
 * the article is featured from now on. The star carries the address of the list it stood in (NewsAddress::CARRIED),
 * so the answer and a refusal go back to the list as it was, and `undo` when it is the button Ongedaan maken of the
 * notice; the switch goes back to its card.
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
     * The address of the list the star stood in, without what is no option; null for the switch on the screen of the
     * article, which goes back to its card.
     */
    public function listUrl(): ?string
    {
        return $this->input('back') === 'article' ? null : NewsAddress::carried($this->input(NewsAddress::CARRIED));
    }

    protected function getRedirectUrl(): string
    {
        $list = $this->listUrl();

        return $list === null
            ? Str::before(parent::getRedirectUrl(), '#').'#'.ArticleRedirect::PUBLICATION
            : $list.'#'.ArticleRedirect::NOTICE;
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::news.errors.'.$key);
    }
}
