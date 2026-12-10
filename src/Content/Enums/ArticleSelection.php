<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * Which of the articles visitors see a list holds, and in which order (ListArticles): the overview puts the featured
 * articles first, the newest few on another page never do, and the featured ones are those alone. Each list is newest
 * first after that.
 */
enum ArticleSelection: string
{
    case Overview = 'overview';
    case Newest = 'newest';
    case Featured = 'featured';
}
