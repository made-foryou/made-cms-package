<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Builders;

use Illuminate\Database\Eloquent\Builder;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\Redirect;
use Made\CmsPackage\Content\Models\Route;

/**
 * @extends Builder<Route>
 */
final class RouteBuilder extends Builder
{
    public function atPath(PagePath $path): self
    {
        return $this->where('path', $path->value);
    }

    /**
     * The addresses of pages, in any status.
     */
    public function ofPages(): self
    {
        return $this->where('routable_type', (new Page)->getMorphClass());
    }

    /**
     * The addresses that send their visitors on.
     */
    public function ofRedirects(): self
    {
        return $this->where('routable_type', (new Redirect)->getMorphClass());
    }
}
