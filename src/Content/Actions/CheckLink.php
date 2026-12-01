<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Support\HttpProbe;
use Made\CmsPackage\Support\Site;

final class CheckLink
{
    use AsAction;

    /**
     * Checks one destination at once, as an editor asks it (the link picker, #77; "opnieuw controleren" on the screen
     * Links, #82): an address on the web is asked and noted (RecordLinkCheck). Anything else is left as it is: a page,
     * an email and a phone number are judged when they are read, an anchor is not asked.
     */
    public function handle(Link $link): Link
    {
        $url = $link->kind === LinkKind::Address && $link->url !== null ? Site::absolute($link->url) : null;

        if ($url === null) {
            return $link;
        }

        $answer = HttpProbe::probe([$url], CheckLinks::timeout(), 1)[0];

        return RecordLinkCheck::run($link, $answer);
    }
}
