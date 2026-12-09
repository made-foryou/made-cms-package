<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Responses;

use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Data\EditableStrip;
use Made\CmsPackage\Content\Data\EditableStrips;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\NewsLinks;
use Made\CmsPackage\Http\Cms\PageLinks;
use Made\CmsPackage\Http\Cms\Shell;
use Made\CmsPackage\Support\Locale;

/**
 * Klaar (design 5.5): once, right after the steps created the article. Where it stands, what the list misses without a
 * photo or a summary, and on to the site to write it, or back to its row on Nieuws.
 */
final class ArticleCreatedResponse
{
    /**
     * @param  list<Screen>  $screens  the screens of the editor, in menu order (ListScreens)
     * @param  Page  $article  the article, with its address
     * @param  EditableStrips  $strips  the strips it starts with (ListEditableStrips)
     */
    public static function make(Editor $editor, array $screens, Page $article, EditableStrips $strips): Response
    {
        $locale = Locale::launcher();
        $t = static fn (string $key, array $replace = []): string => (string) __('made-cms-package::news.created.'.$key, $replace, $locale);
        $labels = array_map(static fn (EditableStrip $strip): string => $strip->label, $strips->strips);
        $missing = match (true) {
            $article->photo_id === null && $article->summary === null => 'both',
            $article->photo_id === null => 'photo',
            $article->summary === null => 'summary',
            default => null,
        };

        return Shell::respond('made-cms-package-launcher::cms.news.created', $editor, $screens, Screen::News, [
            'text' => $t('text', ['title' => Emphasis::plain($article->title), 'path' => (string) $article->route?->path]),
            'missing' => $missing === null ? null : ['title' => $t('missing.'.$missing), 'text' => $t('missing.'.$missing.'_text')],
            'tip' => $labels === [] ? $t('tip.text') : $t('tip.with_strips', ['strips' => Arr::join($labels, ', ', $t('and'))]),
            'indexUrl' => NewsLinks::index(),
            'editUrl' => PageLinks::edit($article),
            'showUrl' => NewsLinks::show($article),
            'laterUrl' => NewsLinks::row($article->id),
        ]);
    }
}
