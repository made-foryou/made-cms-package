<?php

declare(strict_types=1);

namespace Made\CmsPackage\Console\Commands;

use Illuminate\Console\Command;
use Made\CmsPackage\Content\Actions\CheckStoredSvgs;

/**
 * Checks the svgs of the media library again and names the ones the check of an upload refuses now: once on a site
 * that had svgs before the check read them as UTF-8 only. It changes nothing, so no page loses an image.
 */
final class MediaSvgsCommand extends Command
{
    protected $signature = 'made-cms:media-svgs';

    protected $description = 'Check the svgs in the Made CMS media library again and name the ones the check refuses now';

    public function handle(): int
    {
        $checked = CheckStoredSvgs::run();

        $this->components->info((string) __('made-cms-package::console.media_svgs.'.($checked->refused === [] ? 'passed' : 'refused'), [
            'checked' => trans_choice('made-cms-package::console.media_svgs.count', $checked->checked),
            'refused' => count($checked->refused),
        ]));

        foreach ($checked->refused as $refusal) {
            $this->components->warn((string) __('made-cms-package::console.media_svgs.'.$refusal['reason'], [
                'name' => $refusal['name'],
                'id' => $refusal['id'],
            ]));
        }

        return $checked->refused === [] ? self::SUCCESS : self::FAILURE;
    }
}
