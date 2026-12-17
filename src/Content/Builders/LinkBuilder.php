<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;

/**
 * @extends Builder<Link>
 */
final class LinkBuilder extends Builder
{
    /**
     * The destination with this key (LinkTarget::key()).
     */
    public function withKey(string $key): self
    {
        return $this->where('target_key', $key);
    }

    /**
     * The destinations that take a visitor to a page: the page itself and every strip on it.
     */
    public function leadingTo(Page $page): self
    {
        return $this->where('page_id', $page->id)->whereIn('kind', [LinkKind::Page, LinkKind::Strip]);
    }

    public function ofKind(LinkKind $kind): self
    {
        return $this->where('kind', $kind);
    }

    /**
     * The destinations a place on a page outside the bin links to, in either version.
     */
    public function linkedTo(): self
    {
        return $this->whereHas('usages', fn (LinkUsageBuilder $usages): LinkUsageBuilder => $usages->outsideBin());
    }

    /**
     * With what a destination goes to, also a page in the bin, so it can be named and judged without another query
     * (LinkStanding, BrokenLink).
     */
    public function withDestination(): self
    {
        return $this->with([
            'page' => static function (BelongsTo $page): void {
                $page->withTrashed();
            },
            'page.route',
            'media.folder',
        ]);
    }

    /**
     * The addresses the site uses, which the check asks (CheckLinks): a place on a page outside the bin links there,
     * in either version, or a redirect sends its visitors there. A page, an email and a phone number are judged when
     * they are read (LinkStanding).
     */
    public function toCheck(): self
    {
        return $this->ofKind(LinkKind::Address)->where(fn (self $query): self => $query
            ->linkedTo()
            ->orWhereHas('redirects'));
    }
}
