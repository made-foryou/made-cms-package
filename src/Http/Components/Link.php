<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * <x-made-cms::link :link="$kaart['link']" field="link" class="kaart__meer">Lees meer</x-made-cms::link>: a link as
 * where it goes and how it opens (target, rel), with data-cms-field for the edit shell, the other attributes of the
 * site and what the site puts in it; nothing for a link a visitor cannot open (a page that is a draft or gone, an empty
 * field), so a page never shows a "Lees meer" that goes nowhere. A view that wants the text anyway checks the link
 * itself.
 */
final class Link extends Component
{
    /**
     * @param  array<array-key, mixed>|null  $link  the rendered value of a Link field or the link of a Button: {href, target, rel} or null
     * @param  string|null  $field  the field it shows, for data-cms-field; in a list the field of the item ("link")
     */
    public function __construct(
        public readonly ?array $link = null,
        public readonly ?string $field = null,
    ) {}

    public function shouldRender(): bool
    {
        return $this->part('href') !== null;
    }

    public function render(): View
    {
        return view('made-cms-package::components.link', [
            'parts' => array_filter([
                'href' => $this->part('href'),
                'target' => $this->part('target'),
                'rel' => $this->part('rel'),
                'data-cms-field' => $this->field,
            ], static fn (?string $part): bool => $part !== null),
        ]);
    }

    private function part(string $key): ?string
    {
        $part = $this->link[$key] ?? null;

        return is_string($part) && $part !== '' ? $part : null;
    }
}
