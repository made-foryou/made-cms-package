<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\AddStrip;
use Made\CmsPackage\Content\Actions\ChangeDraft;
use Made\CmsPackage\Content\Actions\DiscardDraft;
use Made\CmsPackage\Content\Actions\MoveStrip;
use Made\CmsPackage\Content\Actions\PublishPage;
use Made\CmsPackage\Content\Actions\RemoveStrip;
use Made\CmsPackage\Content\Actions\RestoreStrip;
use Made\CmsPackage\Content\Actions\SetStripVisibility;
use Made\CmsPackage\Content\Actions\UpdateStrip;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Data\Strip;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Events\DraftDiscarded;
use Made\CmsPackage\Content\Events\StripRemoved;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    useStripTypes();
});

/**
 * The ids of the strips in their order.
 *
 * @return list<string>
 */
function draftStripIds(PageStrips $strips): array
{
    return array_map(static fn (Strip $strip): string => $strip->id, $strips->strips);
}

/**
 * The working copy of the page as it is stored now.
 */
function storedDraft(Page $page): PageStrips
{
    $stored = Page::query()->findOrFail($page->id);

    return PageStrips::fromArray($stored->draft_strips ?? $stored->strips);
}

/**
 * The title of the first card of a cards strip in the stored draft.
 */
function firstCardTitle(Page $page, string $stripId): mixed
{
    /** @var list<array<string, mixed>> $cards */
    $cards = storedDraft($page)->find($stripId)?->values['kaarten'] ?? [];

    return $cards[0]['titel'] ?? null;
}

it('hands the change the working copy as it is stored, not as the loaded page holds it', function (): void {
    $page = Page::factory()->withDraft([storedStrip(id: 'a')])->create();
    $loaded = Page::query()->findOrFail($page->id);
    $page->draft_strips = [storedStrip(id: 'a'), storedStrip(id: 'b')];
    $page->save();

    $ids = ChangeDraft::run($loaded, static fn (PageStrips $strips): array => draftStripIds($strips));

    expect($ids)->toBe(['a', 'b']);
});

it('hands the change the published strips when the page has no draft', function (): void {
    $page = Page::factory()->published()->withStrips([storedStrip(id: 'a')])->create();

    $ids = ChangeDraft::run($page, static fn (PageStrips $strips): array => draftStripIds($strips));

    expect($ids)->toBe(['a']);
});

it('stores what the change writes on the page and gives back what the change returns', function (): void {
    $page = Page::factory()->withDraft([storedStrip(id: 'a'), storedStrip(id: 'b')])->create();

    $result = ChangeDraft::run($page, static function (PageStrips $strips, Page $page): string {
        $page->draft_strips = $strips->remove('a')->toArray();

        return 'done';
    });

    expect($result)->toBe('done')
        ->and(draftStripIds(storedDraft($page)))->toBe(['b']);
});

it('leaves the page it gets with the stored state', function (): void {
    $page = Page::factory()->withDraft([storedStrip(id: 'a')])->create();
    $loaded = Page::query()->findOrFail($page->id);
    $page->draft_strips = [storedStrip(id: 'a'), storedStrip(id: 'b')];
    $page->save();

    ChangeDraft::run($loaded, static function (PageStrips $strips, Page $page): void {
        $page->draft_strips = $strips->remove('a')->toArray();
    });

    expect(draftStripIds(PageStrips::fromArray($loaded->draft_strips ?? [])))->toBe(['b'])
        ->and($loaded->isDirty())->toBeFalse();
});

it('stores nothing when the change throws', function (): void {
    $draft = [storedStrip(id: 'a')];
    $page = Page::factory()->withDraft($draft)->create();

    expect(fn (): mixed => ChangeDraft::run($page, static function (PageStrips $strips, Page $page): never {
        $page->draft_strips = [];
        $page->save();

        throw new RuntimeException('Refused.');
    }))->toThrow(RuntimeException::class, 'Refused.');

    expect(Page::query()->findOrFail($page->id)->draft_strips)->toBeStoredAs($draft);
});

