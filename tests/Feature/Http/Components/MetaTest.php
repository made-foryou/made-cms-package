<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Content\Actions\DescribeShareImage;
use Made\CmsPackage\Content\Models\Category;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\Page;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.nl', 'app.name' => 'TTV Merwestad Dordrecht']);
});

/**
 * The head of a page as the component writes it, without the whitespace around it.
 */
function metaHtml(Page $page): string
{
    return trim((string) test()->blade('<x-made-cms::meta :page="$page" />', ['page' => $page]));
}

it('writes the title of its own, the description and the canonical address of a page', function (): void {
    $page = Page::factory()->published()->withMeta('Tafeltennis in Dordrecht: onze teams', 'Van de jeugd tot de eredivisie.')->at('/teams')->create(['title' => 'Onze teams']);

    expect(metaHtml($page))->toBe(implode("\n", [
        '<title>Tafeltennis in Dordrecht: onze teams</title>',
        '<meta name="description" content="Van de jeugd tot de eredivisie.">',
        '<link rel="canonical" href="https://ttvmerwestad.nl/teams">',
        '<meta property="og:type" content="website">',
        '<meta property="og:site_name" content="TTV Merwestad Dordrecht">',
        '<meta property="og:title" content="Tafeltennis in Dordrecht: onze teams">',
        '<meta property="og:description" content="Van de jeugd tot de eredivisie.">',
        '<meta property="og:url" content="https://ttvmerwestad.nl/teams">',
        '<meta name="twitter:card" content="summary">',
        '<meta name="made-cms:page" content="Onze teams">',
    ]));
});

it('falls back to the name of the page and the site, and writes no description without one', function (): void {
    $page = Page::factory()->published()->at('/teams')->create(['title' => 'Onze teams']);

    expect(metaHtml($page))->toBe(implode("\n", [
        '<title>Onze teams · TTV Merwestad Dordrecht</title>',
        '<link rel="canonical" href="https://ttvmerwestad.nl/teams">',
        '<meta property="og:type" content="website">',
        '<meta property="og:site_name" content="TTV Merwestad Dordrecht">',
        '<meta property="og:title" content="Onze teams · TTV Merwestad Dordrecht">',
        '<meta property="og:url" content="https://ttvmerwestad.nl/teams">',
        '<meta name="twitter:card" content="summary">',
        '<meta name="made-cms:page" content="Onze teams">',
    ]));
});

it('keeps a page google may not show out of the search results', function (): void {
    $page = Page::factory()->published()->noindex()->at('/bedankt')->create(['title' => 'Bedankt']);

    expect(metaHtml($page))->toContain('<meta name="robots" content="noindex">');
});

it('keeps a hidden page out of the search results', function (): void {
    $page = Page::factory()->published()->hidden()->at('/privacy')->create(['title' => 'Privacy']);

    expect(metaHtml($page))->toContain('<meta name="robots" content="noindex">');
});

it('writes no robots tag for a page google may show', function (): void {
    $page = Page::factory()->published()->at('/teams')->create();

    expect(metaHtml($page))->not->toContain('robots');
});

it('escapes the texts of the editor', function (): void {
    $page = Page::factory()->published()->withMeta('Jeugd & "senioren" <b>', 'Kom <script>alert(1)</script> & speel')->at('/jeugd')->create(['title' => 'Jeugd <i>']);

    expect(metaHtml($page))->toBe(implode("\n", [
        '<title>Jeugd &amp; &quot;senioren&quot; &lt;b&gt;</title>',
        '<meta name="description" content="Kom &lt;script&gt;alert(1)&lt;/script&gt; &amp; speel">',
        '<link rel="canonical" href="https://ttvmerwestad.nl/jeugd">',
        '<meta property="og:type" content="website">',
        '<meta property="og:site_name" content="TTV Merwestad Dordrecht">',
        '<meta property="og:title" content="Jeugd &amp; &quot;senioren&quot; &lt;b&gt;">',
        '<meta property="og:description" content="Kom &lt;script&gt;alert(1)&lt;/script&gt; &amp; speel">',
        '<meta property="og:url" content="https://ttvmerwestad.nl/jeugd">',
        '<meta name="twitter:card" content="summary">',
        '<meta name="made-cms:page" content="Jeugd &lt;i&gt;">',
    ]));
});

