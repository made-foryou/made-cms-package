<?php

declare(strict_types=1);

namespace Made\CmsPackage\Console\Commands;

use Illuminate\Console\Command;
use Made\CmsPackage\Content\Actions\ConvertPageToArticle;
use Made\CmsPackage\Content\Actions\FindPage;
use Made\CmsPackage\Content\Actions\ListPagesUnderOverview;
use Made\CmsPackage\Content\Actions\PreviewPageConversion;
use Made\CmsPackage\Content\Collections\Collection;
use Made\CmsPackage\Content\Collections\Collections;
use Made\CmsPackage\Content\Data\PageConversion;
use Made\CmsPackage\Content\Data\PagePath;
use Made\CmsPackage\Content\Data\PageToArticle;
use Made\CmsPackage\Content\Exceptions\InvalidPagePath;
use Made\CmsPackage\Content\Exceptions\OverviewPageMissing;
use Made\CmsPackage\Content\Exceptions\PageNotConvertible;
use Made\CmsPackage\Content\Exceptions\PageNotFound;
use Made\CmsPackage\Content\Exceptions\PagePathTaken;
use Made\CmsPackage\Content\Exceptions\PagePathTooLong;
use Made\CmsPackage\Content\Exceptions\UnknownCollection;
use Made\CmsPackage\Content\Menus\Menus;
use Made\CmsPackage\Content\Strips\Emphasis;
use Made\CmsPackage\Http\Cms\Day;

final class ConvertToArticleCommand extends Command
{
    protected $signature = 'made-cms:convert-to-article
        {addresses?* : The addresses of the pages that become articles}
        {--all : Every page right under the overview page}
        {--force : Convert without asking}';

    protected $description = 'Make pages of the Made CMS articles of the collection, at the address under its overview page';

    public function handle(Collections $collections, Menus $menus): int
    {
        /** @var list<string> $addresses */
        $addresses = $this->argument('addresses');

        if ($addresses === [] && ! $this->option('all')) {
            $this->components->error(self::text('choose'));

            return self::FAILURE;
        }

        try {
            $collection = $collections->firstOrFail();
            $rows = $this->option('all') ? self::underOverview($collection) : self::atAddresses($addresses, $collection);
        } catch (UnknownCollection) {
            $this->components->error(self::text('no_collection'));

            return self::FAILURE;
        } catch (OverviewPageMissing) {
            $this->components->error(self::text('no_overview', ['type' => $collection->overviewType()]));

            return self::FAILURE;
        }

        if ($rows === []) {
            $this->components->info(self::text('nothing_under'));

            return self::SUCCESS;
        }

        $this->table(
            array_map(fn (string $column): string => self::text('columns.'.$column), ['page', 'address', 'date', 'menus', 'tags', 'note']),
            array_map(fn (PageConversion|string $row): array => $this->row($row, $menus), $rows),
        );

        $convertible = array_values(array_filter($rows, fn (PageConversion|string $row): bool => $row instanceof PageConversion && $row->refusal === null));
        $refused = count($rows) - count($convertible);

        if ($convertible === []) {
            $this->components->error(self::text('none_convertible'));

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->agrees(count($convertible))) {
            $this->components->warn(self::text('nothing_converted'));

            return self::FAILURE;
        }

        $converted = 0;

        foreach ($convertible as $conversion) {
            if ($this->convert($conversion, $collection)) {
                $converted++;
            } else {
                $refused++;
            }
        }

        $this->components->info($refused === 0
            ? trans_choice('made-cms-package::console.convert_to_article.converted', $converted)
            : trans_choice('made-cms-package::console.convert_to_article.converted_refused', $converted, ['refused' => $refused]));

        return $refused === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Whoever runs it agrees once for every page; without a terminal to ask in, the answer is no.
     */
    private function agrees(int $count): bool
    {
        return $this->input->isInteractive() && $this->confirm(trans_choice('made-cms-package::console.convert_to_article.question', $count));
    }

    /**
     * @return list<PageConversion>
     */
    private static function underOverview(Collection $collection): array
    {
        return array_map(
            fn (int $id): PageConversion => PreviewPageConversion::run(new PageToArticle($id, $collection->key())),
            ListPagesUnderOverview::run($collection->key()),
        );
    }

    /**
     * What converting the page at each address does, or the address itself when no page is there.
     *
     * @param  list<string>  $addresses
     * @return list<PageConversion|string>
     */
    private static function atAddresses(array $addresses, Collection $collection): array
    {
        $rows = [];

        foreach ($addresses as $address) {
            try {
                $page = FindPage::run(PagePath::fromString($address));
            } catch (InvalidPagePath) {
                $page = null;
            }

            $rows[] = $page === null ? $address : PreviewPageConversion::run(new PageToArticle($page->id, $collection->key()));
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function row(PageConversion|string $row, Menus $menus): array
    {
        if (is_string($row)) {
            return ['', $row, '', '', '', self::text('not_found')];
        }

        if ($row->refusal !== null) {
            return [Emphasis::plain($row->title), $row->from->value, '', '', '', self::text('refusals.'.$row->refusal->value, ['address' => $row->to->value])];
        }

        return [
            Emphasis::plain($row->title),
            $row->moves() ? "{$row->from->value} → {$row->to->value}" : $row->from->value,
            $row->datedAt === null ? self::text('when_published') : Day::date($row->datedAt, app()->getLocale()),
            implode(', ', array_map(fn (string $menu): string => $menu === Menus::MAIN ? (string) __('made-cms-package::pages.menus.main') : $menus->find($menu)->name, $row->menus)),
            implode(', ', $row->tags),
            $row->disallowedStrips === [] ? '' : self::text('strips', ['strips' => implode(', ', $row->disallowedStrips)]),
        ];
    }

    /**
     * Converts one page; a refusal, also of another request that came first, stops only that page.
     */
    private function convert(PageConversion $conversion, Collection $collection): bool
    {
        $title = Emphasis::plain($conversion->title);

        try {
            ConvertPageToArticle::run(new PageToArticle($conversion->pageId, $collection->key()));
        } catch (PageNotConvertible $refused) {
            return $this->refused($title, self::text('refusals.'.$refused->reason->value, ['address' => $conversion->to->value]));
        } catch (PagePathTaken) {
            return $this->refused($title, self::text('refusals.address_taken', ['address' => $conversion->to->value]));
        } catch (PagePathTooLong) {
            return $this->refused($title, self::text('too_long'));
        } catch (PageNotFound) {
            return $this->refused($title, self::text('not_found'));
        }

        $this->components->info(self::text('done', ['title' => $title, 'address' => $conversion->to->value]));

        return true;
    }

    private function refused(string $title, string $reason): bool
    {
        $this->components->warn(self::text('refused', ['title' => $title, 'reason' => $reason]));

        return false;
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function text(string $key, array $replace = []): string
    {
        return (string) __('made-cms-package::console.convert_to_article.'.$key, $replace);
    }
}