it('reads the page inside its transaction', function (): void {
    $page = Page::factory()->withDraft([storedStrip(id: 'a')])->create();
    $outside = DB::transactionLevel();
    $levels = [];

    DB::listen(static function (QueryExecuted $query) use (&$levels): void {
        if (str_starts_with($query->sql, 'select') && str_contains($query->sql, 'cms_pages')) {
            $levels[] = DB::transactionLevel();
        }
    });

    ChangeDraft::run($page, static fn (PageStrips $strips): int => $strips->count());

    expect($levels)->toBe([$outside + 1]);
});

it('refuses a page that was deleted after it was loaded', function (): void {
    $page = Page::factory()->withDraft([storedStrip(id: 'a')])->create();
    $loaded = Page::query()->findOrFail($page->id);
    $page->delete();

    expect(fn (): mixed => ChangeDraft::run($loaded, static fn (PageStrips $strips): int => $strips->count()))
        ->toThrow(ModelNotFoundException::class);
});

it('dispatches the events of the change after the commit', function (): void {
    $page = Page::factory()->withDraft([storedStrip(id: 'a')])->create();
    $outside = DB::transactionLevel();
    $dispatched = [];

    Event::listen(StripRemoved::class, static function () use (&$dispatched): void {
        $dispatched[] = DB::transactionLevel();
    });

    ChangeDraft::run($page, static function (PageStrips $strips, Page $page) use (&$dispatched): void {
        $page->draft_strips = $strips->remove('a')->toArray();
        StripRemoved::dispatch($page, $strips->strips[0]);

        expect($dispatched)->toBe([]);
    });

    expect($dispatched)->toBe([$outside]);
});

it('waits for the commit of a transaction of the host around it', function (): void {
    $page = Page::factory()->withDraft([storedStrip(id: 'a')])->create();
    $dispatched = 0;

    Event::listen(DraftDiscarded::class, static function () use (&$dispatched): void {
        $dispatched++;
    });

    DB::transaction(static function () use ($page, &$dispatched): void {
        DiscardDraft::run($page);

        expect($dispatched)->toBe(0);
    });

    expect($dispatched)->toBe(1);
});

it('keeps a change to another strip that was stored after the page was loaded', function (Closure $change, Closure $changed): void {
    $page = Page::factory()->published()->withStrips([storedStrip(id: 'a'), storedStrip(id: 'b')])->create();
    $loaded = Page::query()->findOrFail($page->id);

    UpdateStrip::run(Page::query()->findOrFail($page->id), 'b', ['kaarten' => [['titel' => 'Elders']]], chooseLevels: true);
    $change($loaded);

    expect(firstCardTitle($page, 'b'))->toBe('Elders')
        ->and($changed(storedDraft($page)))->toBeTrue();
})->with([
    'AddStrip' => [
        static fn (Page $page): Strip => AddStrip::run($page, 'cards', 0),
        static fn (PageStrips $strips): bool => $strips->count() === 3,
    ],
    'UpdateStrip' => [
        static fn (Page $page): Strip => UpdateStrip::run($page, 'a', ['kaarten' => [['titel' => 'Hier']]], chooseLevels: true),
        static fn (PageStrips $strips): bool => ($strips->find('a')?->values['kaarten'][0]['titel'] ?? null) === 'Hier',
    ],
    'MoveStrip' => [
        static fn (Page $page): mixed => MoveStrip::run($page, 'a', 1),
        static fn (PageStrips $strips): bool => draftStripIds($strips) === ['b', 'a'],
    ],
    'RemoveStrip' => [
        static fn (Page $page): Strip => RemoveStrip::run($page, 'a'),
        static fn (PageStrips $strips): bool => draftStripIds($strips) === ['b'],
    ],
    'SetStripVisibility' => [
        static fn (Page $page): Strip => SetStripVisibility::run($page, 'a', false),
        static fn (PageStrips $strips): bool => $strips->find('a')?->visible === false,
    ],
    'RestoreStrip' => [
        static fn (Page $page): Strip => RestoreStrip::run($page, new Strip('c', 'cards', true, ['kaarten' => []]), 0, chooseLevels: true),
        static fn (PageStrips $strips): bool => draftStripIds($strips) === ['c', 'a', 'b'],
    ],
]);

it('drops a draft that no longer changes anything', function (): void {
    $page = Page::factory()->published()->withStrips([storedStrip(id: 'a'), storedStrip(id: 'b')])
        ->withDraft([storedStrip(id: 'b'), storedStrip(id: 'a')])
        ->create();

    ChangeDraft::run($page, static function (PageStrips $strips, Page $page): void {
        $page->draft_strips = $strips->move('a', 0)->toArray();
    });

    expect(Page::query()->findOrFail($page->id)->draft_strips)->toBeNull()
        ->and($page->draft_strips)->toBeNull();
});

