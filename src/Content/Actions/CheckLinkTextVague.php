<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Enums\LinkTextSource;

final class CheckLinkTextVague
{
    use AsAction;

    /** The texts that name no destination, in lower case and without punctuation, in Dutch and in English. */
    private const array TEXTS = [
        'hier', 'klik', 'klik hier', 'hier klikken', 'kijk hier', 'bekijk hier', 'lees hier',
        'lees meer', 'lees verder', 'meer lezen', 'verder lezen', 'verder', 'meer', 'meer info', 'meer informatie',
        'link', 'deze link', 'via deze link', 'deze pagina', 'deze site', 'deze website',
        'here', 'click', 'click here', 'see here', 'read here', 'read more', 'see more', 'learn more', 'more',
        'more info', 'more information', 'continue', 'continue reading', 'this link', 'this page', 'this site', 'this website',
    ];

    /**
     * Whether the text of a link says nothing about where it goes ("hier", "lees meer"), for a visitor who hears only
     * the links of a page and for Google. Case, punctuation and arrows make no difference. Only a text a visitor reads
     * is judged: a button and the words of a link, not the summary an editor sees of a link field.
     */
    public function handle(?string $text, LinkTextSource $source): bool
    {
        if (! in_array($source, [LinkTextSource::Button, LinkTextSource::Text], true)) {
            return false;
        }

        $words = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower((string) $text)));

        return in_array($words, self::TEXTS, true);
    }
}
