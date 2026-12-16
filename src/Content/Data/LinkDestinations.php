<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * The destinations the links of a page go to, read at once (FindLinks) and handed to render(), so a link field never
 * looks a destination up itself.
 */
final readonly class LinkDestinations
{
    /**
     * @param  array<int, string|null>  $hrefs  by the id of the destination: the address a visitor opens, null for one he cannot open (a page that is a draft or gone, a file that left the library)
     * @param  array<int, LinkOptions>  $defaults  by the id of the destination: how it opens unless a place differs
     * @param  array<int, array{page: int}|array{page: int, strip: string}|array{url: string}|array{email: string, subject?: string}|array{tel: string}|array{file: int}>  $inputs  by the id of the destination: as the side panel sends it (LinkTarget::fields())
     * @param  array<int, string>  $pagePaths  by the id of a page a link stored before it had a destination goes to: its path, while a visitor can open it
     * @param  array<int, string>  $fileUrls  by the id of a document such a link goes to: its lasting link
     * @param  array<int, array<string, string>>  $stripPaths  by the id of a page and of a strip on it such a link goes
     *                                                         to: the path of the page with the anchor of the strip, while a
     *                                                         visitor can open them
     */
    public function __construct(
        public array $hrefs = [],
        public array $defaults = [],
        public array $inputs = [],
        public array $pagePaths = [],
        public array $fileUrls = [],
        public array $stripPaths = [],
    ) {}

    public function href(int $id): ?string
    {
        return $this->hrefs[$id] ?? null;
    }

    public function defaults(int $id): ?LinkOptions
    {
        return $this->defaults[$id] ?? null;
    }

    /**
     * @return array{page: int}|array{page: int, strip: string}|array{url: string}|array{email: string, subject?: string}|array{tel: string}|array{file: int}|null
     */
    public function input(int $id): ?array
    {
        return $this->inputs[$id] ?? null;
    }

    public function pagePath(int $pageId): ?string
    {
        return $this->pagePaths[$pageId] ?? null;
    }

    public function fileUrl(int $mediaId): ?string
    {
        return $this->fileUrls[$mediaId] ?? null;
    }

    public function stripPath(int $pageId, string $stripId): ?string
    {
        return $this->stripPaths[$pageId][$stripId] ?? null;
    }
}
