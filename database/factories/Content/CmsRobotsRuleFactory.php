<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Content;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Content\Models\CmsRobotsRule;

/**
 * A rule for every robot that keeps it away from the results of the search of the site, without a note.
 *
 * @extends Factory<CmsRobotsRule>
 */
final class CmsRobotsRuleFactory extends Factory
{
    protected $model = CmsRobotsRule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'path' => '/zoeken',
        ];
    }
}
