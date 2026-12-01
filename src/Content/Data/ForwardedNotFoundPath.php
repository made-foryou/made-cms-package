<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Redirect;

/**
 * What sending a dead door on did: the redirect it made, and what went along to its page.
 */
final readonly class ForwardedNotFoundPath
{
    /**
     * @param  PageReferences|null  $followed  the pages whose links and the redirects that went along to the page;
     *                                         null when the destination is no published page, so nothing went along
     */
    public function __construct(
        public Redirect $redirect,
        public ?PageReferences $followed,
    ) {}
}
