<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Content;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Models\Tag;

/**
 * A tag with a name of its own.
 *
 * @extends Factory<Tag>
 */
final class TagFactory extends Factory
{
    protected $model = Tag::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = TagName::fromString('Tag '.$this->faker->unique()->numberBetween(1, 1_000_000));

        return ['name' => $name->value, 'key' => $name->key()];
    }

    public function named(string $name): self
    {
        $tag = TagName::fromString($name);

        return $this->state(fn (): array => ['name' => $tag->value, 'key' => $tag->key()]);
    }
}
