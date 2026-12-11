<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\UpdateArticleBasics;
use Made\CmsPackage\Content\Data\ArticleBasics;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Exceptions\CategoryNotFound;
use Made\CmsPackage\Content\Exceptions\NotAnArticle;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    $this->overview = Page::factory()->published()->at('/nieuws')->create(['slug' => 'nieuws']);
});

function basicsArticle(Page $overview): Page
{
    return Page::factory()->article($overview)->published()->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);
}

it('changes the title, the address and the author of an article at once', function (): void {
    $author = Editor::factory()->create();
    $editor = Editor::factory()->create();
    $article = basicsArticle($this->overview);

    $updated = UpdateArticleBasics::run($article, new ArticleBasics(
        title: 'De *open* huis',
        slug: 'open-huis',
        authorId: $author->id,
        authorShown: false,
        editorId: $editor->id,
    ));

    $stored = Page::query()->with('route')->findOrFail($article->id);

    expect($updated->page->is($article))->toBeTrue()
        ->and($stored->title)->toBe('De *open* huis')
        ->and($stored->route?->path)->toBe('/nieuws/open-huis')
        ->and($stored->author_id)->toBe($author->id)
        ->and($stored->author_shown)->toBeFalse()
        ->and($stored->updated_by)->toBe($editor->id)
        ->and($stored->parent_id)->toBe($this->overview->id)
        ->and($stored->collection)->toBe('nieuws')
        ->and($updated->forwarded)->toHaveCount(1)
        ->and(Redirect::query()->atPath(PagePath::fromString('/nieuws/open-dag'))->first()?->origin)->toBe(RedirectOrigin::Moved);
});

it('changes only the author, the address staying where it is', function (): void {
    $author = Editor::factory()->create();
    $article = basicsArticle($this->overview);

    $updated = UpdateArticleBasics::run($article, new ArticleBasics(title: 'Open dag', slug: 'open-dag', authorId: $author->id, authorShown: true));

    expect($updated->forwarded)->toBe([])
        ->and(Page::query()->findOrFail($article->id)->author_id)->toBe($author->id)
        ->and(Redirect::query()->count())->toBe(0);
});

it('takes the author away, so the article shows no name', function (): void {
    $article = Page::factory()->article($this->overview)->byAuthor(Editor::factory()->create())->at('/nieuws/open-dag')
        ->create(['title' => 'Open dag', 'slug' => 'open-dag']);

    UpdateArticleBasics::run($article, new ArticleBasics(title: 'Open dag', slug: 'open-dag', authorId: null, authorShown: true));

    expect(Page::query()->findOrFail($article->id)->author_id)->toBeNull();
});

it('refuses an address another page has, and keeps the author as it was', function (): void {
    $before = Editor::factory()->create();
    Page::factory()->under($this->overview)->at('/nieuws/archief')->create(['slug' => 'archief']);
    $article = Page::factory()->article($this->overview)->byAuthor($before)->at('/nieuws/open-dag')
        ->create(['title' => 'Open dag', 'slug' => 'open-dag']);

    expect(fn () => UpdateArticleBasics::run($article, new ArticleBasics(
        title: 'Archief',
        slug: 'archief',
        authorId: Editor::factory()->create()->id,
        authorShown: false,
    )))->toThrow(PagePathTaken::class);

    $stored = Page::query()->with('route')->findOrFail($article->id);

    expect($stored->author_id)->toBe($before->id)
        ->and($stored->author_shown)->toBeTrue()
        ->and($stored->title)->toBe('Open dag')
        ->and($stored->route?->path)->toBe('/nieuws/open-dag');
});

it('refuses a page of the tree, which has no author', function (): void {
    $page = Page::factory()->at('/over-ons')->create(['title' => 'Over ons', 'slug' => 'over-ons']);

    expect(fn () => UpdateArticleBasics::run($page, new ArticleBasics(title: 'Over ons', slug: 'over-ons', authorId: Editor::factory()->create()->id, authorShown: true)))
        ->toThrow(NotAnArticle::class)
        ->and(Page::query()->findOrFail($page->id)->author_id)->toBeNull();
});

it('gives an article another category, or takes it off, with who changed it', function (): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $club = Category::factory()->named('Clubnieuws')->create();
    $editor = Editor::factory()->create();
    $article = Page::factory()->article($this->overview)->inCategory($youth)->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);

    UpdateArticleBasics::run($article, new ArticleBasics(title: 'Open dag', slug: 'open-dag', authorId: null, authorShown: true, categoryId: $club->id, editorId: $editor->id));
    $moved = Page::query()->findOrFail($article->id);

    UpdateArticleBasics::run($article, new ArticleBasics(title: 'Open dag', slug: 'open-dag', authorId: null, authorShown: true));

    expect($moved->category_id)->toBe($club->id)
        ->and($moved->updated_by)->toBe($editor->id)
        ->and(Page::query()->findOrFail($article->id)->category_id)->toBeNull();
});

it('refuses a category that is gone or of another collection, and changes nothing', function (Closure $category): void {
    $youth = Category::factory()->named('Jeugd')->create();
    $article = Page::factory()->article($this->overview)->inCategory($youth)->at('/nieuws/open-dag')->create(['title' => 'Open dag', 'slug' => 'open-dag']);

    expect(fn () => UpdateArticleBasics::run($article, new ArticleBasics(title: 'Open huis', slug: 'open-dag', authorId: null, authorShown: true, categoryId: $category())))
        ->toThrow(CategoryNotFound::class);

    $stored = Page::query()->findOrFail($article->id);

    expect($stored->title)->toBe('Open dag')
        ->and($stored->category_id)->toBe($youth->id);
})->with([
    'gone' => [fn (): int => missingId()],
    'of another collection' => [fn (): int => Category::factory()->inCollection('blog')->create()->id],
]);

it('writes nothing when nothing changes', function (): void {
    $author = Editor::factory()->create();
    $article = Page::factory()->article($this->overview)->byAuthor($author)->at('/nieuws/open-dag')
        ->create(['title' => 'Open dag', 'slug' => 'open-dag', 'updated_by' => $author->id]);
    $updated = $article->updated_at;
    $this->travel(1)->minute();

    UpdateArticleBasics::run($article, new ArticleBasics(
        title: 'Open dag',
        slug: 'open-dag',
        authorId: $author->id,
        authorShown: true,
        editorId: Editor::factory()->create()->id,
    ));

    $stored = Page::query()->findOrFail($article->id);

    expect($stored->updated_at?->equalTo($updated))->toBeTrue()
        ->and($stored->updated_by)->toBe($author->id);
});

it('throws for an article that was deleted after it was loaded', function (): void {
    $article = basicsArticle($this->overview);
    Page::query()->whereKey($article->id)->forceDelete();

    UpdateArticleBasics::run($article, new ArticleBasics(title: 'Open dag', slug: 'open-dag', authorId: null, authorShown: true));
})->throws(ModelNotFoundException::class);
