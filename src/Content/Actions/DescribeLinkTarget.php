<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Builders\LinkUsageBuilder;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\LinkTargetDescription;
use Made\CmsPackage\Content\Data\LinkTargetFile;
use Made\CmsPackage\Content\Data\LinkTargetPage;
use Made\CmsPackage\Content\Data\LinkTargetPlace;
use Made\CmsPackage\Content\Data\LinkTargetStrip;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Data\Strip;
use Made\CmsPackage\Content\Data\StripAnchors;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Content\Strips\StripTypes;

final class DescribeLinkTarget
{
    use AsAction;

    /** The places it lists; the pages counts them all. */
    public const int PLACES = 5;

    public function __construct(
        private readonly StripTypes $types,
    ) {}

    /**
     * What the picker of a link shows of a destination before it is chosen, without storing anything: the destination
     * a link to it becomes (MatchAddressToPage, MatchAddressToFile, MatchAddressToStrip with a bare anchor on the page
     * being edited), the page, the strip or the document it goes to,
     * how it opens by default (its own when it is stored, else that of its kind), whether a visitor reaches it and at
     * which address, and where it stands on other pages. Of a page or a strip it lists the strips of the page to choose
     * from. A place in the draft and in the published version counts once, with the text of the draft, as the editor
     * sees it; a page in the bin and the page being edited are left out.
     */
    public function handle(LinkTarget $target, ?int $exceptPage = null): LinkTargetDescription
    {
        $target = MatchAddressToStrip::run(MatchAddressToFile::run(MatchAddressToPage::run($target)), $exceptPage === null ? null : Page::query()->find($exceptPage));
        $page = in_array($target->kind, [LinkKind::Page, LinkKind::Strip], true) ? Page::query()->withTrashed()->with('route')->find($target->pageId) : null;
        $file = $target->kind === LinkKind::File ? $this->fileOf((int) $target->mediaId) : null;
        $href = $this->hrefOf($target);
        $strips = $page === null ? [] : $this->stripsOf($page);
        $strip = $page === null || $target->stripId === null ? null : $this->stripOf($page, $target->stripId);
        $link = Link::query()->withKey($target->key())->with(['page' => static function (BelongsTo $page): void {
            $page->withTrashed();
        }])->first();

        if ($link === null) {
            return new LinkTargetDescription(
                target: $target,
                exists: false,
                defaults: $target->defaults(),
                standing: LinkStanding::of($target->kind, null, $page?->status, $page?->trashed() ?? false, fileGone: $file === null, strip: $strip?->presence),
                responseMs: null,
                checkedAt: null,
                places: [],
                pages: 0,
                page: $this->pageOf($page),
                href: $href,
                file: $file,
                strips: $strips,
                strip: $strip,
            );
        }

        $places = $this->placesOf($link, $exceptPage);

        return new LinkTargetDescription(
            target: $target,
            exists: true,
            defaults: LinkOptions::fromColumns($link->new_tab, $link->nofollow, $link->sponsored, $link->ugc),
            standing: LinkStanding::ofLink($link),
            responseMs: $link->response_ms,
            checkedAt: $link->checked_at,
            places: array_slice($places, 0, self::PLACES),
            pages: count(array_unique(array_map(static fn (LinkTargetPlace $place): int => $place->pageId, $places))),
            page: $this->pageOf($page),
            href: $href,
            file: $file,
            strips: $strips,
            strip: $strip,
        );
    }

    /**
     * The address a visitor opens: of a page only while it is published, of a strip while the published page shows it,
     * of a file its lasting link while it is there.
     */
    private function hrefOf(LinkTarget $target): ?string
    {
        return match ($target->kind) {
            LinkKind::Page => FindLinks::run([$target->input()])->pagePath((int) $target->pageId),
            LinkKind::Strip => FindLinks::run([$target->input()])->stripPath((int) $target->pageId, (string) $target->stripId),
            LinkKind::File => FindLinks::run([$target->input()])->fileUrl((int) $target->mediaId),
            default => $target->href(),
        };
    }

