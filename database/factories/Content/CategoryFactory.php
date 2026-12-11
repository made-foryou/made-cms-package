<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Content;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Content\Data\CategoryName;
use Made\CmsPackage\Content\Models\Category;

/**
 * A category of the news with a name of its own, last in the order.
 *
 * @extends Factory<Category>
 */
final class CategoryFactory extends Factory
{
    protected $model = Category::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = $this->faker->unique()->numberBetween(1, 1_000_000);
        $name = CategoryName::fromString('Categorie '.$number);

        return [
            'collection' => 'nieuws',
            'name' => $name->value,
            'name_key' => $name->key(),
            'slug' => $name->slug(),
            'position' => $number,
        ];
    }

    /**
     * A name of its own, with the slug made from it.
     */
    public function named(string $name): self
    {
        $category = CategoryName::fromString($name);

        return $this->state(fn (): array => ['name' => $category->value, 'name_key' => $category->key(), 'slug' => $category->slug()]);
    }

    public function withSlug(string $slug): self
    {
        return $this->state(fn (): array => ['slug' => $slug]);
    }

    public function inCollection(string $collection): self
    {
        return $this->state(fn (): array => ['collection' => $collection]);
    }

    public function atPosition(int $position): self
    {
        return $this->state(fn (): array => ['position' => $position]);
    }
}
