<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Access\Data\UpdateMail;
use Made\CmsPackage\Access\Enums\Role;
use Made\CmsPackage\Access\Models\Editor;
use Made\CmsPackage\Support\ConfiguredStrings;
use Made\CmsPackage\Support\InstalledPackage;

final class ListUpdateMails
{
    use AsAction;

    /**
     * The domains of mail.updates_skip_domains for a site whose published config is older than the key: Laravel merges
     * only the top level of the config, so its mail array holds none, and the addresses of MADE would hear of it.
     */
    public const array SKIP_DOMAINS = ['made-foryou.nl'];

    public function __construct(
        private readonly InstalledPackage $package,
    ) {}

    /**
     * The one rule for who hears by mail that this site runs a new version: only in production, while the site has the
     * mail on, and only for a released version (a branch may hold notes that are a draft). Every owner of the site but
     * the addresses of MADE (mail.updates_skip_domains), when the version still runs and Wat is er nieuw would announce
     * news to them: so never a version that only fixes, never to an owner who saw it, and never to the owner of a new
     * site, who starts at the version that runs.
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
            if (self::skipped($owner->email)) {
                continue;
            }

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

    private static function skipped(string $email): bool
    {
        $domain = mb_strtolower(substr($email, (int) strrpos($email, '@') + 1));

        return in_array($domain, array_map(mb_strtolower(...), self::skippedDomains()), true);
    }

    /**
     * @return list<string>
     */
    private static function skippedDomains(): array
    {
        return config()->has('made-cms-package.mail.updates_skip_domains')
            ? ConfiguredStrings::of('made-cms-package.mail.updates_skip_domains')
            : self::SKIP_DOMAINS;
    }
}
