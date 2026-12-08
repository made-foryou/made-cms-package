<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Data\ArticleSummary;
use Made\CmsPackage\Content\Data\NewArticle;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The steps of a new article: its title and address, its photo and its summary. The summary has no limit here:
 * Content squishes it first and refuses it then (ArticleSummary), so a summary with spaces too many is never refused.
 */
final class StoreArticleRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120'],
            'photo' => ['nullable', 'integer', 'min:1'],
            'summary' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.max' => $this->error('title_long'),
            'title.*' => $this->error('title_required'),
            'slug.*' => $this->error('slug_invalid'),
            'photo.*' => $this->error('photo_invalid'),
            'summary.*' => $this->error('summary_long'),
        ];
    }

    /**
     * @param  string  $collection  the key of the collection of the site
     */
    public function toData(string $collection): NewArticle
    {
        return new NewArticle(
            collection: $collection,
            title: $this->string('title')->toString(),
            slug: $this->filled('slug') ? $this->string('slug')->toString() : null,
            photoId: $this->filled('photo') ? $this->integer('photo') : null,
            summary: $this->filled('summary') ? $this->string('summary')->toString() : null,
            editorId: $this->editorId(),
        );
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::news.errors.'.$key, ['limit' => ArticleSummary::maxLength()]);
    }
}
