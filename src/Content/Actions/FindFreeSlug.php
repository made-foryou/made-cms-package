<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageSlug;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\PageSlugTooLong;
use Made\CmsPackage\Content\Models\Route;

final class FindFreeSlug
{
    use AsAction;

    /**
     * The first slug under a parent whose address is free: "{slug}{ending}", then "{slug}{ending}-2" and so on. The
     * address of a redirect counts as taken, so a proposal never takes the place of a redirect, which a new page
     * would remove. A slug that would not fit loses the end of its own part, so it always keeps its ending and its
     * number.
     *
     * @throws PagePathTooLong when nothing of the slug is left
     * @throws PageSlugTooLong
     */
    public function handle(PagePath $parent, string $slug, string $ending = ''): PageSlug
    {
        $number = 1;

        do {
            $free = self::fitting($parent, $slug, $ending.($number > 1 ? '-'.$number : ''));
            $number++;
        } while (Route::query()->atPath($parent->child($free->value))->exists());

        return $free;
    }

    /**
     * The slug with its ending, its own part cut short as far as the length of a slug and of an address need.
     *
     * @throws PagePathTooLong when nothing of the slug is left
     * @throws PageSlugTooLong
     */
    private static function fitting(PagePath $parent, string $slug, string $ending): PageSlug
    {
        $over = max(
            mb_strlen($slug.$ending) - PageSlug::MAX_LENGTH,
            mb_strlen($parent->child($slug.$ending)->value) - PagePath::MAX_LENGTH,
        );
        $kept = rtrim(mb_substr($slug, 0, max(0, mb_strlen($slug) - max(0, $over))), '-');

        if ($kept === '') {
            throw PagePathTooLong::at($parent->child($slug.$ending));
        }

        return PageSlug::fromString($kept.$ending);
    }
}
