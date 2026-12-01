<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Illuminate\Validation\Rule;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Enums\RedirectType;
use Made\CmsPackage\Content\Exceptions\InvalidPagePath;

/**
 * The fields of the form of a redirect (design 17.6, 17.7), shared by making one and changing one: "Van", "Naar" as a
 * page of the site or a path or an address elsewhere, "Voor hoelang?" and "Tot en met".
 */
final class RedirectForm
{
    public const string PAGE = 'page';

    public const string ADDRESS = 'address';

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'from' => ['required', 'string', 'max:2048'],
            'to_kind' => ['required', 'string', Rule::in([self::PAGE, self::ADDRESS])],
            'page' => ['nullable', 'required_if:to_kind,'.self::PAGE, 'integer', 'min:1'],
            'address' => ['nullable', 'required_if:to_kind,'.self::ADDRESS, 'string', 'max:'.LinkTarget::MAX_URL_LENGTH],
            'type' => ['required', 'string', Rule::enum(RedirectType::class)],
            'ends_on' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'from.required' => self::error('from'),
            'from.string' => self::error('from'),
            'from.max' => self::error('from'),
            'to_kind.*' => self::error('to'),
            'page.*' => self::error('page'),
            'address.*' => self::error('to'),
            'type.*' => self::error('to'),
            'ends_on.*' => self::error('ends_on'),
        ];
    }

    /**
     * The address typed at "Van", or null when it is no address of the site.
     */
    public static function from(string $typed): ?PagePath
    {
        try {
            return PagePath::fromString(trim($typed));
        } catch (InvalidPagePath) {
            return null;
        }
    }

    /**
     * A destination typed as a path or an address: a path without its first slash gets one.
     */
    public static function address(string $typed): ?LinkTarget
    {
        $typed = trim($typed);

        return LinkTarget::from(['url' => preg_match('~^([a-z][a-z0-9+.-]*:|/|#)~i', $typed) === 1 ? $typed : '/'.$typed]);
    }

    public static function error(string $key): string
    {
        return (string) __('made-cms-package::redirects.screen.errors.'.$key);
    }
}
