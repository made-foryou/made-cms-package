<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Actions\MakeTag;
use Made\CmsPackage\Content\Data\TagName;
use Made\CmsPackage\Content\Models\Tag;

it('makes a tag with the name as an editor typed it', function (): void {
    $tag = MakeTag::run(TagName::fromString('  Zomer  actie '));

    expect($tag->name)->toBe('Zomer actie')
        ->and($tag->key)->toBe(TagName::fromString('zomer actie')->key())
        ->and(Tag::query()->count())->toBe(1);
});

it('hands back the tag that has the name already, in any capitals, with the name it had', function (): void {
    $actie = Tag::factory()->named('Actie')->create();

    $tag = MakeTag::run(TagName::fromString('ACTIE'));

    expect($tag->id)->toBe($actie->id)
        ->and($tag->name)->toBe('Actie')
        ->and(Tag::query()->count())->toBe(1);
});

it('makes another tag for a name with another accent', function (): void {
    $cafe = Tag::factory()->named('Cafe')->create();

    $tag = MakeTag::run(TagName::fromString('Café'));

    expect($tag->id)->not->toBe($cafe->id)
        ->and(Tag::query()->orderBy('id')->pluck('name')->all())->toBe(['Cafe', 'Café']);
});

it('makes the tag once when it is made twice', function (): void {
    $first = MakeTag::run(TagName::fromString('Nakijken'));
    $second = MakeTag::run(TagName::fromString('nakijken'));

    expect($second->id)->toBe($first->id)
        ->and(Tag::query()->count())->toBe(1);
});
