<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Made\CmsPackage\Access\Actions\ListScreenEditors;
use Made\CmsPackage\Access\Data\ScreenEditor;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Data\ArticleBasics;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Cms\CategoryChoice;
use Made\CmsPackage\Http\Requests\LauncherRequest;
use Made\CmsPackage\Http\Responses\PageRedirect;

/**
 * The card "De basis" of an article: its title, its address (empty makes it from the title), its category, its writer
 * and whether visitors see the name. The writer is one of the editors who open the news, or the writer it has: Content
 * gets an id that is checked here; whether the category is still there is for Content to say. A refusal goes back to
 * the card.
 */
final class UpdateArticleBasicsRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120'],
            'author_id' => ['nullable', 'integer', Rule::in($this->writers())],
            'author_shown' => ['sometimes', 'boolean'],
            CategoryChoice::FIELD => CategoryChoice::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.max' => $this->error('title_long'),
            'title.*' => $this->error('title_empty'),
            'slug.*' => $this->error('slug_invalid'),
            'author_id.*' => $this->error('author_invalid'),
            'author_shown.*' => $this->error('author_invalid'),
            CategoryChoice::FIELD.'.*' => $this->error('category_invalid'),
        ];
    }

    public function toData(): ArticleBasics
    {
        return new ArticleBasics(
            title: $this->string('title')->toString(),
            slug: $this->filled('slug') ? $this->string('slug')->toString() : null,
            authorId: $this->filled('author_id') ? $this->integer('author_id') : null,
            authorShown: $this->boolean('author_shown'),
            categoryId: CategoryChoice::id($this->string(CategoryChoice::FIELD)->toString()),
            editorId: $this->editorId(),
        );
    }

    protected function getRedirectUrl(): string
    {
        return Str::before(parent::getRedirectUrl(), '#').'#'.PageRedirect::BASICS;
    }

    protected function error(string $key): string
    {
        return (string) __('made-cms-package::news.errors.'.$key);
    }

    /**
     * The ids of the editors the card offers as the writer (ListScreenEditors), the writer the article has among them.
     *
     * @return list<int>
     */
    private function writers(): array
    {
        $article = $this->route('page');
        $writers = ListScreenEditors::run(Screen::News, $article instanceof Page ? $article->author_id : null);

        return array_map(static fn (ScreenEditor $writer): int => $writer->id, $writers);
    }
}
