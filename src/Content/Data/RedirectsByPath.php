<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

use Made\CmsPackage\Content\Models\Redirect;

/**
 * The redirects of the site by their address, read once with their route and destination, so TraceRedirect follows a
 * list of them without a query per step.
 */
final readonly class RedirectsByPath
{
    /**
     * @param  array<string, Redirect>  $redirects  by the path of their route
     */
    public function __construct(
        public array $redirects,
    ) {}

    /**
     * @param  iterable<Redirect>  $redirects  with their route and link loaded
     */
    public static function of(iterable $redirects): self
    {
        $byPath = [];

        foreach ($redirects as $redirect) {
            if ($redirect->route !== null) {
                $byPath[$redirect->route->path] = $redirect;
            }
        }

        return new self($byPath);
    }

    public function at(PagePath $path): ?Redirect
    {
        return $this->redirects[$path->value] ?? null;
    }
}