describe('sharing a link', function (): void {
    beforeEach(function (): void {
        Storage::fake('public', ['url' => 'https://ttvmerwestad.nl/storage']);
    });

    it('writes the share image of the page with its size and alt text, and a large card', function (): void {
        $media = Media::factory()->withAlt('Spelers van Merwestad 1 na de winst')->create(['width' => 1200, 'height' => 630]);
        $page = Page::factory()->published()->withShareImage($media)->at('/teams')->create(['title' => 'Onze teams']);

        expect(metaHtml($page))->toBe(implode("\n", [
            '<title>Onze teams · TTV Merwestad Dordrecht</title>',
            '<link rel="canonical" href="https://ttvmerwestad.nl/teams">',
            '<meta property="og:type" content="website">',
            '<meta property="og:site_name" content="TTV Merwestad Dordrecht">',
            '<meta property="og:title" content="Onze teams · TTV Merwestad Dordrecht">',
            '<meta property="og:url" content="https://ttvmerwestad.nl/teams">',
            '<meta property="og:image" content="https://ttvmerwestad.nl/storage/'.$media->path.'">',
            '<meta property="og:image:width" content="1200">',
            '<meta property="og:image:height" content="630">',
            '<meta property="og:image:alt" content="Spelers van Merwestad 1 na de winst">',
            '<meta name="twitter:card" content="summary_large_image">',
            '<meta name="made-cms:page" content="Onze teams">',
        ]));
    });

    it('writes no alt text for an image without one, and no size it does not know', function (): void {
        $media = Media::factory()->create(['width' => null, 'height' => 630]);
        $page = Page::factory()->published()->withShareImage($media)->at('/teams')->create();

        expect(metaHtml($page))->toContain('<meta property="og:image" content="https://ttvmerwestad.nl/storage/'.$media->path.'">')
            ->not->toContain('og:image:width')
            ->not->toContain('og:image:height')
            ->not->toContain('og:image:alt');
    });

    it('writes the default image of the site for a page without one of its own', function (): void {
        config(['made-cms-package.meta.share_image' => ['url' => '/images/deel.jpg', 'width' => 1200, 'height' => 630, 'alt' => 'Het clubhuis']]);
        $page = Page::factory()->published()->at('/teams')->create();

        expect(metaHtml($page))->toContain(implode("\n", [
            '<meta property="og:image" content="https://ttvmerwestad.nl/images/deel.jpg">',
            '<meta property="og:image:width" content="1200">',
            '<meta property="og:image:height" content="630">',
            '<meta property="og:image:alt" content="Het clubhuis">',
            '<meta name="twitter:card" content="summary_large_image">',
        ]));
    });

    it('gives a page google may not show the tags for sharing too', function (bool $hidden): void {
        $media = Media::factory()->create();
        $page = Page::factory()->published()->noindex()->withShareImage($media)->at('/bedankt')->create(['hidden' => $hidden]);

        expect(metaHtml($page))->toContain('<meta name="robots" content="noindex">')
            ->toContain('<meta property="og:title"')
            ->toContain('<meta property="og:image"')
            ->toContain('<meta name="twitter:card" content="summary_large_image">');
    })->with(['noindex' => false, 'hidden' => true]);

    it('writes no address to share for a page without an address', function (): void {
        $page = Page::factory()->create();

        expect(metaHtml($page))->not->toContain('og:url');
    });

    it('escapes the alt text of the file', function (): void {
        $media = Media::factory()->withAlt('Winst & "feest" <b>')->create();
        $page = Page::factory()->published()->withShareImage($media)->at('/teams')->create();

        expect(metaHtml($page))->toContain('<meta property="og:image:alt" content="Winst &amp; &quot;feest&quot; &lt;b&gt;">');
    });

    it('keeps the name of the page last, where the edit bar reads it', function (): void {
        $media = Media::factory()->create();
        $page = Page::factory()->published()->withShareImage($media)->at('/teams')->create(['title' => 'Onze teams']);

        expect(metaHtml($page))->toEndWith('<meta name="made-cms:page" content="Onze teams">');
    });
});

