<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Data\ArticleListing;
use Made\CmsPackage\Content\Data\ArticleSummary;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * The card "In de lijst" of an article: its photo (empty for none) and its summary. The summary has no limit here:
 * Content squishes it first and refuses it then (ArticleSummary), so a summary with spaces too many is never refused.
 * A refusal goes back to the card.
 */
final class UpdateArticleListingRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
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
            'photo.*' => $this->error('photo_invalid'),
            'summary.*' => $this->error('summary_long'),
        ];
    }

    public function toData(): ArticleListing
    {
        return new ArticleListing(
            photoId: $this->filled('photo') ? $this->integer('photo') : null,
            summary: $this->filled('summary') ? $this->string('summary')->toString() : null,
            editorId: $this->editorId(),
        );
    }

    protected function getRedirectUrl(): string
    {
        return Str::before(parent::getRedirectUrl(), '#').'#'.ArticleRedirect::LISTING;
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::news.errors.'.$key, ['limit' => ArticleSummary::maxLength()]);
    }
}
