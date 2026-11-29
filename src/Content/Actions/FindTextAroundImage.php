<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Actions;

use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;
use Made\CmsPackage\Content\Data\PageStrips;
use Made\CmsPackage\Content\Enums\UsageVersion;
use Made\CmsPackage\Content\Models\Media;
use Made\CmsPackage\Content\Models\MediaUsage;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Strips\StripTypes;

final class FindTextAroundImage
{
    use AsAction;

    /**
     * The most characters of the text around an image: a few sentences to write the alt text from.
     */
    public const int LIMIT = 200;

    public function __construct(
        private readonly StripTypes $types,
    ) {}

    /**
     * The text around an image, to write its alt text from: of the first page it is on (in the order given, menu
     * order), the first strip that holds it in the working copy of that page, the text of its item in a list
     * (StripType::textAround()), else the running text of the strip (StripType::prose()), else its summary, in whole
     * sentences up to LIMIT characters. Null for an image on no page, or only in strips
     * without text or whose type left the catalogue.
     *
     * @param  list<int>  $pages  the pages it is on, in the order to look in
     */
    public function handle(Media $media, array $pages): ?string
    {
        $usages = MediaUsage::query()->ofMedia([$media->id])->inStrips()->orderBy('id')->get()->groupBy('page_id');
        $loaded = Page::query()->whereKey($pages)->get()->keyBy('id');

        foreach ($pages as $id) {
            $page = $loaded->get($id);

            if (! $page instanceof Page) {
                continue;
            }

            $working = UsageVersion::workingCopyOf($page);
            $places = ($usages->get($id) ?? collect())->sortBy(static fn (MediaUsage $usage): int => $usage->version === $working ? 0 : 1);

            foreach ($places as $usage) {
                $text = $this->textOf($page, $usage);

                if ($text !== null) {
                    return $text;
                }
            }
        }

        return null;
    }

    private function textOf(Page $page, MediaUsage $usage): ?string
    {
        $stored = $usage->version === UsageVersion::Draft ? $page->draft_strips : $page->strips;
        $strip = PageStrips::fromArray($stored ?? [])->find($usage->strip_id);

        if ($strip === null || ! $this->types->has($strip->type)) {
            return null;
        }

        $type = $this->types->find($strip->type);
        $text = Str::squish($type->textAround($usage->field, $strip->values) ?? $type->prose($strip->values)[0] ?? $type->summary($strip->values) ?? '');

        return $text === '' ? null : TakeWholeSentences::run($text, self::LIMIT) ?? Str::limit($text, self::LIMIT);
    }
}