it('writes a name with emphasis without its asterisks, for Google, a shared link and the edit bar', function (): void {
    $page = Page::factory()->published()->at('/nieuws/open-dag')->create(['title' => 'De *open* dag']);

    expect(metaHtml($page))
        ->toContain('<title>De open dag · TTV Merwestad Dordrecht</title>')
        ->toContain('<meta property="og:title" content="De open dag · TTV Merwestad Dordrecht">')
        ->toContain('<meta name="made-cms:page" content="De open dag">')
        ->not->toContain('*');
});

describe('an article', function (): void {
    beforeEach(function (): void {
        $this->writer = Editor::factory()->create(['name' => 'Muriël de Graaf']);
        $this->category = Category::factory()->create(['name' => 'Jeugd', 'slug' => 'jeugd']);
    });

    it('tells Google and an app it is an article, when it appeared and was changed, and in which category', function (): void {
        config(['app.timezone' => 'Europe/Amsterdam']);
        $article = Page::factory()->article(newsOverview())->published()->datedAt(CarbonImmutable::parse('2026-10-15 08:12:00', 'UTC'))
            ->byAuthor($this->writer)->inCategory($this->category)->at('/nieuws/open-dag')
            ->create(['title' => 'De *open* dag', 'summary' => 'Kom kijken.', 'published_at' => CarbonImmutable::parse('2026-10-20 06:30:00', 'UTC')]);

        expect(metaHtml($article))
            ->toContain('<meta name="robots" content="max-image-preview:large">')
            ->toContain('<meta property="og:type" content="article">')
            ->toContain('<meta property="article:published_time" content="2026-10-15T10:12:00+02:00">')
            ->toContain('<meta property="article:modified_time" content="2026-10-20T08:30:00+02:00">')
            ->toContain('<meta property="article:section" content="Jeugd">')
            ->not->toContain('og:type" content="website"')
            ->and(structuredData(metaHtml($article)))->toBe([
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => 'De open dag',
                'datePublished' => '2026-10-15T10:12:00+02:00',
                'dateModified' => '2026-10-20T08:30:00+02:00',
                'author' => [['@type' => 'Person', 'name' => 'Muriël de Graaf']],
                'publisher' => ['@type' => 'Organization', 'name' => 'TTV Merwestad Dordrecht'],
                'mainEntityOfPage' => 'https://ttvmerwestad.nl/nieuws/open-dag',
            ]);
    });

    it('leaves out an author the editor hid, the dates of an article that never appeared and the section without a category', function (): void {
        $article = Page::factory()->article(newsOverview())->byAuthor($this->writer, shown: false)->at('/nieuws/concept')->create(['title' => 'Concept']);

        $html = metaHtml($article);

        expect($html)->not->toContain('article:published_time')
            ->not->toContain('article:modified_time')
            ->not->toContain('article:section')
            ->and(structuredData($html))->not->toHaveKeys(['author', 'datePublished', 'dateModified'])
            ->toMatchArray(['publisher' => ['@type' => 'Organization', 'name' => 'TTV Merwestad Dordrecht']]);
    });

    it('gives the image a shared link shows, and keeps a headline within the 110 characters Google reads', function (): void {
        Storage::fake('public', ['url' => '/storage']);
        $photo = Media::factory()->create();
        $article = Page::factory()->article(newsOverview())->published()->withPhoto($photo)->at('/nieuws/lang')
            ->create(['title' => str_repeat('Tafeltennis ', 12)]);

        $data = structuredData(metaHtml($article));

        expect($data['image'] ?? null)->toBe([DescribeShareImage::run($article)->shown()?->url])
            ->and(mb_strlen((string) ($data['headline'] ?? '')))->toBeLessThanOrEqual(110)
            ->and($data['headline'] ?? '')->toEndWith('…');
    });

    it('keeps a title that closes the script in its block of data', function (): void {
        $article = Page::factory()->article(newsOverview())->published()->at('/nieuws/script')
            ->create(['title' => 'Uitslag </script><script>alert(1)</script> & meer']);

        $html = metaHtml($article);

        expect(substr_count($html, '</script>'))->toBe(1)
            ->and(structuredData($html)['headline'] ?? null)->toBe('Uitslag </script><script>alert(1)</script> & meer');
    });
});

/**
 * The block of structured data in the head, read back.
 *
 * @return array<string, mixed>
 */
function structuredData(string $html): array
{
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match);

    return json_decode($match[1] ?? 'null', true, flags: JSON_THROW_ON_ERROR) ?? [];
}
