<?php

declare(strict_types=1);

namespace Made\CmsPackage\Content\Data;

/**
 * What an editor changes about a page in the CMS: its name, its address, its place, its menus, its tags, whether
 * visitors see it, its type and when its draft goes live by itself.
 */
final readonly class PageChanges
{
    /**
     * @param  string|null  $slug  the last segment of the address; null or blank makes it from the title
     * @param  int|null  $parentId  the page it lies under; null for the top of the site
     * @param  bool|null  $hidden  whether visitors only reach it through its address; null keeps it as it is
     * @param  int|null  $editorId  the editor who changes it; null when that is not known
     * @param  PageTypeChoice|null  $type  the type it gets; null keeps it as it is
     * @param  ScheduleChoice|null  $schedule  the publication it plans; null keeps the plan as it is
     * @param  list<string>|null  $menus  exactly the menus next to the main menu it is in (SyncPageMenus); null keeps them as they are
     * @param  PageTagChoice|null  $tags  exactly the tags it has (SyncPageTags); null keeps them as they are
     */
    public function __construct(
        public string $title,
        public ?string $slug,
        public ?int $parentId,
        public bool $inMenu,
        public ?bool $hidden = null,
        public ?int $editorId = null,
        public ?PageTypeChoice $type = null,
        public ?ScheduleChoice $schedule = null,
        public ?array $menus = null,
        public ?PageTagChoice $tags = null,
    ) {}
}
