<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\Str;
use Made\CmsPackage\Content\Data\ArticleDate;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * The day of the card "Publiceren" an article is dated, as the field of the browser holds it. Content decides whether
 * it is today or before, in its own time zone. A refusal goes back to the card.
 */
final class ChangeArticleDateRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'dated_on' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dated_on.*' => $this->error('date_invalid'),
        ];
    }

    public function toData(): ArticleDate
    {
        return new ArticleDate(Day::fromDateInput($this->string('dated_on')->toString()), $this->editorId());
    }

    protected function getRedirectUrl(): string
    {
        return Str::before(parent::getRedirectUrl(), '#').'#'.ArticleRedirect::PUBLICATION;
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::news.errors.'.$key);
    }
}
