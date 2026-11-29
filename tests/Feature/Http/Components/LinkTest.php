<?php

declare(strict_types=1);

/**
 * The component as the site writes it, rendered without the whitespace around it.
 *
 * @param  array<string, mixed>  $data
 */
function linkHtml(string $template, array $data = []): string
{
    return trim((string) test()->blade($template, $data));
}

it('renders a link as where it goes and how it opens, with the field it shows and the attributes of the site', function (): void {
    expect(linkHtml('<x-made-cms::link :link="$link" field="gaat_naar" class="knop">Lid worden</x-made-cms::link>', ['link' => ['href' => 'https://www.nttb.nl', 'target' => '_blank', 'rel' => 'noopener nofollow']]))
        ->toBe('<a href="https://www.nttb.nl" target="_blank" rel="noopener nofollow" data-cms-field="gaat_naar" class="knop">Lid worden</a>');
});

it('leaves out a target and a rel the link does not have', function (): void {
    expect(linkHtml('<x-made-cms::link :link="$link">Over ons</x-made-cms::link>', ['link' => ['href' => '/over-ons', 'target' => null, 'rel' => null]]))
        ->toBe('<a href="/over-ons">Over ons</a>');
});

it('keeps the markup of the site in it and escapes the address', function (): void {
    expect(linkHtml('<x-made-cms::link :link="$link"><span>Lees</span> meer</x-made-cms::link>', ['link' => ['href' => '/zoeken?q="a"&b=1', 'target' => null, 'rel' => null]]))
        ->toBe('<a href="/zoeken?q=&quot;a&quot;&amp;b=1"><span>Lees</span> meer</a>');
});

it('renders nothing for a link a visitor cannot open', function (mixed $link): void {
    expect(linkHtml('<x-made-cms::link :link="$link" class="knop">Lees meer</x-made-cms::link>', ['link' => $link]))->toBe('');
})->with([
    'nothing' => [null],
    'no address' => [['target' => '_blank']],
    'an empty address' => [['href' => '', 'target' => null, 'rel' => null]],
]);