    /**
     * The document a link goes to, without asking the media disk; null when it left the library or is no document.
     */
    private function fileOf(int $id): ?LinkTargetFile
    {
        $file = Media::query()->ofKind(MediaKind::Document)->with('folder')->find($id);

        return $file === null ? null : new LinkTargetFile(
            id: $file->id,
            name: $file->name,
            extension: strtolower(pathinfo($file->path, PATHINFO_EXTENSION)),
            size: $file->size,
            folder: $file->folder?->name,
        );
    }

    /**
     * The strips of the working copy of the page (the draft, else the published version) of a type in the catalogue,
     * in order.
     *
     * @return list<LinkTargetStrip>
     */
    private function stripsOf(Page $page): array
    {
        $anchors = AnchorStrips::run($page);
        $strips = [];

        foreach (PageStrips::fromArray($page->draft_strips ?? $page->strips)->strips as $strip) {
            if ($this->types->has($strip->type)) {
                $strips[] = $this->describeStrip($page, $strip, $anchors);
            }
        }

        return $strips;
    }

    /**
     * The strip of a strip destination as the working copy holds it, else as the published version does; null when
     * neither holds it or its type left the catalogue.
     */
    private function stripOf(Page $page, string $id): ?LinkTargetStrip
    {
        $strip = PageStrips::fromArray($page->draft_strips ?? $page->strips)->find($id) ?? PageStrips::fromArray($page->strips)->find($id);

        return $strip === null || ! $this->types->has($strip->type) ? null : $this->describeStrip($page, $strip, AnchorStrips::run($page));
    }

    private function describeStrip(Page $page, Strip $strip, StripAnchors $anchors): LinkTargetStrip
    {
        $type = $this->types->find($strip->type);

        return new LinkTargetStrip(
            id: $strip->id,
            label: $type->label(),
            summary: $type->summary($strip->values),
            anchor: (string) $anchors->of($strip->id),
            presence: LocateStrip::run($page, $strip->id),
        );
    }

    private function pageOf(?Page $page): ?LinkTargetPage
    {
        return $page === null ? null : new LinkTargetPage(
            id: $page->id,
            title: $page->title,
            path: $page->route === null ? null : PagePath::fromString($page->route->path),
            article: $page->collection !== null,
        );
    }

    /**
     * Every place of the destination on a page outside the bin, in the order of the titles of their pages as an editor
     * reads them.
     *
     * @return list<LinkTargetPlace>
     */
    private function placesOf(Link $link, ?int $exceptPage): array
    {
        $usages = LinkUsage::query()->ofLink($link)
            ->whereIn('page_id', Page::query()->select('id'))
            ->when($exceptPage !== null, static fn (LinkUsageBuilder $query): LinkUsageBuilder => $query->where('page_id', '!=', $exceptPage))
            ->with('page')
            ->orderBy('id')
            ->get();

        /** @var array<string, LinkUsage> $byPlace */
        $byPlace = [];

        foreach ($usages as $usage) {
            $place = $usage->page_id.'|'.$usage->strip_id.'|'.$usage->field;

            if (! isset($byPlace[$place]) || $usage->version === UsageVersion::Draft) {
                $byPlace[$place] = $usage;
            }
        }

        $places = array_values($byPlace);
        usort($places, static fn (LinkUsage $one, LinkUsage $other): int => [Emphasis::plain($one->page->title ?? ''), $one->page_id] <=> [Emphasis::plain($other->page->title ?? ''), $other->page_id]);

        return array_map(static fn (LinkUsage $usage): LinkTargetPlace => new LinkTargetPlace(
            pageId: $usage->page_id,
            pageTitle: $usage->page->title ?? '',
            text: $usage->text,
        ), $places);
    }
}
