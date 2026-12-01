<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\AddressOnSite;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PageNode;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\RedirectSuggestion;
use Made\CmsPackage\Content\Data\RedirectSuggestionContext;
use Made\CmsPackage\Content\Data\RedirectSuggestions;
use Made\CmsPackage\Content\Data\RedirectTargetSources;
use Made\CmsPackage\Content\Data\SitePrefixes;
use Made\CmsPackage\Content\Enums\LinkKind;

final class SuggestRedirectTarget
{
    use AsAction;

    public function __construct(
        private readonly RedirectTargetSources $sources,
        private readonly SitePrefixes $prefixes,
    ) {}

    /**
     * A destination for a dead door (design 9.5), from the first source (RedirectTargetSources) with a proposal a
     * visitor opens: a published page, an address that is not the door itself, or to ignore it. A proposal that is
     * none of these is passed by, whatever source gives it. With choices, the pages the other sources point at, the
     * page above the proposal and the home page follow, each once ("Of kies:"). It reads nothing: the context holds
     * the site.
     *
     * @param  int  $choices  the most other pages to offer; 0 stops at the first proposal
     */
    public function handle(PagePath $path, RedirectSuggestionContext $context, int $choices = 0): RedirectSuggestions
    {
        $suggestion = null;
        $pages = [];

        foreach ($this->sources->sources as $source) {
            $proposal = $source->suggest($path, $context);

            if ($proposal === null || ! $this->opens($proposal, $path, $context)) {
                continue;
            }

            if ($suggestion === null) {
                $suggestion = $proposal;

                if ($choices === 0) {
                    break;
                }

                continue;
            }

            if ($proposal->page !== null) {
                $pages[] = $proposal->page;
            }
        }

        if ($choices === 0) {
            return new RedirectSuggestions($suggestion);
        }

        $home = $context->home();
        $above = $suggestion?->page?->path === null ? null : $context->publishedAbove($suggestion->page->path);
        $pages = array_filter($pages, static fn (PageNode $page): bool => $page->id !== $home?->id);

        return new RedirectSuggestions($suggestion, $this->choices([...$pages, $above, $home], $suggestion, $path, $choices));
    }

    private function opens(RedirectSuggestion $proposal, PagePath $path, RedirectSuggestionContext $context): bool
    {
        if ($proposal->ignores()) {
            return true;
        }

        if ($proposal->page !== null) {
            return $proposal->page->path !== null
                && $proposal->page->path->value !== $path->value
                && $context->page($proposal->page->path)?->id === $proposal->page->id;
        }

        $target = $proposal->url === null || str_starts_with($proposal->url, '#') ? null : LinkTarget::from(['url' => $proposal->url]);

        return $target?->kind === LinkKind::Address && AddressOnSite::of($proposal->url ?? '', $this->prefixes)?->path->value !== $path->value;
    }

    /**
     * @param  list<PageNode|null>  $pages
     * @return list<PageNode>
     */
    private function choices(array $pages, ?RedirectSuggestion $suggestion, PagePath $path, int $most): array
    {
        $chosen = [];
        $seen = $suggestion?->page === null ? [] : [$suggestion->page->id => true];

        foreach ($pages as $page) {
            if ($page === null || isset($seen[$page->id]) || $page->path?->value === $path->value) {
                continue;
            }

            $seen[$page->id] = true;
            $chosen[] = $page;
        }

        return array_slice($chosen, 0, $most);
    }
}
