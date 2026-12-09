<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Made\CmsPackage\Http\Cms\Day;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\ArticleRedirect;

/**
 * The moment of the card "Publiceren" at which an article appears, as the field of the browser holds it, read in the
 * timezone of the app. Content decides whether it lies ahead. A refusal goes back to the card.
 */
final class ScheduleArticleRequest extends LauncherRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'publish_at' => ['required', 'date_format:Y-m-d\\TH:i,Y-m-d\\TH:i:s'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'publish_at.*' => $this->error('publish_at_invalid'),
        ];
    }

    public function moment(): CarbonImmutable
    {
        return Day::fromInput($this->string('publish_at')->toString());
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
