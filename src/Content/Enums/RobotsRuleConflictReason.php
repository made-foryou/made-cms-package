<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Enums;

/**
 * Why a rule of robots.txt that Googlebot follows does harm: Google stops reading what it needs.
 */
enum RobotsRuleConflictReason: string
{
    /** It keeps Google away from every address, so the whole site leaves Google. */
    case WholeSite = 'whole_site';

    /** It keeps Google away from pages: Google then never reads their noindex, so a page belongs out of Google by its switch. */
    case Pages = 'pages';

    /** It keeps Google away from the sitemap or robots.txt. */
    case SiteFiles = 'site_files';
}
