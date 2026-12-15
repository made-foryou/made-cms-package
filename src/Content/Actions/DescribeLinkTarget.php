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
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Emphasis;

final class DescribeLinkTarget
{
    use AsAction;

    /** The places it lists; the pages counts them all. */
    public const int PLACES = 5;

    /**
     * What the picker of a link shows of a destination before it is chosen, without storing anything: the destination
     * a link to it becomes (MatchAddressToPage, MatchAddressToFile), the page or the document it goes to, how it opens
     * by default (its own when it is stored, else that of its
     * kind), whether a visitor reaches it and at which address, and where it stands on other pages. A place in the
     * draft and in the published version counts once, with the text of the draft, as the editor sees it; a page in the
     * bin and the page being edited are left out.
     */
    public function handle(LinkTarget $target, ?int $exceptPage = null): LinkTargetDescription
    {
        $target = MatchAddressToFile::run(MatchAddressToPage::run($target));
        $page = $target->kind === LinkKind::Page ? Page::query()->withTrashed()->with('route')->find($target->pageId) : null;
        $file = $target->kind === LinkKind::File ? $this->fileOf((int) $target->mediaId) : null;
        $href = $this->hrefOf($target);
        $link = Link::query()->withKey($target->key())->with(['page' => static function (BelongsTo $page): void {
            $page->withTrashed();
        }])->first();

        if ($link === null) {
            return new LinkTargetDescription(
                target: $target,
                exists: false,
                defaults: $target->defaults(),
                standing: LinkStanding::of($target->kind, null, $page?->status, $page?->trashed() ?? false, fileGone: $file === null),
                responseMs: null,
                checkedAt: null,
                places: [],
                pages: 0,
                page: $this->pageOf($page),
                href: $href,
                file: $file,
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
        );
    }

    /**
     * The address a visitor opens: of a page only while it is published, of a file its lasting link while it is there.
     */
    private function hrefOf(LinkTarget $target): ?string
    {
        return match ($target->kind) {
            LinkKind::Page => FindLinks::run([$target->input()])->pagePath((int) $target->pageId),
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
