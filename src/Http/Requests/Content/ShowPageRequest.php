<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The address of the screen of a page: the step of removing it that is open (delete: ask or confirm) and the
 * destination chosen for its visitors (to: a page, "other" with the page in page, or "none"). A screen never refuses
 * its address: what it does not know is left out.
 */
final class ShowPageRequest extends LauncherRequest
{
    public const string ASK = 'ask';

    public const string CONFIRM = 'confirm';

    public const string NONE = 'none';

    public const string OTHER = 'other';

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The step of removing the page that is open; null when none is.
     */
    public function removalStep(): ?string
    {
        $step = $this->query('delete');

        return $step === self::ASK || $step === self::CONFIRM ? $step : null;
    }

    /**
     * The destination chosen for the visitors of the page: the id of a page, self::NONE for none, null when none was
     * chosen or it cannot be read.
     */
    public function removalChoice(): int|string|null
    {
        $to = $this->query('to');
        $to = $to === self::OTHER ? $this->query('page') : $to;

        if ($to === self::NONE) {
            return self::NONE;
        }

        return is_string($to) && ctype_digit($to) ? (int) $to : null;
    }
}
