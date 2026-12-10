<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

/**
 * What the card "Publiceren" of an article did right before, to say it once (ArticleRedirect::publication()).
 */
enum PublicationChange: string
{
    case Published = 'published';
    case Scheduled = 'scheduled';
    case Unscheduled = 'unscheduled';
    case Offline = 'offline';
    case Dated = 'dated';
    case Featured = 'featured';
    case Unfeatured = 'unfeatured';
}
