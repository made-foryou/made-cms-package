<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Arr;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkOptions;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PageStrips;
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
     * RebuildLinks). A destination stays as it is, and so does a link that cannot be one (a page that is gone for
     * good: it renders as nothing and publishing refuses it) and every link of a strip whose type left the catalogue.
     */
    public function handle(Page $page): void
    {
        $published = $this->resolve(PageStrips::fromArray($page->strips));

        if ($published !== null) {
            $page->strips = $published->toArray();
        }

        if ($page->draft_strips !== null) {
            $draft = $this->resolve(PageStrips::fromArray($page->draft_strips));

            if ($draft !== null) {
                $page->draft_strips = $draft->toArray();
            }
        }
    }

    /**
     * The strips with their links made destinations; null when there was nothing to make.
     */
    private function resolve(PageStrips $strips): ?PageStrips
    {
        $changed = false;
        $resolved = [];

        foreach ($strips->strips as $strip) {
            if ($this->types->has($strip->type)) {
                $values = $this->types->find($strip->type)->mapLinks($strip->values, fn (array $link): array => $this->destination($link));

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
    private function destination(array $value): array
    {
        if (isset($value['link'])) {
            return $value;
        }

        $target = LinkTarget::from(Arr::except($value, ['new_tab', 'rel']));
        $link = $target === null ? null : ResolveLink::run($target);

        if ($link === null) {
            return $value;
        }

        $given = LinkField::normalizeTarget($value);
        $options = is_array($given) ? Arr::only($given, ['new_tab', 'rel']) : [];
        $defaults = LinkOptions::fromColumns($link->new_tab, $link->nofollow, $link->sponsored, $link->ugc);

        if (($options['new_tab'] ?? null) === $defaults->newTab) {
            unset($options['new_tab']);
        }

        if (($options['rel'] ?? null) === $defaults->relValues()) {
            unset($options['rel']);
        }

        return ['link' => $link->id, ...$options];
    }
}