it('keeps a draft that still changes something', function (): void {
    $page = Page::factory()->published()->withStrips([storedStrip(id: 'a'), storedStrip(id: 'b')])->create();

    ChangeDraft::run($page, static function (PageStrips $strips, Page $page): void {
        $page->draft_strips = $strips->move('a', 1)->toArray();
    });

    expect(draftStripIds(storedDraft($page)))->toBe(['b', 'a']);
});

it('drops the draft of a page that was never published once it holds what the page holds', function (): void {
    $page = Page::factory()->withDraft([storedStrip(id: 'a')])->create();

    ChangeDraft::run($page, static function (PageStrips $strips, Page $page): void {
        $page->draft_strips = $strips->remove('a')->toArray();
    });

    expect(Page::query()->findOrFail($page->id)->draft_strips)->toBeNull();
});

it('publishes the draft as it is stored, not as the loaded page holds it', function (): void {
    $page = Page::factory()->published()->withStrips([storedStrip(id: 'a')])->create();
    $loaded = Page::query()->findOrFail($page->id);

    UpdateStrip::run(Page::query()->findOrFail($page->id), 'a', ['kaarten' => [['titel' => 'Nieuw']]], chooseLevels: true);
    PublishPage::run($loaded);

    $stored = Page::query()->findOrFail($page->id);

    expect($stored->draft_strips)->toBeNull()
        ->and(PageStrips::fromArray($stored->strips)->find('a')?->values['kaarten'][0]['titel'] ?? null)->toBe('Nieuw');
});

it('discards the draft as it is stored, not as the loaded page holds it', function (): void {
    Event::fake([DraftDiscarded::class]);
    $page = Page::factory()->published()->withStrips([storedStrip(id: 'a')])->create();
    $loaded = Page::query()->findOrFail($page->id);

    UpdateStrip::run(Page::query()->findOrFail($page->id), 'a', ['kaarten' => [['titel' => 'Nieuw']]], chooseLevels: true);
    DiscardDraft::run($loaded);

    expect(Page::query()->findOrFail($page->id)->draft_strips)->toBeNull();
    Event::assertDispatched(DraftDiscarded::class);
});

describe('the start of the draft', function (): void {
    it('starts the draft at the first change', function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-11-20 10:00:00'));
        $page = Page::factory()->published()->withStrips([storedStrip(id: 'a'), storedStrip(id: 'b')])->create();

        ChangeDraft::run($page, static function (PageStrips $strips, Page $page): void {
            $page->draft_strips = $strips->move('a', 1)->toArray();
        });

        expect(Page::query()->findOrFail($page->id)->draft_started_at?->toDateTimeString())->toBe('2026-11-20 10:00:00');
    });

    it('keeps the start of the draft at a later change', function (): void {
        $page = Page::factory()->published()->withStrips([storedStrip(id: 'a'), storedStrip(id: 'b'), storedStrip(id: 'c')])
            ->withDraft([storedStrip(id: 'b'), storedStrip(id: 'a'), storedStrip(id: 'c')])
            ->draftSince(CarbonImmutable::parse('2026-11-14 09:00:00'))
            ->create();

        ChangeDraft::run($page, static function (PageStrips $strips, Page $page): void {
            $page->draft_strips = $strips->move('c', 0)->toArray();
        });

        expect(Page::query()->findOrFail($page->id)->draft_started_at?->toDateTimeString())->toBe('2026-11-14 09:00:00');
    });

    it('forgets the start once the draft no longer changes anything', function (): void {
        $page = Page::factory()->published()->withStrips([storedStrip(id: 'a'), storedStrip(id: 'b')])
            ->withDraft([storedStrip(id: 'b'), storedStrip(id: 'a')])
            ->create();

        ChangeDraft::run($page, static function (PageStrips $strips, Page $page): void {
            $page->draft_strips = $strips->move('a', 0)->toArray();
        });

        expect(Page::query()->findOrFail($page->id)->draft_started_at)->toBeNull();
    });

    it('forgets the start once the draft is published or discarded', function (Closure $end): void {
        $page = Page::factory()->published()->withStrips([storedStrip(id: 'a', values: ['kaarten' => []])])->create();
        UpdateStrip::run($page, 'a', ['kaarten' => [['titel' => 'Nieuw']]], chooseLevels: true);

        $end(Page::query()->findOrFail($page->id));

        expect(Page::query()->findOrFail($page->id)->draft_started_at)->toBeNull();
    })->with([
        'published' => [static fn (Page $page) => PublishPage::run($page)],
        'discarded' => [static fn (Page $page) => DiscardDraft::run($page)],
    ]);
});

