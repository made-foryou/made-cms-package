<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Content;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;

/**
 * A destination on another site, opening in a new tab as such a destination does by default.
 *
 * @extends Factory<Link>
 */
final class LinkFactory extends Factory
{
    protected $model = Link::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $url = 'https://example.org/'.$this->faker->unique()->slug();

        return [
            'kind' => LinkKind::Address,
            'target_key' => LinkTarget::from(['url' => $url])?->key(),
            'url' => $url,
            'new_tab' => true,
        ];
    }

    public function toPage(Page $page): self
    {
        return $this->state(fn (): array => [
            'kind' => LinkKind::Page,
            'target_key' => LinkTarget::page($page->id)->key(),
            'page_id' => $page->id,
            'url' => null,
            'new_tab' => false,
        ]);
    }
}
