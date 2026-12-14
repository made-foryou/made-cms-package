<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\JsonResponse;
use Made\CmsPackage\Content\Data\ArticleChoice;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\Day;

/**
 * The articles of the kind Bericht in the picker of a link: each with its title as an editor reads it, its address,
 * the word of its state and the day it appeared.
 */
final class ArticleChoicesResponse
{
    /**
     * @param  list<ArticleChoice>  $articles
     */
    public static function listed(array $articles): JsonResponse
    {
        $locale = app()->getLocale();
        $response = new JsonResponse([
            'articles' => array_map(static fn (ArticleChoice $article): array => [
                'id' => $article->id,
                'title' => Emphasis::plain($article->title),
                'path' => $article->path?->value,
                'state' => $article->state->value,
                'state_text' => (string) __('made-cms-package::news.state.'.$article->state->value),
                'date' => $article->datedAt === null ? null : Day::of($article->datedAt, $locale),
            ], $articles),
        ]);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
