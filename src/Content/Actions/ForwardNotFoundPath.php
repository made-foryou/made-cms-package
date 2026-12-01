<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\ForwardChoice;
use Made\CmsPackage\Content\Data\ForwardedNotFoundPath;
use Made\CmsPackage\Content\Data\NewRedirect;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\NotFoundPath;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

final class ForwardNotFoundPath
{
    use AsAction;

    /**
     * "Doorsturen" of a dead door (design 9.5): a redirect by hand from its address, to the end of the destination
     * (CheckRedirect, so no chain arises). When that end is a published page, the links on the site that are exactly
     * the dead address (ListAddressLinks: live and draft) and the redirects to it go along to the page
     * (ReplaceLinkDestination), also for a temporary redirect: they went to a dead door, a page is never worse. A link
     * to a draft shows nothing, so with a draft only the redirect is made.
     *
     * It checks first, outside its transaction, which stores a new destination on its own (insertOrIgnore, harmless
     * when a later check refuses). Then it locks as DeletePage does: the pages that link to the address and the page
     * of the destination in the order of their ids, then the redirects to the address, before its first insert into
     * cms_routes, so it never waits on ChangeDraft the other way round.
     *
     * @throws RedirectRefused
     */
    public function handle(NotFoundPath $door, ForwardChoice $choice, ?int $editorId = null): ForwardedNotFoundPath
    {
        $path = PagePath::fromString($door->path);
        $new = new NewRedirect($path, $choice->to, $choice->type, origin: RedirectOrigin::Manual, editorId: $editorId);
        $end = CheckRedirect::run($path, $choice->to, $choice->type, null);

        return DB::transaction(static function () use ($new, $path, $end): ForwardedNotFoundPath {
            $from = ListAddressLinks::run($path);
            $holders = $from === [] ? [] : LinkUsage::query()->ofLink($from[0], ...array_slice($from, 1))->distinct()->get(['page_id'])
                ->map(static fn (LinkUsage $usage): int => $usage->page_id)->values()->all();
            $pageId = $end->kind === LinkKind::Page ? $end->page_id : null;
            $locked = Page::query()->lockedForChange([...$holders, ...($pageId === null ? [] : [$pageId])])->get()->keyBy('id');

            if ($from !== []) {
                Redirect::query()->pointingAt($from[0], ...array_slice($from, 1))->orderBy('id')->lockForUpdate()->get();
            }

            $redirect = CreateRedirect::run($new);
            $to = $redirect->link;
            $page = $to?->kind === LinkKind::Page ? $locked->get((int) $to->page_id) : null;

            if ($to === null || $page === null || $page->trashed() || $page->status !== PageStatus::Published) {
                return new ForwardedNotFoundPath($redirect, null);
            }

            $followed = ListLinkReferences::run($from);

            foreach ($from as $link) {
                ReplaceLinkDestination::run($link, $to);
            }

            return new ForwardedNotFoundPath($redirect, $followed);
        });
    }
}
