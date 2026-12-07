<?php

declare(strict_types=1);

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;

class WorkbenchServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // The workbench keeps its strip types, page types and news in workbench/app/Cms instead of the app folder of a
        // site, and has a footer menu and a top bar next to its main menu.
        config([
            'made-cms-package.strips.path' => dirname(__DIR__).'/Cms/Strips',
            'made-cms-package.strips.namespace' => 'Workbench\App\Cms\Strips',
            'made-cms-package.strips.categories' => ['Kop van de pagina', 'Tekst en beeld'],
            'made-cms-package.page_types.path' => dirname(__DIR__).'/Cms/PageTypes',
            'made-cms-package.page_types.namespace' => 'Workbench\App\Cms\PageTypes',
            'made-cms-package.collections.path' => dirname(__DIR__).'/Cms/Collections',
            'made-cms-package.collections.namespace' => 'Workbench\App\Cms\Collections',
            'made-cms-package.menus' => ['footer' => 'Footermenu', 'topbar' => 'Topbalk'],
        ]);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
