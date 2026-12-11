<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Http\Cms\AddressQuery;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The screen Categorieën, with in its address what one card opens: its name (`?rename={category}`), where its articles
 * go when it is taken away (`?delete={category}`), or whether it goes into the category that has the name typed
 * (`?merge={category}&into={other}&name={typed}`). What it cannot read it leaves out, and every card stays closed.
 */
final class ShowCategoriesRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The category whose card asks to put it together with another, the name typed and the category that has it.
     *
     * @return array{category: int, name: string, into: int}|null
     */
    public function mergeQuestion(): ?array
    {
        $question = AddressQuery::mergeQuestion($this->query->all());

        return $question === null ? null : ['category' => $question['id'], 'name' => $question['name'], 'into' => $question['into']];
    }

    /**
     * The category whose card shows its name to change.
     */
    public function renaming(): ?int
    {
        return AddressQuery::id($this->query->all(), 'rename');
    }

    /**
     * The category whose card asks where its articles go when it is taken away.
     */
    public function deleting(): ?int
    {
        return AddressQuery::id($this->query->all(), 'delete');
    }
}
