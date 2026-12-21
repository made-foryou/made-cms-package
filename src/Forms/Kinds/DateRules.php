<?php

declare(strict_types=1);

namespace Made\CmsPackage\Forms\Kinds;

use Made\CmsPackage\Forms\Enums\EarliestDay;
use Made\CmsPackage\Forms\Enums\FormDefinitionError;
use Made\CmsPackage\Forms\Enums\LatestDay;

final class DateRules extends KindRules
{
    public function tidy(array $settings, string $path): array
    {
        $this->refuseUnknown($settings, ['earliest', 'latest'], $path);

        $earliest = $this->tidyCase($settings, 'earliest', EarliestDay::class, null, $path);
        $latest = $this->tidyCase($settings, 'latest', LatestDay::class, null, $path);

        $this->refuseWhen(
            $latest === LatestDay::Today->value && in_array($earliest, [EarliestDay::Tomorrow->value, EarliestDay::Week->value], true),
            "{$path}.latest",
            FormDefinitionError::RangeReversed,
        );

        return ['earliest' => $earliest, 'latest' => $latest];
    }
}
