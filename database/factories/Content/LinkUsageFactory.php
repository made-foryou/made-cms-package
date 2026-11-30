<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Content;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Made\CmsPackage\Content\Enums\LinkTextSource;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;

/**
 * A place in the published version of a page: the button "Lid worden" of a hero, as its destination has it.
 *
 * @extends Factory<LinkUsage>
 */
final class LinkUsageFactory extends Factory
{
    protected $model = LinkUsage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'link_id' => Link::factory(),
            'page_id' => Page::factory(),
            'version' => UsageVersion::Published,
            'strip_id' => (string) Str::uuid(),
            'strip_type' => 'hero',
            'field' => 'knop.link',
            'text' => 'Lid worden',
            'text_source' => LinkTextSource::Button,
            'deviates' => false,
        ];
    }
}
