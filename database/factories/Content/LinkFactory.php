<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Content;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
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

    public function toStrip(Page $page, string $stripId): self
    {
        return $this->state(fn (): array => [
            'kind' => LinkKind::Strip,
            'target_key' => LinkTarget::strip($page->id, $stripId)->key(),
            'page_id' => $page->id,
            'strip_id' => $stripId,
            'url' => null,
            'new_tab' => false,
        ]);
    }

    public function toFile(Media $file): self
    {
        return $this->state(fn (): array => [
            'kind' => LinkKind::File,
            'target_key' => LinkTarget::file($file->id)->key(),
            'media_id' => $file->id,
            'url' => null,
            'new_tab' => true,
        ]);
    }

    /**
     * An address as a check left it.
     */
    public function checked(LinkCheckStatus $check, ?LinkProblem $problem = null, ?int $status = null, int $failures = 0): self
    {
        return $this->state(fn (): array => [
            'check_status' => $check,
            'check_reason' => $problem,
            'http_status' => $status,
            'check_failures' => $failures,
            'checked_at' => now(),
        ]);
    }
}
