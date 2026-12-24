<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Site;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * What a form on the site posts: the form and its place in the page, the page to go back to and what the visitor
 * filled in. Read the same way whether the post is taken, comes too often or has an expired token.
 */
final readonly class FormPost
{
    /** The fields a form sends besides its own; the key of a field never starts with an underscore. */
    public const string TOKEN = '_token';

    public const string PAGE = '_page';

    public const string PLACE = '_place';

    private const int PAGE_MAX_LENGTH = 2000;

    /**
     * @param  string  $page  the page of the form, from the root of the site, with its query and without its anchor
     * @param  array<string, mixed>  $sent  the answers by the key of their field, unchecked
     */
    private function __construct(
        public FormAnchor $anchor,
        public string $page,
        public array $sent,
    ) {}

    public static function of(Request $request): self
    {
        /** @var array<string, mixed> $input */
        $input = $request->input();
        $place = $input[self::PLACE] ?? null;

        return new self(
            new FormAnchor(self::key($request), is_string($place) && FormAnchor::isPlace($place) ? $place : null),
            self::page($input[self::PAGE] ?? null),
            Arr::except($input, [self::TOKEN, self::PAGE, self::PLACE]),
        );
    }

    /**
     * The key in the address, also before the form is looked up.
     */
    public static function key(Request $request): string
    {
        return (string) $request->route()?->originalParameter('form');
    }

    /**
     * Only a page of the site itself: "//" and "/\" lead a browser to another one. Anything else is the home page.
     */
    private static function page(mixed $page): string
    {
        $page = is_string($page) ? explode('#', $page, 2)[0] : '';

        return strlen($page) <= self::PAGE_MAX_LENGTH && preg_match('~^/(?!/)[^\s\x00-\x1F\x7F\\\\]*$~D', $page) === 1 ? $page : '/';
    }
}