describe('who changed the page last', function (): void {
    it('notes the editor of every change of the draft', function (Closure $change): void {
        $editor = Editor::factory()->create();
        $page = Page::factory()->published()->withStrips([storedStrip(id: 'a', values: ['kaarten' => []]), storedStrip(id: 'b')])
            ->withDraft([storedStrip(id: 'b'), storedStrip(id: 'a', values: ['kaarten' => []])])
            ->create();

        $change($page, $editor->id);

        expect(Page::query()->findOrFail($page->id)->updated_by)->toBe($editor->id);
    })->with([
        'AddStrip' => [static fn (Page $page, int $editor): mixed => AddStrip::run($page, 'cards', 0, editorId: $editor)],
        'UpdateStrip' => [static fn (Page $page, int $editor): mixed => UpdateStrip::run($page, 'a', ['kaarten' => [['titel' => 'Hier']]], chooseLevels: true, editorId: $editor)],
        'MoveStrip' => [static fn (Page $page, int $editor): mixed => MoveStrip::run($page, 'b', 1, editorId: $editor)],
        'RemoveStrip' => [static fn (Page $page, int $editor): mixed => RemoveStrip::run($page, 'a', editorId: $editor)],
        'SetStripVisibility' => [static fn (Page $page, int $editor): mixed => SetStripVisibility::run($page, 'a', false, editorId: $editor)],
        'RestoreStrip' => [static fn (Page $page, int $editor): mixed => RestoreStrip::run($page, new Strip('c', 'cards', true, ['kaarten' => []]), 0, chooseLevels: true, editorId: $editor)],
        'PublishPage' => [static fn (Page $page, int $editor): mixed => PublishPage::run($page, editorId: $editor)],
        'DiscardDraft' => [static fn (Page $page, int $editor): mixed => DiscardDraft::run($page, editorId: $editor)],
    ]);

    it('notes the editor whose change leaves a draft without changes, which goes', function (): void {
        $editor = Editor::factory()->create();
        $page = Page::factory()->published()->withStrips([storedStrip(id: 'a'), storedStrip(id: 'b')])
            ->withDraft([storedStrip(id: 'b'), storedStrip(id: 'a')])
            ->create();

        MoveStrip::run($page, 'a', 0, editorId: $editor->id);

        $stored = Page::query()->findOrFail($page->id);
        expect($stored->draft_strips)->toBeNull()
            ->and($stored->updated_by)->toBe($editor->id);
    });

    it('leaves who changed the page last when a change writes nothing', function (): void {
        $before = Editor::factory()->create();
        $page = Page::factory()->published()->withStrips([storedStrip(id: 'a')])->create(['updated_by' => $before->id]);

        ChangeDraft::run($page, static fn (): null => null, Editor::factory()->create()->id);
        DiscardDraft::run($page, editorId: Editor::factory()->create()->id);

        expect(Page::query()->findOrFail($page->id)->updated_by)->toBe($before->id);
    });

    it('does not know who changed the draft when a change comes without an editor', function (): void {
        $page = Page::factory()->published()->withStrips([storedStrip(id: 'a'), storedStrip(id: 'b')])
            ->create(['updated_by' => Editor::factory()->create()->id]);

        MoveStrip::run($page, 'a', 1);

        expect(Page::query()->findOrFail($page->id)->updated_by)->toBeNull();
    });
});

