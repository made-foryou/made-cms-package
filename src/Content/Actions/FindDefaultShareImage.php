<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\ShareImage;
use Made\CmsPackage\Support\Site;

final class FindDefaultShareImage
{
    use AsAction;

    /**
     * The default image of the site a shared link shows without one of its own (config meta.share_image): an address
     * (absolute, or from the root of the site), or an array with url, width, height and alt. What it cannot read it
     * leaves out; without an address there is none.
     */
    public function handle(): ?ShareImage
    {
        $config = config('made-cms-package.meta.share_image');
        $config = is_string($config) ? ['url' => $config] : $config;

        if (! is_array($config) || ! is_string($config['url'] ?? null)) {
            return null;
        }

        $url = Site::absolute(trim($config['url']));
        $alt = is_string($config['alt'] ?? null) ? Str::squish($config['alt']) : '';

        return $url === null ? null : new ShareImage(
            url: $url,
            width: self::pixels($config['width'] ?? null),
            height: self::pixels($config['height'] ?? null),
            alt: $alt === '' ? null : $alt,
        );
    }

    private static function pixels(mixed $value): ?int
    {
        $pixels = is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : 0;

        return $pixels > 0 ? $pixels : null;
    }
}
