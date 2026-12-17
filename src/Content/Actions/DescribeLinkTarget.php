<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Builders\LinkUsageBuilder;
use Made\CmsPackage\Content\Data\LinkedPlace;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\LinkTargetDescription;
use Made\CmsPackage\Content\Data\LinkTargetFile;
use Made\CmsPackage\Content\Data\LinkTargetPage;
use Made\CmsPackage\Content\Data\LinkTargetPlace;
use Made\CmsPackage\Content\Data\Strip;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

final class DescribeLinkTarget
{
    use AsAction;

    /** The places it lists; the pages counts them all. */
    public const int PLACES = 5;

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
        $media = $target->kind === LinkKind::File ? Media::query()->ofKind(MediaKind::Document)->with('folder')->find($target->mediaId) : null;
        $file = $media === null ? null : LinkTargetFile::of($media);
        $href = $this->hrefOf($target);
        $strips = $page === null ? [] : ListLinkStrips::run($page);
        $strip = $page === null || $target->stripId === null ? null : FindLinkStrip::run($page, $target->stripId);
        $goesTo = $page === null ? null : LinkTargetPage::of($page);
        $link = Link::query()->withKey($target->key())->with(['page' => static function (BelongsTo $page): void {
            $page->withTrashed();
        }])->first();

        if ($link === null) {
            return new LinkTargetDescription(
                target: $target,
                linkId: null,
                defaults: $target->defaults(),
                standing: LinkStanding::of($target->kind, null, $page?->status, $page?->trashed() ?? false, fileGone: $file === null, strip: $strip?->presence),
                responseMs: null,
                checkedAt: null,
                places: [],
                pages: 0,
                page: $goesTo,
                href: $href,
                file: $file,
                strips: $strips,
                strip: $strip,
            );
        }

        $places = $this->placesOf($link, $exceptPage);

        return new LinkTargetDescription(
            target: $target,
            linkId: $link->id,
            defaults: LinkOptions::fromColumns($link->new_tab, $link->nofollow, $link->sponsored, $link->ugc),
            standing: LinkStanding::ofLink($link),
            responseMs: $link->response_ms,
            checkedAt: $link->checked_at,
            places: array_slice($places, 0, self::PLACES),
            pages: count(array_unique(array_map(static fn (LinkTargetPlace $place): int => $place->pageId, $places))),
            page: $goesTo,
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
     * Every place of the destination on a page outside the bin.
     *
     * @return list<LinkTargetPlace>
     */
    private function placesOf(Link $link, ?int $exceptPage): array
    {
        $usages = LinkUsage::query()->ofLink($link)->outsideBin()
            ->when($exceptPage !== null, static fn (LinkUsageBuilder $query): LinkUsageBuilder => $query->where('page_id', '!=', $exceptPage))
            ->orderBy('id')
            ->get();

        return array_map(static fn (LinkedPlace $place): LinkTargetPlace => new LinkTargetPlace(
            pageId: $place->pageId,
            pageTitle: $place->pageTitle,
            text: $place->text,
        ), ListLinkPlaces::run($usages));
    }
}
