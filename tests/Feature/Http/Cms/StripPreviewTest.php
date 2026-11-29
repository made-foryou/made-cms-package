<?php

declare(strict_types=1);

use Made\CmsPackage\Http\Cms\StripPreview;

it('gives the address of the picture of a strip type with its size', function (): void {
    $public = usePublicFolder();
    $moment = previewPicture($public, 'cms/strips/hero.webp', 1440, 600);

    expect(StripPreview::of('cms/strips/hero.webp'))->toBe([
        'url' => asset('cms/strips/hero.webp').'?v='.$moment,
        'width' => 1440,
        'height' => 600,
    ]);
});

it('gives the address from the root of the site, whatever the address of the request', function (): void {
    $public = usePublicFolder();
    previewPicture($public, 'faq.webp', 1440, 994);

    expect(StripPreview::of('faq.webp'))->toMatchArray(['width' => 1440, 'height' => 994])
        ->and(StripPreview::of('faq.webp')['url'] ?? '')->toStartWith(rtrim((string) config('app.url'), '/').'/faq.webp?v=');
});

it('gives no picture without a path, for a file that is missing or for a file that is no picture', function (string $contents): void {
    $public = usePublicFolder();
    file_put_contents($public.'/kapot.webp', $contents);

    expect(StripPreview::of(null))->toBeNull()
        ->and(StripPreview::of('ontbreekt.webp'))->toBeNull()
        ->and(StripPreview::of('kapot.webp'))->toBeNull();
})->with([
    'empty' => '',
    'text' => 'geen afbeelding',
]);

it('gives no picture for a folder', function (): void {
    $public = usePublicFolder();
    mkdir($public.'/map.webp');

    expect(StripPreview::of('map.webp'))->toBeNull();
});
