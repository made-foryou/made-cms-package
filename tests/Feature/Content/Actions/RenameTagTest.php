<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\RenameTag;
use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Exceptions\InvalidTagName;
use Made\CmsPackage\Content\Exceptions\TagNameTaken;
use Made\CmsPackage\Content\Exceptions\TagNameTooLong;
use Made\CmsPackage\Content\Exceptions\TagNotFound;
use Made\CmsPackage\Content\Models\Page;
use Made\CmsPackage\Content\Models\PageTag;
use Made\CmsPackage\Content\Models\Tag;

it('gives a tag another name and keeps its pages', function (): void {
    $tag = Tag::factory()->named('Actie')->create();
    $page = Page::factory()->withTags($tag)->create();

    $renamed = RenameTag::run($tag->id, ' Zomer  actie ');

    expect($renamed->from)->toBe('Actie')
        ->and($renamed->tag->id)->toBe($tag->id)
        ->and($renamed->tag->name)->toBe('Zomer actie')
        ->and($renamed->merged)->toBeFalse()
        ->and($tag->refresh()->key)->toBe(TagName::fromString('zomer actie')->key())
        ->and(PageTag::query()->ofPage($page)->pluck('tag_id')->all())->toBe([$tag->id]);
});

it('changes only the capitals of a tag', function (): void {
    $tag = Tag::factory()->named('actie')->create();

    $renamed = RenameTag::run($tag->id, 'Actie');

    expect($renamed->tag->name)->toBe('Actie')
        ->and($renamed->merged)->toBeFalse()
        ->and(Tag::query()->count())->toBe(1);
});

it('refuses the name of another tag, in any capitals, and says which tag has it', function (): void {
    $actie = Tag::factory()->named('Actie')->create();
    $nakijken = Tag::factory()->named('Nakijken')->create();

    try {
        RenameTag::run($actie->id, 'NAKIJKEN');
        $this->fail('The name of another tag was taken.');
    } catch (TagNameTaken $taken) {
        expect($taken->tagId)->toBe($nakijken->id);
    }

    expect($actie->refresh()->name)->toBe('Actie');
});

it('puts a tag together with the tag that has the name when the editor confirms it', function (): void {
    $actie = Tag::factory()->named('Actie')->create();
    $nakijken = Tag::factory()->named('Nakijken')->create();
    $page = Page::factory()->withTags($actie)->create();

    $renamed = RenameTag::run($actie->id, 'nakijken', merge: true);

    expect($renamed->from)->toBe('Actie')
        ->and($renamed->tag->id)->toBe($nakijken->id)
        ->and($renamed->tag->name)->toBe('Nakijken')
        ->and($renamed->merged)->toBeTrue()
        ->and(Tag::query()->pluck('id')->all())->toBe([$nakijken->id])
        ->and(PageTag::query()->ofPage($page)->pluck('tag_id')->all())->toBe([$nakijken->id]);
});

it('renames without putting together when the name is free, also when the editor confirmed it', function (): void {
    $actie = Tag::factory()->named('Actie')->create();

    $renamed = RenameTag::run($actie->id, 'Zomer', merge: true);

    expect($renamed->tag->id)->toBe($actie->id)
        ->and($renamed->merged)->toBeFalse();
});

it('refuses a tag that is not there', function (): void {
    expect(fn () => RenameTag::run(missingId(), 'Zomer'))->toThrow(TagNotFound::class);
});

it('refuses a name without letters or one that is too long', function (string $name, string $refusal): void {
    $tag = Tag::factory()->named('Actie')->create();

    expect(fn () => RenameTag::run($tag->id, $name))->toThrow($refusal)
        ->and($tag->refresh()->name)->toBe('Actie');
})->with([
    'empty' => ['', InvalidTagName::class],
    'too long' => [str_repeat('a', 41), TagNameTooLong::class],
]);
