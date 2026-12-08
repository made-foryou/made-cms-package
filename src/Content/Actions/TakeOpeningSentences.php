<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageStrips;

final class TakeOpeningSentences
{
    use AsAction;

    /**
     * Fewer characters say too little of a page to stand for it ("Kom langs.").
     */
    public const int SHORTEST = 30;

    /**
     * The opening of a page: the first whole sentences of the first running text a visitor sees in these strips that
     * fit within a limit together (TakeWholeSentences), passing by a text that gives fewer than SHORTEST characters.
     * Null when no text gives one. Which version of the strips is for the caller to say.
     */
    public function handle(PageStrips $strips, int $limit): ?string
    {
        foreach (ListShownStrips::run($strips) as $shown) {
            foreach ($shown->type->prose($shown->strip->values) as $text) {
                $sentences = TakeWholeSentences::run($text, $limit);

                if ($sentences !== null && mb_strlen($sentences) >= self::SHORTEST) {
                    return $sentences;
                }
            }
        }

        return null;
    }
}
