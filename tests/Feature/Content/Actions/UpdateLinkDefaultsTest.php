<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\FindLinks;
use Made\CmsPackage\Content\Actions\UpdateLinkDefaults;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Fields\Link as LinkField;

/**
 * How a link to a destination opens for a visitor.
 *
 * @param  array<string, mixed>  $own
 * @return array{target: string|null, rel: string|null}
 */
function opens(Link $link, array $own = []): array
{
    $value = ['link' => $link->id, ...$own];
    $rendered = LinkField::rendered($value, FindLinks::run([$value]));

    return ['target' => $rendered['target'] ?? null, 'rel' => $rendered['rel'] ?? null];
}

it('gives a destination another default, which every place follows that made no choice of its own', function (): void {
    $link = Link::factory()->create(['new_tab' => true]);

    $updated = UpdateLinkDefaults::run($link, new LinkOptions(false, [LinkRel::Nofollow, LinkRel::Sponsored]));

    expect($updated->new_tab)->toBeFalse()
        ->and([$updated->nofollow, $updated->sponsored, $updated->ugc])->toBe([true, true, false])
        ->and(opens($link))->toBe(['target' => null, 'rel' => 'nofollow sponsored'])
        ->and(opens($link, ['new_tab' => true, 'rel' => []]))->toBe(['target' => '_blank', 'rel' => 'noopener']);
});

it('keeps the choice of a place while the default is the same for a while', function (): void {
    $link = Link::factory()->create(['new_tab' => true]);

    UpdateLinkDefaults::run($link, new LinkOptions(false, []));
    expect(opens($link, ['new_tab' => false])['target'])->toBeNull();

    UpdateLinkDefaults::run($link, new LinkOptions(true, []));
    expect(opens($link, ['new_tab' => false])['target'])->toBeNull()
        ->and(opens($link)['target'])->toBe('_blank');
});

it('knows only the tab of a page, a strip and a file, as a search engine follows your own site', function (Closure $make): void {
    $link = $make();

    $updated = UpdateLinkDefaults::run($link, new LinkOptions(! $link->new_tab, [LinkRel::Nofollow, LinkRel::Ugc]));

    expect($updated->new_tab)->toBe(! $link->new_tab)
        ->and([$updated->nofollow, $updated->sponsored, $updated->ugc])->toBe([false, false, false]);
})->with([
    'a page' => [fn (): Link => Link::factory()->toPage(Page::factory()->create())->create()],
    'a strip' => [fn (): Link => Link::factory()->toStrip(Page::factory()->create(), 'a')->create()],
    'a file' => [fn (): Link => Link::factory()->toFile(Media::factory()->create())->create()],
]);

it('leaves an email and a phone number as they are: they open a program', function (LinkKind $kind, array $target): void {
    $link = Link::factory()->create(['kind' => $kind, 'url' => null, 'new_tab' => false, 'target_key' => LinkTarget::from($target)?->key(), ...($kind === LinkKind::Email ? ['email' => $target['email']] : ['phone' => $target['tel']])]);

    $updated = UpdateLinkDefaults::run($link, new LinkOptions(true, [LinkRel::Nofollow]));

    expect($updated->new_tab)->toBeFalse()
        ->and($updated->nofollow)->toBeFalse();
})->with([
    'an email' => [LinkKind::Email, ['email' => 'info@site.example']],
    'a phone number' => [LinkKind::Phone, ['tel' => '+31101234567']],
]);
