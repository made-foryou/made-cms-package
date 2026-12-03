<?php

declare(strict_types=1);

namespace Made\CmsPackage\Access\Enums;

/**
 * How the CMS looks to an editor: like the computer or phone (System), or always light or dark. It holds for the
 * account, on every device, and never for the site itself.
 */
enum Theme: string
{
    case System = 'system';
    case Light = 'light';
    case Dark = 'dark';

    public function label(): string
    {
        return (string) __('made-cms-package::account.theme.options.'.$this->value);
    }
}
