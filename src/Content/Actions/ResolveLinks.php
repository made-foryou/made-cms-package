<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Arr;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkReplacement;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\Fields\Link as LinkField;
use Made\CmsPackage\Content\Strips\StripTypes;

final class ResolveLinks
{
    use AsAction;

    public function __construct(
        private readonly StripTypes $types,
    ) {}

    /**
     * Makes every link of both versions of a page a destination ({"link": id}, ResolveLink), with how it opens there
     * only where that differs from the destination: what the side panel, a seeder, an import or a link stored before
     * there were destinations gave. It only changes the attributes of the model; the caller saves (ChangeDraft,
     * RebuildLinks, ReplaceLinkDestination). A destination stays as it is, unless it is one a replacement takes
     * away: its places go to the destination that replaces it and open there as they did. The lasting link of a document
     * becomes that document (MatchAddressToFile), an address with the anchor of a strip that strip, a bare anchor one on
     * this page (MatchAddressToStrip). A link that cannot be a destination (a page that is gone for good: it renders as nothing and publishing refuses it) stays as it is, and
     * so does every link of a strip whose type left the catalogue.
     */
    public function handle(Page $page, ?LinkReplacement $replacement = null): void
    {
        $published = $this->resolve(PageStrips::fromArray($page->strips), $page, $replacement);

        if ($published !== null) {
            $page->strips = $published->toArray();
        }

        if ($page->draft_strips !== null) {
            $draft = $this->resolve(PageStrips::fromArray($page->draft_strips), $page, $replacement);

            if ($draft !== null) {
                $page->draft_strips = $draft->toArray();
            }
        }
    }

    /**
     * The strips with their links made destinations; null when there was nothing to make.
     */
    private function resolve(PageStrips $strips, Page $page, ?LinkReplacement $replacement): ?PageStrips
    {
        $changed = false;
        $resolved = [];

        foreach ($strips->strips as $strip) {
            if ($this->types->has($strip->type)) {
                $values = $this->types->find($strip->type)->mapLinks($strip->values, fn (array $link): array => $this->destination($link, $page, $replacement));

                if ($values !== $strip->values) {
                    $strip = $strip->withValues($values);
                    $changed = true;
                }
            }

            $resolved[] = $strip;
        }

        return $changed ? new PageStrips($resolved) : null;
    }

    /**
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private function destination(array $value, Page $page, ?LinkReplacement $replacement): array
    {
        if (isset($value['link'])) {
            $from = $replacement !== null && is_numeric($value['link']) ? $replacement->of((int) $value['link']) : null;

            return $replacement !== null && $from !== null ? $this->replaced($value, $from, $replacement) : $value;
        }

        $target = LinkTarget::from(Arr::except($value, ['new_tab', 'rel']));
        $link = $target === null ? null : ResolveLink::run(MatchAddressToStrip::run(MatchAddressToFile::run($target), $page));

        if ($link === null) {
            return $value;
        }

        $given = LinkField::normalizeTarget($value);

        return $this->pointedAt($link, is_array($given) ? Arr::only($given, ['new_tab', 'rel']) : []);
    }

    /**
     * A place of a destination a replacement takes away, at the destination that replaces it: opening as it did, or
     * with the default of that destination and only what the place chose itself, as far as that destination can do it.
     *
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private function replaced(array $value, Link $from, LinkReplacement $replacement): array
    {
        $to = $replacement->to;
        $given = LinkField::normalizeTarget($value);
        $options = is_array($given) ? Arr::only($given, ['new_tab', 'rel']) : [];

        if (! $replacement->keepsOpening) {
            return ['link' => $to->id, ...Arr::only($options, array_keys(array_filter([
                'new_tab' => $to->kind->opensInTab(),
                'rel' => $to->kind->hasRel(),
            ])))];
        }

        $before = $this->defaultsOf($from);

        return $this->pointedAt($to, [
            'new_tab' => $options['new_tab'] ?? $before->newTab,
            'rel' => $options['rel'] ?? $before->relValues(),
        ]);
    }

    /**
     * A place at a destination, with how it opens there only where that differs from the destination.
     *
     * @param  array<mixed>  $options
     * @return array<mixed>
     */
    private function pointedAt(Link $link, array $options): array
    {
        $defaults = $this->defaultsOf($link);

        if (($options['new_tab'] ?? null) === $defaults->newTab) {
            unset($options['new_tab']);
        }

        if (($options['rel'] ?? null) === $defaults->relValues()) {
            unset($options['rel']);
        }

        return ['link' => $link->id, ...$options];
    }

    private function defaultsOf(Link $link): LinkOptions
    {
        return LinkOptions::fromColumns($link->new_tab, $link->nofollow, $link->sponsored, $link->ugc);
    }
}
