<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Arr;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkDestinations;
use Made\CmsPackage\Content\Strips\StripType;

final class ExpandLinks
{
    use AsAction;

    /**
     * The values of a strip with every destination ({"link": id}) as a field takes it: a page by its id, anything
     * else as its address, with how it opens there. The side panel shows and sends links that way, and ChangeDraft
     * makes them destinations again. A destination whose page is gone for good stays as it is, so the panel says the
     * page is gone. Every link counts, also one in a field a choice hides, which linkPlaces() leaves out.
     *
     * @param  array<string, mixed>  $values  stored values
     * @return array<string, mixed>
     */
    public function handle(StripType $type, array $values): array
    {
        $stored = [];
        $type->mapLinks($values, static function (array $link) use (&$stored): array {
            $stored[] = $link;

            return $link;
        });

        $links = FindLinks::run($stored);

        return $type->mapLinks($values, static fn (array $link): array => self::given($link, $links));
    }

    /**
     * @param  array<mixed>  $link
     * @return array<mixed>
     */
    private static function given(array $link, LinkDestinations $links): array
    {
        $given = isset($link['link']) && is_numeric($link['link']) ? $links->input((int) $link['link']) : null;

        return $given === null ? $link : [...$given, ...Arr::only($link, ['new_tab', 'rel'])];
    }
}
