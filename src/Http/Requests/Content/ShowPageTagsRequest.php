<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Http\Cms\AddressQuery;
use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The screen Tags, with in its address the question of a card whose new name another tag has
 * (`?merge={tag}&into={other}&name={typed}`): what it cannot read it leaves out, and the screen asks nothing.
 */
final class ShowPageTagsRequest extends LauncherRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The tag whose card asks to put it together with another, the name typed and the tag that has it; null for none.
     *
     * @return array{tag: int, name: string, into: int}|null
     */
    public function mergeQuestion(): ?array
    {
        $question = AddressQuery::mergeQuestion($this->query->all());

        return $question === null ? null : ['tag' => $question['id'], 'name' => $question['name'], 'into' => $question['into']];
    }
}
