<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\MediaKind;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Support\MediaLink;

final class MatchAddressToFile
{
    use AsAction;

    /**
     * The destination a link in the content of a page to this target becomes: the document whose lasting link this
     * address is ("Link kopiëren" in the library), so the library knows the file is used and keeps it. Any other
     * target stays as it is, also the link of a photo or a video: a link goes to documents only. A redirect keeps the
     * address (ResolveLink): a page or an address is all it sends a visitor to.
     */
    public function handle(LinkTarget $target): LinkTarget
    {
        $address = $target->onSite();
        $key = $address === null ? null : MediaLink::key($address);

        if ($key === null) {
            return $target;
        }

        $file = Media::query()->linkedBy($key)->ofKind(MediaKind::Document)->value('id');

        return is_numeric($file) ? LinkTarget::file((int) $file) : $target;
    }
}
