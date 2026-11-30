<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Exceptions\RedirectRefused;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Models\Route;

final class CheckRedirect
{
    use AsAction;

    /**
     * The destination a redirect from an address stores, or the refusal (design 17.6). The address may not be too
     * long, a page (a redirect would make it unreachable) or another redirect. The destination is a page or an address,
     * made a destination of Links (ResolveLink); when that is an address of the site where a permanent redirect stands,
     * it is the end of that redirect, so no chain arises (TraceRedirect). It may not lead back to the address, and a
     * temporary redirect may not end before today. A redirect that is being changed may keep its own address.
     *
     * @throws RedirectRefused
     */
    public function handle(PagePath $from, LinkTarget $to, RedirectType $type, ?CarbonImmutable $endsOn, ?Redirect $changing = null): Link
    {
        if (! $from->fits()) {
            throw RedirectRefused::from(self::text('too_long', ['max' => (string) PagePath::MAX_LENGTH]));
        }

        $there = Route::query()->atPath($from)->first();

        if ($there !== null && $there->routable_type === (new Page)->getMorphClass()) {
            throw RedirectRefused::from(self::text('page', ['path' => $from->value]));
        }

        if ($there !== null && ($changing === null || ! $there->routable?->is($changing))) {
            throw RedirectRefused::from(self::text('redirect', ['path' => $from->value, 'to' => self::describe($there->routable instanceof Redirect ? $there->routable->link : null)]));
        }

        if (! in_array($to->kind, [LinkKind::Page, LinkKind::Address], true) || str_starts_with((string) $to->url, '#')) {
            throw RedirectRefused::to(self::text('target'));
        }

        $link = ResolveLink::run($to) ?? throw RedirectRefused::to(self::text('page_gone'));
        $trace = TraceRedirect::run($link, $from);

        if ($trace->loops) {
            throw RedirectRefused::to($trace->hops === [] ? self::text('same') : self::text('loop', ['to' => $trace->hops[0]->value, 'from' => $from->value]));
        }

        if ($type === RedirectType::Temporary && $endsOn !== null && $endsOn->toDateString() < now()->toDateString()) {
            throw RedirectRefused::endsOn(self::text('past'));
        }

        return $trace->end;
    }

    /**
     * A destination as an editor knows it: the address of its page, or the address as typed.
     */
    private static function describe(?Link $link): string
    {
        return match ($link?->kind) {
            LinkKind::Page => (string) $link->page?->route?->path,
            LinkKind::Address => (string) $link->url,
            default => '',
        };
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::redirects.refused.'.$key, $replace);
    }
}
