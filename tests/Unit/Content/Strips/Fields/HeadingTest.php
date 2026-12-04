<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Made\CmsPackage\Content\Strips\Fields\Heading;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;

it('is a second level heading with every level to choose from by default', function (): void {
    $heading = Heading::make('kop');

    expect($heading->type())->toBe('heading')
        ->and($heading->getTag())->toBe('h2')
        ->and($heading->getTags())->toBe(['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'span']);
});

it('takes its level and the levels to choose from, as a changed copy', function (): void {
    $heading = Heading::make('titel');
    $changed = $heading->tag('h3')->tags(['span', 'h3', 'h2']);

    expect($heading->getTag())->toBe('h2')
        ->and($heading->getTags())->toHaveCount(7)
        ->and($changed->getTag())->toBe('h3')
        ->and($changed->getTags())->toBe(['h2', 'h3', 'span']);
});

it('validates a text and a level out of its levels', function (): void {
    $rules = Heading::make('kop')->required()->tags(['h1', 'h2', 'h3'])->rules('kop');

    expect(array_keys($rules))->toBe(['kop', 'kop.text', 'kop.tag'])
        ->and($rules['kop'])->toBe(['required', 'array:text,tag'])
        ->and($rules['kop.text'])->toBe(['required_with:kop', 'string', 'max:255'])
        ->and(array_slice($rules['kop.tag'], 0, 2))->toBe(['nullable', 'string'])
        ->and((string) $rules['kop.tag'][2])->toBe('in:"h1","h2","h3"');
});

it('lets an optional heading stay empty', function (): void {
    expect(Heading::make('kop')->rules('kop')['kop.text'])->toBe(['nullable', 'string', 'max:255']);
});

it('accepts a text with one of its levels and refuses anything else', function (mixed $value, ?string $error): void {
    $type = new InlineStripType('hero', [Heading::make('kop')->required()->tags(['h1', 'h2', 'h3'])]);
    $validator = Validator::make(['kop' => $value], $type->rules(), $type->messages(), $type->attributes());

    expect($validator->errors()->keys())->toBe($error === null ? [] : [$error]);
})->with([
    'a text with a level' => [['text' => 'Welkom', 'tag' => 'h3'], null],
    'a text without a level' => [['text' => 'Welkom'], null],
    'a level outside its levels' => [['text' => 'Welkom', 'tag' => 'h4'], 'kop.tag'],
    'a level that is no tag' => [['text' => 'Welkom', 'tag' => 'p'], 'kop.tag'],
    'no text' => [['text' => null, 'tag' => 'h2'], 'kop.text'],
    'a text that is too long' => [['text' => str_repeat('a', 256), 'tag' => 'h2'], 'kop.text'],
    'another key' => [['text' => 'Welkom', 'tag' => 'h2', 'class' => 'groot'], 'kop'],
    'nothing' => [null, 'kop'],
]);

it('names the field in the messages about its text and its level', function (): void {
    expect(Heading::make('kop')->attributes('kop'))->toBe([
        'kop' => 'Kop',
        'kop.text' => 'Kop',
        'kop.tag' => 'Niveau',
    ]);
});

it('stores a text with its level, a text that was stored before as its default level and an empty one as nothing', function (mixed $value, mixed $stored): void {
    expect(Heading::make('kop')->tags(['h1', 'h2', 'h3'])->normalize($value))->toBe($stored);
})->with([
    'a text with a level' => [['text' => 'Welkom', 'tag' => 'h3'], ['text' => 'Welkom', 'tag' => 'h3']],
    'the level first' => [['tag' => 'h1', 'text' => 'Welkom'], ['text' => 'Welkom', 'tag' => 'h1']],
    'a text of a former text field' => ['Welkom', ['text' => 'Welkom', 'tag' => 'h2']],
    'a missing level' => [['text' => 'Welkom'], ['text' => 'Welkom', 'tag' => 'h2']],
    'an unknown level' => [['text' => 'Welkom', 'tag' => 'h7'], ['text' => 'Welkom', 'tag' => 'h2']],
    'a level outside its levels' => [['text' => 'Welkom', 'tag' => 'h5'], ['text' => 'Welkom', 'tag' => 'h2']],
    'a level without a text' => [['tag' => 'h3'], ['text' => null, 'tag' => 'h3']],
    'an empty text' => [['text' => '', 'tag' => 'h3'], ['text' => null, 'tag' => 'h3']],
    'the default level without a text' => [['text' => null, 'tag' => 'h2'], null],
    'an empty former text' => ['', null],
    'another key' => [['text' => 'Welkom', 'tag' => 'h2', 'class' => 'groot'], ['text' => 'Welkom', 'tag' => 'h2']],
    'nothing' => [null, null],
]);

it('keeps the level it stored for an editor who does not choose levels', function (mixed $stored, mixed $value, mixed $kept): void {
    expect(Heading::make('kop')->tags(['h1', 'h2', 'h3'])->keepLevel($stored, $value))->toBe($kept);
})->with([
    'another level' => [['text' => 'Welkom', 'tag' => 'h3'], ['text' => 'Hallo', 'tag' => 'h1'], ['text' => 'Hallo', 'tag' => 'h3']],
    'no level' => [['text' => 'Welkom', 'tag' => 'h3'], ['text' => 'Hallo'], ['text' => 'Hallo', 'tag' => 'h3']],
    'a level that is no tag' => [['text' => 'Welkom', 'tag' => 'h3'], ['text' => 'Hallo', 'tag' => 'p'], ['text' => 'Hallo', 'tag' => 'h3']],
    'a level chosen before the text' => [['text' => null, 'tag' => 'h1'], ['text' => 'Hallo', 'tag' => 'h3'], ['text' => 'Hallo', 'tag' => 'h1']],
    'nothing stored' => [null, ['text' => 'Hallo', 'tag' => 'h1'], ['text' => 'Hallo', 'tag' => 'h2']],
    'a former text stored' => ['Welkom', ['text' => 'Hallo', 'tag' => 'h1'], ['text' => 'Hallo', 'tag' => 'h2']],
    'a stored level outside its levels' => [['text' => 'Welkom', 'tag' => 'h5'], ['text' => 'Hallo', 'tag' => 'h1'], ['text' => 'Hallo', 'tag' => 'h2']],
    'emptied at another level' => [['text' => 'Welkom', 'tag' => 'h3'], null, ['text' => null, 'tag' => 'h3']],
    'emptied at the default level' => [['text' => 'Welkom', 'tag' => 'h2'], null, null],
    'another key' => [['text' => 'Welkom', 'tag' => 'h3'], ['text' => 'Hallo', 'tag' => 'h1', 'class' => 'groot'], ['text' => 'Hallo', 'tag' => 'h3', 'class' => 'groot']],
    'something else' => [['text' => 'Welkom', 'tag' => 'h3'], 'Hallo', 'Hallo'],
]);

it('renders a text with its level, or nothing without a text', function (mixed $value, ?array $rendered): void {
    expect(Heading::make('kop')->tag('h1')->tags(['h1', 'h2'])->render($value))->toBe($rendered);
})->with([
    'a text with a level' => [['text' => 'Welkom', 'tag' => 'h2'], ['text' => 'Welkom', 'tag' => 'h2']],
    'a text of a former text field' => ['Welkom', ['text' => 'Welkom', 'tag' => 'h1']],
    'an unknown level' => [['text' => 'Welkom', 'tag' => 'script'], ['text' => 'Welkom', 'tag' => 'h1']],
    'a level the developer took out of its levels' => [['text' => 'Welkom', 'tag' => 'h3'], ['text' => 'Welkom', 'tag' => 'h1']],
    'an empty text' => [['text' => '', 'tag' => 'h2'], null],
    'an empty former text' => ['', null],
    'no text' => [['tag' => 'h2'], null],
    'nothing' => [null, null],
    'something else' => [12, null],
]);

it('gives its default as a text with its level, whatever the order of the definition', function (): void {
    expect(Heading::make('kop')->default('Welkom')->tag('h1')->getDefault())->toBe(['text' => 'Welkom', 'tag' => 'h1'])
        ->and(Heading::make('kop')->tag('h3')->default(['text' => 'Welkom'])->getDefault())->toBe(['text' => 'Welkom', 'tag' => 'h3'])
        ->and(Heading::make('kop')->default(['tag' => 'h1'])->getDefault())->toBe(['text' => null, 'tag' => 'h1'])
        ->and(Heading::make('kop')->getDefault())->toBeNull();
});

it('sums up its text', function (mixed $value, ?string $summary): void {
    expect(Heading::make('kop')->summary($value))->toBe($summary);
})->with([
    'a text with a level' => [['text' => '  Welkom bij de club ', 'tag' => 'h2'], 'Welkom bij de club'],
    'a text of a former text field' => ['Welkom', 'Welkom'],
    'an empty text' => [['text' => ' ', 'tag' => 'h2'], null],
    'nothing' => [null, null],
]);

it('describes its levels with their labels and what each level means, its default level and the label of its text', function (): void {
    $description = Heading::make('kop')->tag('h3')->tags(['span', 'h3', 'h2'])->default('Welkom')->describe();

    expect($description['type'])->toBe('heading')
        ->and($description['default'])->toBe(['text' => 'Welkom', 'tag' => 'h3'])
        ->and($description['max_length'])->toBe(255)
        ->and($description['tag'])->toBe('h3')
        ->and($description['tags'])->toBe([
            ['value' => 'h2', 'label' => 'H2', 'description' => 'Een hoofdstuk: de kop van een strook.'],
            ['value' => 'h3', 'label' => 'H3', 'description' => 'Een onderdeel binnen een strook, zoals een kaart.'],
            ['value' => 'span', 'label' => 'Geen kop', 'description' => 'Ziet er hetzelfde uit, maar Google leest het niet als kop.'],
        ])
        ->and($description['parts'])->toBe(['text' => 'Tekst']);
});

it('labels every level and says what it means', function (string $locale, array $labels): void {
    app()->setLocale($locale);
    $tags = Heading::make('kop')->describe()['tags'];

    expect(array_column($tags, 'label'))->toBe($labels)
        ->and(array_filter(array_column($tags, 'description'), static fn (string $description): bool => $description !== ''))->toHaveCount(7)
        ->and(array_unique(array_column($tags, 'description')))->toHaveCount(7);
})->with([
    'Dutch' => ['nl', ['H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'Geen kop']],
    'English' => ['en', ['H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'No heading']],
]);

it('says that only "no heading" is no heading for search engines', function (): void {
    $descriptions = array_column(Heading::make('kop')->describe()['tags'], 'description', 'value');

    expect($descriptions['span'])->toBe('Ziet er hetzelfde uit, maar Google leest het niet als kop.')
        ->and($descriptions['h1'])->toBe('De hoofdkop van de pagina, één per pagina.')
        ->and($descriptions['h4'])->toBe('Een kopje daar weer onder.')
        ->and($descriptions['h5'])->toBe('Zelden nodig; alleen onder een H4.')
        ->and($descriptions['h6'])->toBe('Het laagste niveau; bijna nooit nodig.');
});

it('has no emphasis by default and takes it as a changed copy', function (): void {
    $heading = Heading::make('kop')->tag('h1');
    $emphasis = $heading->emphasis();

    expect($heading->hasEmphasis())->toBeFalse()
        ->and($emphasis->hasEmphasis())->toBeTrue()
        ->and($emphasis->getTag())->toBe('h1')
        ->and($emphasis->emphasis(false)->hasEmphasis())->toBeFalse()
        ->and($heading->describe()['emphasis'])->toBeFalse()
        ->and($emphasis->describe()['emphasis'])->toBeTrue();
});

it('keeps the asterisks of its emphasis in its stored and rendered value', function (): void {
    $heading = Heading::make('kop')->emphasis();

    expect($heading->normalize('Jullie dag in *vertrouwde* handen'))->toBe(['text' => 'Jullie dag in *vertrouwde* handen', 'tag' => 'h2'])
        ->and($heading->render(['text' => 'Jullie dag in *vertrouwde* handen', 'tag' => 'h3']))->toBe(['text' => 'Jullie dag in *vertrouwde* handen', 'tag' => 'h3']);
});

it('sums up its text without the asterisks of its emphasis, and with them without the option', function (): void {
    expect(Heading::make('kop')->emphasis()->summary(['text' => 'Jullie dag in *vertrouwde* handen', 'tag' => 'h2']))->toBe('Jullie dag in vertrouwde handen')
        ->and(Heading::make('kop')->emphasis()->summary('Privacy*verklaring*'))->toBe('Privacyverklaring')
        ->and(Heading::make('kop')->emphasis()->summary(null))->toBeNull()
        ->and(Heading::make('kop')->summary(['text' => 'Jullie dag in *vertrouwde* handen', 'tag' => 'h2']))->toBe('Jullie dag in *vertrouwde* handen');
});

it('gives the level a visitor gets, or none without a text', function (mixed $value, array $levels): void {
    expect(Heading::make('kop')->tag('h1')->tags(['h1', 'h2', 'span'])->headingLevels($value))->toBe($levels);
})->with([
    'a text with a level' => [['text' => 'Welkom', 'tag' => 'h2'], ['h2']],
    'a text at no heading' => [['text' => 'Welkom', 'tag' => 'span'], ['span']],
    'a text of a former text field' => ['Welkom', ['h1']],
    'a level the developer took out of its levels' => [['text' => 'Welkom', 'tag' => 'h3'], ['h1']],
    'an empty text' => [['text' => '', 'tag' => 'h2'], []],
    'nothing' => [null, []],
]);

it('has no style by default and takes its styles and the default style as a changed copy', function (): void {
    $heading = Heading::make('kop')->tag('h1');
    $styled = $heading->styles(['h3', 'h1', 'h2', 'h1']);
    $other = $styled->style('h2');

    expect($heading->hasStyles())->toBeFalse()
        ->and($heading->getStyles())->toBe([])
        ->and($styled->hasStyles())->toBeTrue()
        ->and($styled->getStyles())->toBe(['h1', 'h2', 'h3'])
        ->and($styled->getStyle())->toBe('h1')
        ->and($other->getStyle())->toBe('h2')
        ->and($styled->getStyle())->toBe('h1')
        ->and(Heading::make('kop')->styles(['p', 'h2'])->getStyles())->toBe(['h2', 'p']);
});

it('validates a style out of its styles, and no style without them', function (): void {
    $rules = Heading::make('kop')->required()->styles(['h1', 'h2'])->rules('kop');

    expect(array_keys($rules))->toBe(['kop', 'kop.text', 'kop.tag', 'kop.style'])
        ->and($rules['kop'])->toBe(['required', 'array:text,tag,style'])
        ->and(array_slice($rules['kop.style'], 0, 2))->toBe(['nullable', 'string'])
        ->and((string) $rules['kop.style'][2])->toBe('in:"h1","h2"')
        ->and(Heading::make('kop')->rules('kop'))->not->toHaveKey('kop.style');
});

it('accepts a text with one of its styles and refuses another style', function (array $styles, mixed $value, ?string $error): void {
    $heading = Heading::make('kop');
    $type = new InlineStripType('hero', [$styles === [] ? $heading : $heading->styles($styles)]);
    $validator = Validator::make(['kop' => $value], $type->rules(), $type->messages(), $type->attributes());

    expect($validator->errors()->keys())->toBe($error === null ? [] : [$error]);
})->with([
    'one of its styles' => [['h1', 'h2'], ['text' => 'Welkom', 'tag' => 'span', 'style' => 'h1'], null],
    'no style' => [['h1', 'h2'], ['text' => 'Welkom', 'tag' => 'h2'], null],
    'a style outside its styles' => [['h1', 'h2'], ['text' => 'Welkom', 'tag' => 'h2', 'style' => 'h3'], 'kop.style'],
    'no heading as a style' => [['h1', 'h2'], ['text' => 'Welkom', 'tag' => 'h2', 'style' => 'span'], 'kop.style'],
    'a style without styles' => [[], ['text' => 'Welkom', 'tag' => 'h2', 'style' => 'h1'], 'kop'],
]);

it('names its style in the messages, only with styles', function (): void {
    expect(Heading::make('kop')->styles(['h1', 'h2'])->attributes('kop'))->toBe([
        'kop' => 'Kop',
        'kop.text' => 'Kop',
        'kop.tag' => 'Niveau',
        'kop.style' => 'Opmaak',
    ])->and(Heading::make('kop')->attributes('kop'))->not->toHaveKey('kop.style');
});

it('stores a text with its level and its style, and a missing or unknown style as the default style', function (mixed $value, mixed $stored): void {
    expect(Heading::make('kop')->tag('h1')->styles(['h1', 'h2', 'h3'])->normalize($value))->toBe($stored);
})->with([
    'a text with a level and a style' => [['text' => 'Welkom', 'tag' => 'span', 'style' => 'h3'], ['text' => 'Welkom', 'tag' => 'span', 'style' => 'h3']],
    'the style first' => [['style' => 'h2', 'tag' => 'h1', 'text' => 'Welkom'], ['text' => 'Welkom', 'tag' => 'h1', 'style' => 'h2']],
    'a value stored before the styles' => [['text' => 'Welkom', 'tag' => 'h2'], ['text' => 'Welkom', 'tag' => 'h2', 'style' => 'h1']],
    'a text of a former text field' => ['Welkom', ['text' => 'Welkom', 'tag' => 'h1', 'style' => 'h1']],
    'an unknown style' => [['text' => 'Welkom', 'tag' => 'h1', 'style' => 'groot'], ['text' => 'Welkom', 'tag' => 'h1', 'style' => 'h1']],
    'a style outside its styles' => [['text' => 'Welkom', 'tag' => 'h1', 'style' => 'h5'], ['text' => 'Welkom', 'tag' => 'h1', 'style' => 'h1']],
    'another style without a text' => [['text' => null, 'tag' => 'h1', 'style' => 'h3'], ['text' => null, 'tag' => 'h1', 'style' => 'h3']],
    'the default level and style without a text' => [['text' => null, 'tag' => 'h1', 'style' => 'h1'], null],
    'another key' => [['text' => 'Welkom', 'tag' => 'h1', 'style' => 'h2', 'class' => 'groot'], ['text' => 'Welkom', 'tag' => 'h1', 'style' => 'h2']],
]);

it('takes its default style from its default level, unless it has one of its own', function (): void {
    expect(Heading::make('kop')->tag('h3')->styles(['h2', 'h3'])->normalize('Welkom'))->toBe(['text' => 'Welkom', 'tag' => 'h3', 'style' => 'h3'])
        ->and(Heading::make('kop')->tag('span')->styles(['h2', 'h3'])->style('h2')->normalize('Welkom'))->toBe(['text' => 'Welkom', 'tag' => 'span', 'style' => 'h2'])
        ->and(Heading::make('kop')->styles(['h1', 'h2'])->default('Welkom')->getDefault())->toBe(['text' => 'Welkom', 'tag' => 'h2', 'style' => 'h2']);
});

it('keeps only the level for an editor who does not choose levels, and lets the style through', function (): void {
    $heading = Heading::make('kop')->tag('h1')->styles(['h1', 'h2', 'h3']);

    expect($heading->keepLevel(['text' => 'Welkom', 'tag' => 'span', 'style' => 'h1'], ['text' => 'Hallo', 'tag' => 'h1', 'style' => 'h3']))
        ->toBe(['text' => 'Hallo', 'tag' => 'span', 'style' => 'h3']);
});

it('renders a text with its level and its style', function (mixed $value, ?array $rendered): void {
    expect(Heading::make('kop')->tag('h1')->styles(['h1', 'h2'])->render($value))->toBe($rendered);
})->with([
    'a text with a level and a style' => [['text' => 'Welkom', 'tag' => 'span', 'style' => 'h2'], ['text' => 'Welkom', 'tag' => 'span', 'style' => 'h2']],
    'a value stored before the styles' => [['text' => 'Welkom', 'tag' => 'h2'], ['text' => 'Welkom', 'tag' => 'h2', 'style' => 'h1']],
    'no text' => [['text' => null, 'tag' => 'h1', 'style' => 'h2'], null],
]);

it('gives the level a visitor gets, whatever its style', function (): void {
    expect(Heading::make('kop')->tag('h1')->styles(['h1', 'h2'])->headingLevels(['text' => 'Welkom', 'tag' => 'span', 'style' => 'h1']))->toBe(['span']);
});

it('describes its styles with their labels and what each looks like, and its default style', function (): void {
    $description = Heading::make('kop')->tag('span')->styles(['h2', 'h1'])->style('h1')->describe();

    expect($description['style'])->toBe('h1')
        ->and($description['styles'])->toBe([
            ['value' => 'h1', 'label' => 'H1', 'description' => 'Zoals een H1 eruitziet op deze site.'],
            ['value' => 'h2', 'label' => 'H2', 'description' => 'Zoals een H2 eruitziet op deze site.'],
        ])
        ->and(Heading::make('kop')->describe()['styles'])->toBe([])
        ->and(Heading::make('kop')->describe()['style'])->toBeNull();
});

it('says in English what a style looks like', function (): void {
    app()->setLocale('en');

    expect(Heading::make('kop')->styles(['h3'])->tag('h3')->describe()['styles'])->toBe([
        ['value' => 'h3', 'label' => 'H3', 'description' => 'How H3 looks on this site.'],
    ])->and(Heading::make('kop')->styles(['h3'])->attributes('kop')['kop.style'])->toBe('Style');
});
