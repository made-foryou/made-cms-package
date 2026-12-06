<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Content;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

/**
 * A page with a tag.
 *
 * @extends Factory<PageTag>
 */
final class PageTagFactory extends Factory
{
    protected $model = PageTag::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'page_id' => Page::factory(),
            'tag_id' => Tag::factory(),
        ];
    }
}
