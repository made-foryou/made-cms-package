<?php

declare(strict_types=1);

namespace Made\CmsPackage\Database\Factories\Access;

use Illuminate\Database\Eloquent\Factories\Factory;
use Made\CmsPackage\Access\Models\SiteVersion;

/**
 * @extends Factory<SiteVersion>
 */
final class SiteVersionFactory extends Factory
{
    protected $model = SiteVersion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'version' => '0.2.0',
            'first_ran_at' => now(),
        ];
    }
}