it('makes the links of a page destinations when it changes, the published ones too, and keeps where they are', function (): void {
    $target = Page::factory()->published()->at('/over-ons')->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['kop' => 'Live', 'actie' => ['text' => 'Over ons', 'link' => ['page' => $target->id]], 'knoppen' => [['id' => '0a3e5b9c-1d2f-4a6b-8c7d-9e0f1a2b3c4d', 'tekst' => 'Een', 'gaat_naar' => ['url' => '/een']]]], id: 'a')])
        ->create();

    UpdateStrip::run($page, 'a', ['kop' => 'Concept', 'knoppen' => [['id' => '0a3e5b9c-1d2f-4a6b-8c7d-9e0f1a2b3c4d', 'tekst' => 'Een', 'gaat_naar' => ['link' => Link::factory()->create()->id]]]], chooseLevels: true);

    $link = Link::query()->where('page_id', $target->id)->sole();
    $stored = Page::query()->findOrFail($page->id);

    expect($stored->strips[0]['values']['actie']['link'])->toBe(['link' => $link->id])
        ->and($stored->draft_strips[0]['values']['actie']['link'])->toBe(['link' => $link->id])
        ->and(LinkUsage::query()->onPage($stored)->where('field', 'actie.link')->pluck('version')->map(static fn (UsageVersion $version): string => $version->value)->sort()->values()->all())->toBe(['draft', 'published']);
});

it('drops a draft that holds the links of the published version in their old form', function (): void {
    $target = Page::factory()->published()->at('/over-ons')->create();
    $link = Link::factory()->toPage($target)->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['kop' => 'Live', 'actie' => ['text' => 'Over ons', 'link' => ['link' => $link->id]], 'knoppen' => [['id' => '0a3e5b9c-1d2f-4a6b-8c7d-9e0f1a2b3c4d', 'tekst' => 'Een', 'gaat_naar' => ['url' => '/een']]]], id: 'a')])
        ->withDraft([storedStrip('hero', ['kop' => 'Weg', 'actie' => ['text' => 'Over ons', 'link' => ['link' => $link->id]], 'knoppen' => [['id' => '0a3e5b9c-1d2f-4a6b-8c7d-9e0f1a2b3c4d', 'tekst' => 'Een', 'gaat_naar' => ['url' => '/een']]]], id: 'a')])
        ->create();

    UpdateStrip::run($page, 'a', ['kop' => 'Live', 'actie' => ['text' => 'Over ons', 'link' => ['page' => $target->id]]], chooseLevels: true);

    expect(Page::query()->findOrFail($page->id)->draft_strips)->toBeNull();
});

it('moves neither the moment nor the editor of a change when it only makes links destinations', function (): void {
    $editor = Editor::factory()->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('hero', ['actie' => ['text' => 'Bond', 'link' => ['url' => 'https://www.nttb.nl']]], id: 'a')])
        ->create(['updated_at' => '2026-11-20 10:30:00', 'updated_by' => null]);

    ChangeDraft::run($page, static fn (): null => null, $editor->id);

    $stored = Page::query()->findOrFail($page->id);

    expect($stored->strips[0]['values']['actie']['link'])->toBe(['link' => Link::query()->sole()->id])
        ->and($stored->updated_at->format('Y-m-d H:i:s'))->toBe('2026-11-20 10:30:00')
        ->and($stored->updated_by)->toBeNull();
});

it('fixes the anchors of the strips of both versions, without moving the moment or the editor', function (): void {
    $editor = Editor::factory()->create();
    $page = Page::factory()->published()
        ->withStrips([storedStrip('cards', id: 'a')])
        ->withDraft([storedStrip('cards', id: 'n'), storedStrip('cards', id: 'a')])
        ->create(['updated_at' => '2026-11-20 10:30:00', 'updated_by' => null]);

    ChangeDraft::run($page, static fn (): null => null, $editor->id);

    $stored = Page::query()->findOrFail($page->id);

    expect($stored->strip_anchors)->toBe(['a' => 'cards', 'n' => 'cards-2'])
        ->and($stored->updated_at->format('Y-m-d H:i:s'))->toBe('2026-11-20 10:30:00')
        ->and($stored->updated_by)->toBeNull();
});

it('keeps the anchor of a strip when a strip of its type comes before it', function (): void {
    $page = Page::factory()->withStrips([storedStrip('cards', id: 'a')])->create();
    ChangeDraft::run($page, static fn (): null => null);

    AddStrip::run($page, 'cards', 0);

    expect(Page::query()->findOrFail($page->id)->strip_anchors)->toMatchArray(['a' => 'cards'])
        ->and(array_values(Page::query()->findOrFail($page->id)->strip_anchors ?? []))->toContain('cards-2');
});
