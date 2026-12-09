<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\NewRedirect;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RemovedPage;
use Made\CmsPackage\Content\Data\ReplacedLinkDestination;
use Made\CmsPackage\Content\Enums\ArticleState;
use Made\CmsPackage\Content\Enums\PageStatus;
use Made\CmsPackage\Content\Enums\RedirectOrigin;
use Made\CmsPackage\Content\Events\PageDeleted;
use Made\CmsPackage\Content\Exceptions\HomePageProtected;
use Made\CmsPackage\Content\Exceptions\PageHasArticles;
use Made\CmsPackage\Content\Exceptions\PageHasChildren;
use Made\CmsPackage\Content\Exceptions\RemovalDestinationRefused;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

final class DeletePage
{
    use AsAction;

    /**
     * Deletes a page: visitors and editors no longer find it and its address is free again. It keeps its content
     * and can be restored until it is pruned. Its planned publication goes, so it never goes live once restored.
     *
     * With a destination, a page that stood on the site (ArticleState::wasOnSite(): published, or an article taken off
     * it) leaves a permanent redirect at the address it frees to that page (origin deleted, by the editor), and every
     * link and redirect to it goes to that page as well (ReplaceLinkDestination);
     * its own strips stay as they are, so it comes back as it was. Without one, links to it render as nothing and
     * redirects to it answer 404 until it is restored. The pages of the tree close the gap it leaves; an article
     * leaves the tree alone.
     *
     * It locks the page, the destination and the pages that link to it in the order of their ids, and then the
     * redirects to it, before it writes anything, and checks the pages under it and the destination again under that
     * lock. The destination is a published page other than this one, hidden or not.
     *
     * @param  int|null  $destinationId  the page its visitors go to; null for none
     * @param  int|null  $editorId  the editor who removes it, who made the redirect; null when that is not known
     *
     * @throws HomePageProtected
     * @throws PageHasArticles
     * @throws PageHasChildren
     * @throws RemovalDestinationRefused
     */
    public function handle(Page $page, ?int $destinationId = null, ?int $editorId = null): RemovedPage
    {
        $page->loadMissing('route');
        $address = $page->route === null ? null : PagePath::fromString($page->route->path);

        if ($page->route?->path === PagePath::HOME) {
            throw HomePageProtected::delete($page);
        }

        self::checkNothingUnder($page);

        $removed = DB::transaction(function () use ($page, $address, $destinationId, $editorId): RemovedPage {
            $from = Link::query()->withKey(LinkTarget::page($page->id)->key())->first();
            $holders = $from === null ? [] : LinkUsage::query()->ofLink($from)->where('page_id', '!=', $page->id)->get(['page_id'])
                ->map(static fn (LinkUsage $usage): int => $usage->page_id)->unique()->values()->all();
            $locked = Page::query()->lockedForChange([$page->id, ...($destinationId === null ? [] : [$destinationId]), ...$holders])->get()->keyBy('id');

            if ($from !== null) {
                Redirect::query()->pointingAt($from)->orderBy('id')->lockForUpdate()->get();
            }

            $stored = $locked->get($page->id);

            if ($stored === null || $stored->trashed()) {
                throw (new ModelNotFoundException)->setModel(Page::class, [$page->id]);
            }

            self::checkNothingUnder($page);

            $destination = $destinationId === null ? null : $locked->get($destinationId);

            if ($destinationId !== null && ($destination === null || $destination->is($stored) || $destination->trashed() || $destination->status !== PageStatus::Published)) {
                throw RemovalDestinationRefused::for($page, $destinationId);
            }

            if ($page->publish_at !== null) {
                $page->publish_at = null;
                $page->scheduled_by = null;
                $page->save();
            }

            $page->route()->delete();
            $page->unsetRelation('route');
            $page->delete();

            if ($stored->collection === null) {
                RenumberPages::run(array_values(Page::query()->inTree()->childrenOf($page->parent)->inMenuOrder()->get()
                    ->map(static fn (Page $sibling): int => $sibling->id)->all()));
            }

            if ($destination === null) {
                return new RemovedPage($page, $address, null, false, new ReplacedLinkDestination(pages: 0, places: 0, redirects: 0));
            }

            $forwarded = $address !== null && ArticleState::wasOnSite($stored->status, $stored->dated_at);
            $redirect = $forwarded
                ? CreateRedirect::run(new NewRedirect($address, LinkTarget::page($destination->id), origin: RedirectOrigin::Deleted, editorId: $editorId, fromPageId: $page->id))
                : null;

            $to = $redirect->link ?? ResolveLink::run(LinkTarget::page($destination->id)) ?? throw RemovalDestinationRefused::for($page, $destination->id);
            $moved = $from === null
                ? new ReplacedLinkDestination(pages: 0, places: 0, redirects: 0)
                : ReplaceLinkDestination::run($from, $to, except: [$page->id]);

            return new RemovedPage($page, $address, $destination, $forwarded, $moved);
        });

        PageDeleted::dispatch($page, $address ?? PagePath::fromString(''));

        return $removed;
    }

    /**
     * The articles of a collection under its overview page keep it, and so do the pages under any page.
     *
     * @throws PageHasArticles
     * @throws PageHasChildren
     */
    private static function checkNothingUnder(Page $page): void
    {
        if (Page::query()->articles()->childrenOf($page)->exists()) {
            throw PageHasArticles::for($page);
        }

        if (Page::query()->childrenOf($page)->exists()) {
            throw PageHasChildren::for($page);
        }
    }
}
