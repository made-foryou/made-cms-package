<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Made\CmsPackage\Content\Actions\ReplaceLink;
use Made\CmsPackage\Content\Actions\ResolveLink;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkReplacementRefusal;
use Made\CmsPackage\Content\Exceptions\LinkReplacementRefused;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

beforeEach(function (): void {
    useStripTypes();
    config(['app.url' => 'https://site.example']);
    Http::fake(['*' => Http::response('', 200)]);
    $this->from = address('https://old.example.org/club', LinkCheckStatus::Broken);
    $this->from->update(['new_tab' => true, 'sponsored' => true]);
    $this->following = pageLinking('Teams', [heroTo($this->from, 'a')]);
    $this->choosing = pageLinking('Contact', [heroTo($this->from, 'b', own: ['new_tab' => false])]);
});

/**
 * What an editor types at "Vervang door" as an address.
 */
function typedTarget(string $address): LinkTarget
{
    return LinkTarget::from(['url' => $address]) ?? throw new InvalidArgumentException($address);
}

/**
 * The value of the button of the hero on a page, as it is stored now.
 *
 * @return array<mixed>
 */
function buttonOf(Page $page): array
{
    return $page->refresh()->strips[0]['values']['actie']['link'];
}

it('sends every place of a destination to a page at once, following its default and keeping what a place chose', function (): void {
    $contact = Page::factory()->published()->at('/contact')->create();

    $replaced = ReplaceLink::run($this->from, typedTarget('/contact'));
    $to = Link::query()->where('page_id', $contact->id)->sole();

    expect($replaced->linkId)->toBe($to->id)
        ->and($replaced->moved->pages)->toBe(2)
        ->and($replaced->moved->places)->toBe(2)
        ->and(buttonOf($this->following))->toBe(['link' => $to->id])
        ->and(buttonOf($this->choosing))->toBe(['link' => $to->id, 'new_tab' => false]);
});

it('makes what is typed the destination it is: a strip, an email address, the end of a redirect', function (Closure $target, Closure $expected): void {
    $replaced = ReplaceLink::run($this->from, $target());

    expect(Link::query()->findOrFail($replaced->linkId))->toMatchArray($expected());
})->with([
    'a strip by its anchor' => [
        function (): LinkTarget {
            Page::factory()->published()->at('/lid-worden')->withStrips([storedStrip('hero', id: 'h')])->create();

            return typedTarget('/lid-worden#hero');
        },
        fn (): array => ['kind' => LinkKind::Strip->value, 'strip_id' => 'h'],
    ],
    'an email address' => [
        fn (): LinkTarget => typedTarget('mailto:info@example.org'),
        fn (): array => ['kind' => LinkKind::Email->value, 'email' => 'info@example.org'],
    ],
    'the end of a permanent redirect at the address' => [
        function (): LinkTarget {
            $route = Page::factory()->published()->at('/route')->create(['title' => 'Route']);
            Redirect::factory()->at('/oude-route')->create(['link_id' => ResolveLink::run(LinkTarget::page($route->id))?->id]);

            return typedTarget('/oude-route');
        },
        fn (): array => ['kind' => LinkKind::Page->value, 'page_id' => Page::query()->where('title', 'Route')->value('id')],
    ],
]);

it('lets a new address elsewhere take over the default of the address elsewhere it replaces', function (): void {
    $replaced = ReplaceLink::run($this->from, typedTarget('https://new.example.org/club'));

    expect(Link::query()->findOrFail($replaced->linkId))->toMatchArray(['new_tab' => true, 'sponsored' => true, 'nofollow' => false])
        ->and(buttonOf($this->following))->toBe(['link' => $replaced->linkId]);
});

it('keeps the default of an address that was a destination already', function (): void {
    $known = address('https://known.example.org');
    $known->update(['new_tab' => false, 'nofollow' => true]);

    ReplaceLink::run($this->from, typedTarget('https://known.example.org'));

    expect($known->refresh())->toMatchArray(['new_tab' => false, 'nofollow' => true, 'sponsored' => false]);
});

it('asks an address right after, so the screen tells at once whether it works', function (): void {
    $replaced = ReplaceLink::run($this->from, typedTarget('https://new.example.org/club'));

    expect(Link::query()->findOrFail($replaced->linkId))
        ->check_status->toBe(LinkCheckStatus::Works)
        ->checked_at->not->toBeNull();
});

it('refuses a destination a visitor does not reach now, an anchor alone and the same destination, and changes nothing', function (Closure $target, LinkReplacementRefusal $reason): void {
    expect(fn () => ReplaceLink::run($this->from, $target()))
        ->toThrow(fn (LinkReplacementRefused $refused) => expect($refused->reason)->toBe($reason));

    expect(buttonOf($this->following))->toBe(['link' => $this->from->id])
        ->and(buttonOf($this->choosing))->toBe(['link' => $this->from->id, 'new_tab' => false]);
})->with([
    'the same destination' => [fn (): LinkTarget => typedTarget('https://old.example.org/club'), LinkReplacementRefusal::Same],
    'an anchor alone' => [fn (): LinkTarget => typedTarget('#boven'), LinkReplacementRefusal::Anchor],
    'a page never published' => [fn (): LinkTarget => LinkTarget::page(Page::factory()->at('/concept')->create()->id), LinkReplacementRefusal::Draft],
    'a page in the bin' => [function (): LinkTarget {
        $page = Page::factory()->published()->at('/weg')->create();
        $page->delete();

        return LinkTarget::page($page->id);
    }, LinkReplacementRefusal::InBin],
    'a hidden strip' => [fn (): LinkTarget => LinkTarget::strip(Page::factory()->published()->at('/verborgen')->withStrips([storedStrip('hero', visible: false, id: 'v')])->create()->id, 'v'), LinkReplacementRefusal::Hidden],
    'a page that is gone' => [fn (): LinkTarget => LinkTarget::page(missingId()), LinkReplacementRefusal::Gone],
    'an address that goes round in circles' => [function (): LinkTarget {
        Redirect::factory()->at('/rond')->create(['link_id' => ResolveLink::run(typedTarget('/en-rond'))?->id]);
        Redirect::factory()->at('/en-rond')->create(['link_id' => ResolveLink::run(typedTarget('/rond'))?->id]);

        return typedTarget('/rond');
    }, LinkReplacementRefusal::Loop],
]);
