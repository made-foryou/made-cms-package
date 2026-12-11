<?php

declare(strict_types=1);

use Illuminate\Contracts\Debug\ExceptionHandler;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Content\Actions\FindMedia;
use Made\CmsPackage\Content\Data\MediaFile;
use Made\CmsPackage\Content\Enums\ShareImageRefusal;
use Made\CmsPackage\Content\Exceptions\MediaDiskNotUsable;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Http\Cms\PhotoField;
use Made\CmsPackage\Http\Controllers\Access\LauncherAssetController;

/**
 * The photo field with the texts of the card "Hoe je link gedeeld wordt", holding $file.
 *
 * @param  list<Screen>  $screens
 * @return array<string, mixed>
 */
function photoField(?MediaFile $file, bool $measures, ?string $fallback = null, ?ShareImageRefusal $refusal = null, array $screens = [Screen::Pages]): array
{
    return PhotoField::make(
        name: 'photo',
        id: 'made-cms-photo',
        texts: 'pages.show.share',
        place: 'Nieuw bericht',
        value: $file?->id,
        file: $file,
        refusal: $refusal,
        folder: null,
        screens: $screens,
        measures: $measures,
        fallback: $fallback,
    );
}

function mediaFileOf(Media $media): MediaFile
{
    return FindMedia::run([$media->id])->find($media->id) ?? throw new RuntimeException('The file is gone.');
}

/**
 * @param  array<string, mixed>  $field
 * @return list<string>
 */
function photoNotices(array $field): array
{
    return array_map(static fn (array $notice): string => trim($notice['title'].' '.$notice['text']), $field['notices']);
}

it('says what a link shows without a photo only when it measures', function (): void {
    expect(photoNotices(photoField(null, measures: false)))->toBe([])
        ->and(photoNotices(photoField(null, measures: true)))->toBe([__('made-cms-package::pages.show.share.notices.none')])
        ->and(photoNotices(photoField(null, measures: true, fallback: 'http://localhost/standaard.jpg')))->toBe([__('made-cms-package::pages.show.share.notices.default')]);
});

it('warns about the shape a link cuts only when it measures, and about a missing alt text always', function (): void {
    $file = mediaFileOf(Media::factory()->create(['width' => 1600, 'height' => 1600, 'alt' => null]));

    $alt = __('made-cms-package::pages.show.share.notices.alt_title').' '.__('made-cms-package::pages.show.share.notices.alt');

    $screens = [Screen::Pages, Screen::Media];

    expect(photoNotices(photoField($file, measures: false, screens: $screens)))->toBe([$alt])
        ->and(photoNotices(photoField($file, measures: true, screens: $screens)))->toHaveCount(2)
        ->and(photoNotices(photoField($file, measures: true, screens: $screens))[1])->toBe($alt);
});

it('says why it cannot take the file it holds', function (): void {
    $file = mediaFileOf(Media::factory()->document()->create());

    $field = photoField($file, measures: false, refusal: ShareImageRefusal::of($file->kind, $file->mime));

    expect($field['shown'])->toBeFalse()
        ->and(photoNotices($field))->toBe([__('made-cms-package::pages.show.share.notices.unusable_title').' '.__('made-cms-package::pages.errors.share_image_kind')])
        ->and($field['config']['refusal'])->toBe('kind');
});

it('hands share.js the value, the file and the measures only of a field that measures', function (): void {
    $file = mediaFileOf(Media::factory()->create(['alt' => 'Leden aan de tafels']));

    $field = photoField($file, measures: false);

    expect($field['name'])->toBe('photo')
        ->and($field['value'])->toBe($file->id)
        ->and($field['shown'])->toBeTrue()
        ->and($field['notices'])->toBe([])
        ->and($field['config']['value'])->toBe($file->id)
        ->and($field['config']['file']['id'] ?? null)->toBe($file->id)
        ->and($field['config']['fit'])->toBeNull()
        ->and($field['config']['texts']['place'])->toBe('Nieuw bericht')
        ->and($field['config']['texts'])->each->toBeString()
        ->and($field['script'])->toBe(LauncherAssetController::url('share.js'))
        ->and(photoField($file, measures: true)['config']['fit'])->toMatchArray(['width' => 1200, 'height' => 630]);
});

it('takes each text from the first of its groups that has it', function (): void {
    app('translator')->addLines(['news.show.share.notices.default' => 'Dit bericht gebruikt de standaardafbeelding.'], 'nl', 'made-cms-package');

    $field = PhotoField::make(
        name: 'share_image',
        id: 'made-cms-share',
        texts: ['news.show.share', 'pages.show.share'],
        place: 'Delen',
        value: null,
        file: null,
        refusal: null,
        folder: null,
        screens: [Screen::News],
        measures: true,
        fallback: 'http://localhost/standaard.jpg',
    );

    expect(photoNotices($field))->toBe(['Dit bericht gebruikt de standaardafbeelding.'])
        ->and($field['texts']['none'])->toBe(__('made-cms-package::pages.show.share.notices.none'))
        ->and($field['texts']['pick'])->toBe(__('made-cms-package::pages.show.share.pick'));
});

it('finds the file of a field, and none for no id, a file that is gone or a disk without addresses', function (): void {
    $media = Media::factory()->create();

    expect(PhotoField::file($media->id)?->id)->toBe($media->id)
        ->and(PhotoField::file(null))->toBeNull()
        ->and(PhotoField::file(missingId()))->toBeNull();

    $reported = [];
    app(ExceptionHandler::class)->reportable(function (MediaDiskNotUsable $exception) use (&$reported): void {
        $reported[] = $exception;
    });
    config(['made-cms-package.media.disk' => 'nope']);

    expect(PhotoField::file($media->id))->toBeNull()
        ->and($reported)->toHaveCount(1);
});

it('says what a shared link shows instead without a photo, also when its preview shows nothing of it', function (): void {
    $field = PhotoField::make(
        name: 'photo',
        id: 'made-cms-foto',
        texts: ['news.new.photo', 'pages.show.share'],
        place: 'Nieuw bericht',
        value: null,
        file: null,
        refusal: null,
        folder: null,
        screens: [Screen::News],
        measures: true,
        fallbackNotice: 'default',
    );

    expect(photoNotices($field))->toBe([__('made-cms-package::news.new.photo.notices.default')])
        ->and($field['config'])->toMatchArray(['fallback' => null, 'fallback_notice' => 'default'])
        ->and(photoField(null, measures: true)['config']['fallback_notice'])->toBeNull();
});
