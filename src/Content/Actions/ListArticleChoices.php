<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Data\ArticleChoice;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Support\TextSearch;

final class ListArticleChoices
{
    use AsAction;

    /** The articles the picker of a link shows at once. */
    public const int LIMIT = 20;

    /**
     * The articles of the collection a link can go to, the drafts too, newest first by the day they appeared and one
     * without that day last (PageBuilder::newestFirst()); with a search only those whose title or address holds it
     * (TextSearch). Only the columns a choice shows leave the database.
     *
     * @return list<ArticleChoice>
     */
    public function handle(Collection $collection, string $search, int $limit = self::LIMIT): array
    {
        $choices = [];
        $articles = Page::query()->articles($collection->key())
            ->select(['id', 'title', 'status', 'publish_at', 'dated_at'])
            ->with('route')
            ->newestFirst()
            ->lazy();

        foreach ($articles as $article) {
            $path = $article->route === null ? null : PagePath::fromString($article->route->path);

            if (! TextSearch::finds($search, $article->title, $path?->value)) {
                continue;
            }

            $choices[] = new ArticleChoice(
                id: $article->id,
                title: $article->title,
                path: $path,
                state: ArticleState::of($article->status, $article->publish_at),
                datedAt: $article->dated_at,
            );

            if (count($choices) >= $limit) {
                break;
            }
        }

        return $choices;
    }
}
