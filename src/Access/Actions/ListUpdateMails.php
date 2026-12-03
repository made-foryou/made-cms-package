<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\UpdateMail;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Support\InstalledPackage;

final class ListUpdateMails
{
    use AsAction;

    public function __construct(
        private readonly InstalledPackage $package,
    ) {}

    /**
     * The one rule for who hears by mail that this site runs a new version: only in production, while the site has the
     * mail on, and only for a released version (a branch may hold notes that are a draft). Every owner of the site,
     * whatever the domain of their address (MADE runs the CMS behind a site of its own too), when the version still runs
     * and Wat is er nieuw would announce news to them: so never a version that only fixes, never to an owner who saw
     * it, and never to the owner of a new site, who starts at the version that runs.
     *
     * @return list<UpdateMail>
     */
    public function handle(string $version): array
    {
        if (! app()->isProduction() || ! self::switchedOn() || $this->package->number() === null) {
            return [];
        }

        $mails = [];

        foreach (Editor::query()->withRole(Role::Owner)->orderBy('id')->get() as $owner) {
            $whatsNew = DescribeWhatsNew::run($owner);

            if ($whatsNew->version === $version && $whatsNew->news !== null) {
                $mails[] = new UpdateMail($owner->email, DescribeEditor::run($owner)->firstName, $version, $whatsNew->news);
            }
        }

        return $mails;
    }

    private static function switchedOn(): bool
    {
        return filter_var(config('made-cms-package.mail.updates', true), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== false;
    }
}
