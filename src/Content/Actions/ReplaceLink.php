<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\ReplacedLink;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkReplacementRefusal;
use Made\CmsPackage\Content\Enums\LinkScope;
use Made\CmsPackage\Content\Enums\LinkStanding;
use Made\CmsPackage\Content\Exceptions\LinkReplacementRefused;
use Made\CmsPackage\Content\Models\Link;

final class ReplaceLink
{
    use AsAction;

    /**
     * Sends every place of a destination to another, as an editor gives it in Links: a page, or an address that may be
     * a page, a strip, a document, an email address or a phone number, made the destination it is as in a strip
     * (MatchAddressToFile, MatchAddressToStrip, ResolveLink) and, at an address of the site where a permanent redirect
     * stands, the end of that redirect (TraceRedirect). It holds at once, on the site and in every draft, and the
     * redirects that can go along go along (ReplaceLinkDestination). A place follows the default of the new destination
     * and keeps what it chose itself; an address elsewhere that was no destination yet takes over the default of the
     * address elsewhere it replaces, so its rel stays. An address is asked right after (CheckLink), outside the
     * transaction, so the screen says at once whether it works.
     *
     * @throws LinkReplacementRefused a destination a visitor does not reach now, an anchor alone, or the same one
     */
    public function handle(Link $from, LinkTarget $to): ReplacedLink
    {
        if ($to->kind === LinkKind::Address && str_starts_with((string) $to->url, '#')) {
            throw LinkReplacementRefused::because(LinkReplacementRefusal::Anchor, $from->id);
        }

        $replaced = DB::transaction(static function () use ($from, $to): ReplacedLink {
            $target = MatchAddressToPage::run(MatchAddressToStrip::run(MatchAddressToFile::run($to)));
            $isNew = ! Link::query()->withKey($target->key())->exists();
            $link = ResolveLink::run($target) ?? throw LinkReplacementRefused::because(LinkReplacementRefusal::Gone, $from->id);
            $trace = TraceRedirect::run($link);

            if ($trace->loops) {
                throw LinkReplacementRefused::because(LinkReplacementRefusal::Loop, $from->id);
            }

            $link = Link::query()->whereKey($trace->end->id)->withDestination()->firstOrFail();
            $refusal = $link->is($from) ? LinkReplacementRefusal::Same : LinkReplacementRefusal::of(LinkStanding::ofLink($link));

            if ($refusal !== null) {
                throw LinkReplacementRefused::because($refusal, $from->id);
            }

            if ($isNew && $trace->hops === [] && self::isElsewhere($link) && self::isElsewhere($from)) {
                $before = Link::query()->findOrFail($from->id);
                $link = UpdateLinkDefaults::run($link, LinkOptions::fromColumns($before->new_tab, $before->nofollow, $before->sponsored, $before->ugc));
            }

            return new ReplacedLink($link->id, ReplaceLinkDestination::run([$from], $link, keepsOpening: false));
        });

        $to = Link::query()->findOrFail($replaced->linkId);

        if ($to->kind === LinkKind::Address) {
            CheckLink::run($to);
        }

        return $replaced;
    }

    private static function isElsewhere(Link $link): bool
    {
        return LinkScope::of($link->kind, $link->url) === LinkScope::Elsewhere;
    }
}
