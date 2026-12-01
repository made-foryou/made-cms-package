<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Content;

use Closure;
use Illuminate\Database\Eloquent\Factories\Factory;
use InvalidArgumentException;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

/**
 * A permanent redirect made by hand, from an address of its own to a destination on another site.
 *
 * @extends Factory<Redirect>
 */
final class RedirectFactory extends Factory
{
    protected $model = Redirect::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'link_id' => Link::factory(),
            'type' => RedirectType::Permanent,
            'origin' => RedirectOrigin::Manual,
            'ends_on' => null,
            'last_used_at' => null,
            'created_by' => null,
        ];
    }

    /**
     * A redirect is an address: one made without at() gets an address of its own.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Redirect $redirect): void {
            if (! $redirect->route()->exists()) {
                $redirect->route()->create(['path' => PagePath::fromString(fake()->unique()->slug(2))->value]);
            }
        });
    }

    public function at(string $path): self
    {
        return $this->has(RouteFactory::new()->at($path), 'route');
    }

    /**
     * To a page, through the destination every link to that page shares.
     */
    public function toPage(Page $page): self
    {
        return $this->state(fn (): array => ['link_id' => self::destination(LinkTarget::page($page->id), fn (): Link => Link::factory()->toPage($page)->create())]);
    }

    /**
     * To an address as typed: a path of the site or an address elsewhere.
     */
    public function toUrl(string $url): self
    {
        $target = LinkTarget::from(['url' => $url]) ?? throw new InvalidArgumentException("No address: [{$url}].");

        return $this->state(fn (): array => ['link_id' => self::destination($target, fn (): Link => Link::factory()->create([
            'target_key' => $target->key(),
            'url' => $url,
            'new_tab' => $target->defaults()->newTab,
        ]))]);
    }

    /**
     * For a while, up to and including its last day, or without an end.
     */
    public function temporary(?string $until = null): self
    {
        return $this->state(fn (): array => ['type' => RedirectType::Temporary, 'ends_on' => $until]);
    }

    public function origin(RedirectOrigin $origin): self
    {
        return $this->state(fn (): array => ['origin' => $origin]);
    }

    /**
     * The page whose address it was, the page that moved away from it or was removed.
     */
    public function fromPage(Page $page): self
    {
        return $this->state(fn (): array => ['from_page_id' => $page->id]);
    }

    /**
     * @param  Closure(): Link  $create
     */
    private static function destination(LinkTarget $target, Closure $create): int
    {
        $id = Link::query()->withKey($target->key())->value('id');

        return is_numeric($id) ? (int) $id : $create()->id;
    }
}
