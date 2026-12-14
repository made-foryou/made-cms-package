<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * Why a page cannot become an article (FindConversionRefusal): the home page keeps its place, an article already is
 * one, the overview page lists the articles, a page under it would end up under an article (a deleted one when it is
 * restored), and the address under the overview page may be taken.
 */
enum ConversionRefusal: string
{
    case Home = 'home';
    case Article = 'article';
    case OverviewPage = 'overview_page';
    case HasChildren = 'has_children';
    case AddressTaken = 'address_taken';
}
