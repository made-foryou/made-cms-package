<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Cms;

use Illuminate\Support\Facades\Lang;
use Made\CmsPackage\Access\Enums\Screen;
use Made\CmsPackage\Support\Locale;

/**
 * The words of the cards the screen of a page and the screen of an article share: those of a page (pages.show), and
 * for an article its own where it says something else ("het bericht" for "de pagina", news.show). A text an article
 * does not have in its own words is the one of a page, so news.show holds only what differs.
 */
final readonly class CardWords
{
    private const string PAGE = 'pages.show';

    private const string ARTICLE = 'news.show';

    /**
     * @param  string  $screen  the name of the screen, for every text that names it (:screen)
     */
    private function __construct(
        private string $group,
        private string $locale,
        private string $screen,
    ) {}

    public static function page(): self
    {
        return new self(self::PAGE, Locale::launcher(), ScreenName::of(Screen::Pages));
    }

    public static function article(): self
    {
        return new self(self::ARTICLE, Locale::launcher(), ScreenName::of(Screen::News));
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    public function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::'.$this->key($key), ['screen' => $this->screen, ...$replace], $this->locale);
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    public function choice(string $key, int $count, array $replace = []): string
    {
        return trans_choice('made-cms-package::'.$this->key($key), $count, ['screen' => $this->screen, ...$replace], $this->locale);
    }

    /**
     * The groups a field looks its texts up in, its own words first (PhotoField).
     *
     * @return list<string>
     */
    public function groups(string $group): array
    {
        return $this->group === self::PAGE ? [self::PAGE.'.'.$group] : [$this->group.'.'.$group, self::PAGE.'.'.$group];
    }

    /**
     * The key of a text: in the words of the screen when it has the text, else in the words of a page.
     */
    private function key(string $key): string
    {
        $own = $this->group.'.'.$key;

        return $this->group === self::PAGE || Lang::has('made-cms-package::'.$own, $this->locale) ? $own : self::PAGE.'.'.$key;
    }
}
