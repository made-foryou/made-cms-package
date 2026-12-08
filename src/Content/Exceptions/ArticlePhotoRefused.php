<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Exceptions;

use Made\CmsPackage\Content\Enums\ShareImageRefusal;
use RuntimeException;

/**
 * The photo of an article is the image of a shared link to it too, so it is refused for what a shared link cannot show.
 */
final class ArticlePhotoRefused extends RuntimeException
{
    private function __construct(
        public readonly ShareImageRefusal $reason,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function because(ShareImageRefusal $reason, int $mediaId): self
    {
        return new self($reason, "The file [{$mediaId}] cannot be the photo of an article: {$reason->value}.");
    }
}
