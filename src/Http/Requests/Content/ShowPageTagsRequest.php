<?php

declare(strict_types=1);

namespace Made\CmsPackage\Http\Requests\Content;

use Made\CmsPackage\Http\Requests\LauncherRequest;

/**
 * The screen Tags, with in its address the question of a card whose new name another tag has
 * (`?merge={tag}&into={other}&name={typed}`): what it cannot read it leaves out, and the screen asks nothing.
 */
final class ShowPageTagsRequest extends LauncherRequest
{
    private const int MAX_NAME = 255;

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
        $tag = $this->query('merge');
        $into = $this->query('into');
        $name = $this->query('name');

        if (! is_string($tag) || ! ctype_digit($tag) || ! is_string($into) || ! ctype_digit($into) || ! is_string($name) || trim($name) === '' || $tag === $into) {
            return null;
        }

        return ['tag' => (int) $tag, 'name' => mb_substr($name, 0, self::MAX_NAME), 'into' => (int) $into];
    }
}
