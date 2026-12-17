<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkReplacement;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\ReplacedLinkDestination;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Events\RedirectUpdated;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\LinkUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;

final class ReplaceLinkDestination
{
    use AsAction;

    /**
     * Sends every place of these destinations to another: the links in the published strips and in the draft of every
     * page that holds one (cms_link_usages), also of a page in the bin, which open there as they did (ResolveLinks),
     * and every redirect to one that can go along (RedirectUpdated). Several at once, such as a page and the strips on it, lock their
     * pages in one round. It holds at once, on the site and in every draft, without a publication:
     * the destination changes, not what an editor wrote, so it moves neither updated_at nor updated_by, and a draft
     * that changed nothing but this falls away (DropUnchangedDraft). The destination itself stays, so a version of a
     * page that held it keeps it, and so do the links of a strip whose type left the catalogue.
     *
     * A redirect goes along only to a page or an address that does not lead back to its own address (TraceRedirect);
     * any other stays at its destination and is named in the result. It locks the pages in the order of their ids and
     * then the redirects, before it writes; a caller that locked them already holds them.
     *
     * @param  list<Link>  $from  the destinations whose places go
     * @param  list<int>  $except  the pages whose places stay as they are, such as a page being deleted
     * @param  bool  $keepsOpening  whether a place keeps opening as it did, or follows the default of the other destination
     *                              and keeps only what it chose itself (LinkReplacement)
     */
    public function handle(array $from, Link $to, array $except = [], bool $keepsOpening = true): ReplacedLinkDestination
    {
        $from = array_values(array_filter($from, static fn (Link $link): bool => ! $link->is($to)));

        if ($from === []) {
            return new ReplacedLinkDestination(pages: 0, places: 0, redirects: 0);
        }

        return DB::transaction(static function () use ($from, $to, $except, $keepsOpening): ReplacedLinkDestination {
            $holders = LinkUsage::query()->ofLink(...$from)->whereNotIn('page_id', $except)->distinct()->orderBy('page_id')->pluck('page_id')->all();
            $places = LinkUsage::query()->ofLink(...$from)->whereIn('page_id', $holders)->placeCount();
            $pages = Page::query()->withTrashed()->whereKey($holders)->orderBy('id')->lockForUpdate()->get();
            $redirects = Redirect::query()->pointingAt(...$from)->with('route')->orderBy('id')->lockForUpdate()->get();
            $replacement = new LinkReplacement($from, $to, $keepsOpening);
            $changed = 0;
            $moved = 0;
            $kept = [];

            foreach ($pages as $page) {
                ResolveLinks::run($page, $replacement);
                DropUnchangedDraft::run($page);

                if (! $page->isDirty(['strips', 'draft_strips'])) {
                    continue;
                }

                Page::withoutTimestamps(static fn (): bool => $page->save());
                SyncLinkUsage::run($page);
                SyncMediaUsage::run($page);
                $changed++;
            }

            foreach ($redirects as $redirect) {
                if (! self::takes($to, $redirect)) {
                    $kept[] = (string) $redirect->route?->path;

                    continue;
                }

                $redirect->link_id = $to->id;
                $redirect->save();
                $moved++;

                RedirectUpdated::dispatch($redirect);
            }

            return new ReplacedLinkDestination(pages: $changed, places: $places, redirects: $moved, keptRedirects: $kept);
        });
    }

    /**
     * Whether a redirect can send its visitors to the destination: a page, or an address that does not lead back to the
     * address of the redirect.
     */
    private static function takes(Link $to, Redirect $redirect): bool
    {
        return match ($to->kind) {
            LinkKind::Page => true,
            LinkKind::Address => ! str_starts_with((string) $to->url, '#')
                && ! TraceRedirect::run($to, $redirect->route === null ? null : PagePath::fromString($redirect->route->path))->loops,
            default => false,
        };
    }
}
