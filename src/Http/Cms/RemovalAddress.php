<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

/**
 * The address of removing a page or an article on its screen, the one place that reads and writes it: the step that is
 * open (`delete`: ask or confirm) and the destination chosen for its visitors (`to`: a page, "other" with the page in
 * `page`, or "none"). A screen never refuses its address: what it does not know is left out.
 */
final class RemovalAddress
{
    public const string ASK = 'ask';

    public const string CONFIRM = 'confirm';

    public const string NONE = 'none';

    public const string OTHER = 'other';

    /** The dialog that removes a page, which "Verwijderen" opens and every step of it goes back to. */
    public const string DIALOG = 'made-cms-weghalen-dialoog';

    /** The card that removes a page, where closing the dialog goes back to. */
    public const string CARD = 'made-cms-weghalen';

    /**
     * The step of removing the page that is open; null when none is.
     *
     * @param  array<array-key, mixed>  $query
     */
    public static function step(array $query): ?string
    {
        $step = $query['delete'] ?? null;

        return $step === self::ASK || $step === self::CONFIRM ? $step : null;
    }

    /**
     * The destination chosen for the visitors of the page: the id of a page, self::NONE for none, null when none was
     * chosen or it cannot be read.
     *
     * @param  array<array-key, mixed>  $query
     */
    public static function choice(array $query): int|string|null
    {
        $to = $query['to'] ?? null;
        $to = $to === self::OTHER ? ($query['page'] ?? null) : $to;

        if ($to === self::NONE) {
            return self::NONE;
        }

        return is_string($to) && ctype_digit($to) ? (int) $to : null;
    }

    /**
     * A step of removing a page on its screen (PageScreen::url()), with the destination chosen.
     */
    public static function url(string $screen, string $step, int|string|null $choice = null): string
    {
        return $screen.'?'.http_build_query(array_filter(['delete' => $step, 'to' => $choice], static fn (int|string|null $value): bool => $value !== null)).'#'.self::DIALOG;
    }
}
