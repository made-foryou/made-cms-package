<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkRel;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * A destination the picker of a link asks about, as the side panel holds it: `page`, `url`, `email` with `subject`,
 * `tel` or `file`, and how the place opens it (`new_tab`, `rel[]`; `rel` without values for none) where the place has its
 * own. What is not a destination (yet) is no destination, never an error: the picker asks while the editor types.
 */
final class LinkTargetRequest extends LauncherRequest
{
    private const array TARGET = ['page', 'strip', 'url', 'email', 'subject', 'tel', 'file'];

    public function toData(): ?LinkTarget
    {
        $given = array_filter(
            $this->query->all(),
            static fn (mixed $value, string $key): bool => in_array($key, self::TARGET, true) && is_string($value) && $value !== '',
            ARRAY_FILTER_USE_BOTH,
        );

        return LinkTarget::from($given);
    }

    /**
     * Whether the place opens a new tab, where it says so.
     */
    public function newTab(): ?bool
    {
        return $this->query->has('new_tab') ? $this->boolean('new_tab') : null;
    }

    /**
     * The rel of the place, each once and in the order of LinkRel, where it has its own.
     *
     * @return list<LinkRel>|null
     */
    public function rel(): ?array
    {
        if (! $this->query->has('rel')) {
            return null;
        }

        $values = $this->query->all()['rel'] ?? [];
        $values = is_array($values) ? $values : [];

        return array_values(array_filter(LinkRel::cases(), static fn (LinkRel $rel): bool => in_array($rel->value, $values, true)));
    }
}
