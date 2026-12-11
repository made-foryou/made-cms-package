<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Components;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\View\Component;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Http\Site\PageHead;

/**
 * <x-made-cms::meta :page="$page" />: what the head of a page tells Google and an app that shows a shared link to it,
 * from PageHead. The title, the description (only when the page has one), the canonical address, noindex when Google
 * may not show the page, the Open Graph tags and the card for a shared link (also on a noindex page: sharing is apart
 * from search), and the name of the page for the edit bar, which otherwise reads it from a title of its own. An
 * article is an article to Google and an app: its moments, its category and a block of structured data.
 */
final class Meta extends Component implements Htmlable
{
    public function __construct(
        public readonly Page $page,
    ) {}

    public function render(): Htmlable
    {
        return $this;
    }

    public function toHtml(): string
    {
        $head = PageHead::of($this->page);
        $meta = $head->meta;
        $image = $meta->image;
        $sized = $image?->width !== null && $image->height !== null;
        $robots = $head->robots();
        $data = $head->structuredData();

        return implode("\n", array_filter([
            '<title>'.e($meta->title).'</title>',
            $meta->description === null ? null : '<meta name="description" content="'.e($meta->description).'">',
            $meta->canonical === null ? null : '<link rel="canonical" href="'.e($meta->canonical).'">',
            $robots === null ? null : '<meta name="robots" content="'.$robots.'">',
            self::property('og:type', $head->type()),
            $meta->siteName === null ? null : self::property('og:site_name', $meta->siteName),
            self::property('og:title', $meta->title),
            $meta->description === null ? null : self::property('og:description', $meta->description),
            $meta->canonical === null ? null : self::property('og:url', $meta->canonical),
            $image === null ? null : self::property('og:image', $image->url),
            $sized ? self::property('og:image:width', (string) $image->width) : null,
            $sized ? self::property('og:image:height', (string) $image->height) : null,
            $image?->alt === null ? null : self::property('og:image:alt', $image->alt),
            $head->published === null ? null : self::property('article:published_time', $head->published->toIso8601String()),
            $head->modified === null ? null : self::property('article:modified_time', $head->modified->toIso8601String()),
            $head->section === null ? null : self::property('article:section', $head->section),
            '<meta name="twitter:card" content="'.($image === null ? 'summary' : 'summary_large_image').'">',
            $data === null ? null : '<script type="application/ld+json">'.self::json($data).'</script>',
            '<meta name="made-cms:page" content="'.e($head->name).'">',
        ]));
    }

    /**
     * The structured data as json that cannot close its script element: every <, >, & and \' is escaped.
     *
     * @param  array<string, mixed>  $data
     */
    private static function json(array $data): string
    {
        return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private static function property(string $property, string $content): string
    {
        return '<meta property="'.$property.'" content="'.e($content).'">';
    }
}
