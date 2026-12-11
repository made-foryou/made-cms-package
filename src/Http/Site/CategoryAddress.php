<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use Made\CmsPackage\Content\Actions\FindOverviewPage;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Data\CategoryDescription;
use Made\CmsPackage\Content\Enums\PageStatus;

/**
 * The one place that reads and writes the category in an address of the site: the overview page with
 * `?categorie={slug}`. The name is fixed, so the address an article gives its category is the one the list reads.
 *
 * @phpstan-type CategoryLink array{key: string, name: string, href: string|null}
 *
 * @internal
 */
final class CategoryAddress
{
    /** The name of the filter in the address of the overview page: /nieuws?categorie=jeugd. */
    public const string PARAMETER = 'categorie';

    /**
     * The slug the address of the request filters on; null without one, or for a value that is no text.
     */
    public static function requested(): ?string
    {
        $value = request()->query(self::PARAMETER);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * The address of the overview page filtered on a category; null while visitors cannot open that page.
     */
    public static function filtered(?string $overview, string $slug): ?string
    {
        return $overview === null ? null : $overview.'?'.http_build_query([self::PARAMETER => $slug]);
    }

    /**
     * The address of the page that lists the articles of a collection, while visitors may open it.
     */
    public static function overview(Collection $collection): ?string
    {
        $page = FindOverviewPage::run($collection);

        return $page !== null && $page->status === PageStatus::Published ? $page->route?->path : null;
    }

    /**
     * The category of an article as the site gets it; null for none.
     *
     * @return CategoryLink|null
     */
    public static function link(?CategoryDescription $category, ?string $overview): ?array
    {
        return $category === null ? null : [
            'key' => $category->slug,
            'name' => $category->name,
            'href' => self::filtered($overview, $category->slug),
        ];
    }
}
