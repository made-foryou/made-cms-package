<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Strips\Fields\RichText;
use Made\CmsPackage\Content\Strips\RichTextParser;
use Made\CmsPackage\Tests\Fixtures\Strips\InlineStripType;

it('validates the html as a long string', function (): void {
    $rules = RichText::make('tekst')->required()->rules('tekst')['tekst'];

    expect(array_slice($rules, 0, 3))->toBe(['required', 'string', 'max:65535'])
        ->and($rules[3])->toBeInstanceOf(Closure::class);
});

it('keeps the allowed markup', function (): void {
    $html = '<p>Bij <strong>TTV</strong> draait het om <em>sport</em>.</p>'
        .'<ul><li>Een</li></ul><ol><li>Twee</li></ol>'
        .'<p><a href="https://example.com">extern</a> <a href="/lid-worden">intern</a> '
        .'<a href="mailto:info@example.com">mail</a> <a href="tel:0612345678">bel</a></p>';

    expect(RichText::make('tekst')->normalize($html))
        ->toBe(str_replace('info@example.com', 'info&#64;example.com', $html));
});

it('keeps the text of markup that is not allowed', function (): void {
    expect(RichText::make('tekst')->normalize('<div><span class="x">Tekst</span> <b>vet</b></div><p>Meer</p>'))
        ->toBe('Tekst vet<p>Meer</p>');
});

it('makes a heading a paragraph with its words when it takes no headings', function (string $html, string $stored): void {
    $field = RichText::make('tekst');

    expect($field->normalize($html))->toBe($stored)
        ->and($field->render($html))->toBe($stored)
        ->and($field->normalize($stored))->toBe($stored);
})->with([
    'a heading before a paragraph' => ['<h1>Kop</h1><p><span class="x">Tekst</span> <b>vet</b></p>', '<p>Kop</p><p>Tekst vet</p>'],
    'every level' => ['<h2>Twee</h2><h3>Drie</h3><h4>Vier</h4><h5>Vijf</h5><h6>Zes</h6>', '<p>Twee</p><p>Drie</p><p>Vier</p><p>Vijf</p><p>Zes</p>'],
    'its attributes go' => ['<h2 id="over" class="kop" style="color:red">Over ons</h2>', '<p>Over ons</p>'],
    'bold, emphasis and a link stay' => ['<h2>Over <strong>ons</strong> en <em>de</em> <a href="/club">club</a></h2>', '<p>Over <strong>ons</strong> en <em>de</em> <a href="/club">club</a></p>'],
    'blocks inside become spaces' => ["<h2><p>Over</p><div>ons</div>\n<br>club</h2>", '<p>Over ons club</p>'],
    'a heading inside a heading' => ['<h2>Over<h3>ons</h3></h2>', '<p>Over</p><p>ons</p>'],
    'a heading inside emphasis inside a heading' => ['<h2><em>Over<h3>ons</h3></em></h2>', '<p><em>Over ons</em></p>'],
    'a heading without words' => ['<h2> </h2><h3>&nbsp;</h3><h4><br></h4><p>Tekst</p>', '<p>Tekst</p>'],
    'text after a heading stays where it is' => ['<h2>Kop</h2>Los', '<p>Kop</p>Los'],
    'a heading in an item of a list keeps only its words' => ['<ul><li>Eerst<h2>Kop</h2></li></ul>', '<ul><li>EerstKop</li></ul>'],
    'a heading in a link keeps only its words' => ['<a href="/club"><h2>Club</h2></a>', '<a href="/club">Club</a>'],
    'a heading in bold keeps only its words' => ['<strong>Een<h2>Kop</h2>Twee</strong>', '<strong>EenKopTwee</strong>'],
    'a heading in a wrapper the cleaning removes' => ['<b id="docs-internal-guid-1"><h2>Kop</h2><p>Tekst</p></b>', '<p>Kop</p><p>Tekst</p>'],
]);

it('takes no sub-headings by default and takes them as a changed copy', function (): void {
    $field = RichText::make('tekst');
    $headings = $field->headings(['h3', 'h2', 'h3']);

    expect($field->hasHeadings())->toBeFalse()
        ->and($field->getHeadings())->toBeNull()
        ->and($headings->hasHeadings())->toBeTrue()
        ->and($headings->getHeadings())->toBe(['h2', 'h3'])
        ->and(RichText::make('tekst')->headings(['h7', 'h4', 'h1'])->getHeadings())->toBe(['h1', 'h4', 'h7']);
});

it('tells the side panel its blocks and what a heading becomes', function (): void {
    $paragraphs = array_fill_keys(['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], 'p');

    expect(RichText::make('tekst')->describe())->toMatchArray(['blocks' => [], 'heading_map' => $paragraphs])
        ->and(RichText::make('tekst')->headings(['h2', 'h3', 'h4'])->describe())->toMatchArray([
            'blocks' => [
                ['value' => 'p', 'label' => 'Alinea', 'level' => null],
                ['value' => 'h2', 'label' => 'Tussenkop', 'level' => 'H2'],
                ['value' => 'h3', 'label' => 'Kleine tussenkop', 'level' => 'H3'],
                ['value' => 'h4', 'label' => 'Kleine tussenkop', 'level' => 'H4'],
            ],
            'heading_map' => ['h1' => 'h2', 'h2' => 'h2', 'h3' => 'h3', 'h4' => 'h4', 'h5' => 'h4', 'h6' => 'h4'],
        ]);
});

it('makes a heading the first level it takes at or below its own, or else its lowest', function (array $levels, array $map): void {
    expect(RichText::make('tekst')->headings($levels)->headingMap())->toBe($map);
})->with([
    'h2 and h3' => [['h2', 'h3'], ['h1' => 'h2', 'h2' => 'h2', 'h3' => 'h3', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3']],
    'h3 and h5' => [['h5', 'h3'], ['h1' => 'h3', 'h2' => 'h3', 'h3' => 'h3', 'h4' => 'h5', 'h5' => 'h5', 'h6' => 'h5']],
    'only h4' => [['h4'], ['h1' => 'h4', 'h2' => 'h4', 'h3' => 'h4', 'h4' => 'h4', 'h5' => 'h4', 'h6' => 'h4']],
    'every level it can take' => [['h2', 'h3', 'h4', 'h5', 'h6'], ['h1' => 'h2', 'h2' => 'h2', 'h3' => 'h3', 'h4' => 'h4', 'h5' => 'h5', 'h6' => 'h6']],
]);

it('keeps the sub-headings it takes in their one shape', function (string $html, string $stored): void {
    $field = RichText::make('tekst')->headings(['h2', 'h3']);

    expect($field->normalize($html))->toBe($stored)
        ->and($field->render($html))->toBe($stored)
        ->and($field->normalize($stored))->toBe($stored);
})->with([
    'its levels' => ['<h2>Over ons</h2><p>Wij trainen.</p><h3>Waar</h3><p>In de hal.</p>', '<h2>Over ons</h2><p>Wij trainen.</p><h3>Waar</h3><p>In de hal.</p>'],
    'other levels to the nearest it takes' => ['<h1>Een</h1><h2>Twee</h2><h3>Drie</h3><h4>Vier</h4><h6>Zes</h6>', '<h2>Een</h2><h2>Twee</h2><h3>Drie</h3><h3>Vier</h3><h3>Zes</h3>'],
    'its attributes go' => ['<h2 id="over" class="kop" style="color:red" onclick="x()">Over ons</h2>', '<h2>Over ons</h2>'],
    'bold, emphasis and a link stay' => ['<h3>Over <strong>ons</strong> en <em>de</em> <a href="/club">club</a></h3>', '<h3>Over <strong>ons</strong> en <em>de</em> <a href="/club">club</a></h3>'],
    'blocks inside become spaces' => ['<h2><p>Over</p><ul><li>ons</li></ul></h2>', '<h2>Over ons</h2>'],
    'an anchor without words goes' => ['<h2><a name="_Toc1"></a>Jaarverslag</h2>', '<h2>Jaarverslag</h2>'],
    'a heading without words goes' => ['<h2>&nbsp;</h2><h3><br></h3><p>Tekst</p>', '<p>Tekst</p>'],
    'a heading in an item of a list keeps only its words' => ['<ol><li>Eerst<h3>Kop</h3></li></ol>', '<ol><li>EerstKop</li></ol>'],
    'a heading in a link keeps only its words' => ['<a href="/club"><h2>Club</h2></a>', '<a href="/club">Club</a>'],
    'a heading in a wrapper the cleaning removes' => ['<div><section><h4>Kop</h4></section></div>', '<h3>Kop</h3>'],
]);

it('keeps sub-headings next to tables, and only the words of a heading in a cell', function (): void {
    $field = RichText::make('tekst')->tables()->headings(['h2']);
    $html = '<h2>Tijden</h2><table><tbody><tr><td><h3>Dag</h3>maandag</td></tr></tbody></table><h3>Feestdagen</h3>';

    expect($field->normalize($html))->toBe('<h2>Tijden</h2><table><tbody><tr><td>Dag maandag</td></tr></tbody></table><h2>Feestdagen</h2>')
        ->and(RichText::make('tekst')->headings(['h2'])->normalize($html))->toBe('<h2>Tijden</h2><h2>Dag</h2>maandag<h2>Feestdagen</h2>');
});

it('keeps the sub-headings of a text pasted from an office program', function (string $fixture, string $stored): void {
    $field = RichText::make('tekst')->headings(['h2', 'h3']);
    $html = (string) file_get_contents(__DIR__.'/../../../../Fixtures/RichText/'.$fixture);

    expect(str_replace("\n", '', (string) $field->normalize($html)))->toBe($stored)
        ->and($field->normalize($stored))->toBe($stored);
})->with([
    'Word' => [
        'word-headings.html',
        '<h2>Jaarverslag</h2><p>Het was een goed jaar voor de club.</p><h2>Inleiding</h2><p>We hebben vier nieuwe teams.</p><h3>Cijfers</h3><h3>Leden per team</h3><p></p>',
    ],
    'Google Docs' => [
        'google-docs-headings.html',
        '<h2>Openingstijden</h2><p>We zijn open van maandag tot en met zaterdag.</p><h3>Feestdagen</h3><p>Op feestdagen zijn we dicht.</p>',
    ],
]);

it('takes a heading in a table cell as words of the cell', function (): void {
    expect(RichText::make('tekst')->tables()->normalize('<table><tbody><tr><td><h2>Dag</h2>maandag</td></tr></tbody></table>'))
        ->toBe('<table><tbody><tr><td>Dag maandag</td></tr></tbody></table>');
});

it('gives a heading a line of its own in its summary and running text', function (): void {
    $html = '<h2>Over ons</h2><h3>Trainen</h3><p>Wij trainen op dinsdag.</p><h3>Waar</h3>In de hal.';

    expect(RichText::make('tekst')->summary($html))->toBe('Over ons Trainen Wij trainen op dinsdag. Waar In de hal.')
        ->and(RichText::make('tekst')->prose($html))->toBe("Over ons\nTrainen\nWij trainen op dinsdag.\nWaar\nIn de hal.");
});

it('keeps the text of a table and not the table when it does not take tables', function (): void {
    $table = '<table><thead><tr><th>Dag</th><th>Open</th></tr></thead><tbody><tr><td>Maandag</td><td>9:00</td></tr></tbody></table>';

    expect(RichText::make('tekst')->normalize($table))->toBe('DagOpenMaandag9:00')
        ->and(RichText::make('tekst')->render($table))->toBe('DagOpenMaandag9:00');
});

it('takes no tables by default and takes them as a changed copy', function (): void {
    $field = RichText::make('tekst');
    $tables = $field->tables();

    expect($field->hasTables())->toBeFalse()
        ->and($tables->hasTables())->toBeTrue()
        ->and($tables->tables(false)->hasTables())->toBeFalse()
        ->and($field->describe()['tables'])->toBeFalse()
        ->and($tables->describe()['tables'])->toBeTrue();
});

it('gives a table the one shape it keeps', function (string $html, string $stored): void {
    $field = RichText::make('tekst')->tables();

    expect($field->normalize($html))->toBe($stored)
        ->and($field->render($html))->toBe($stored)
        ->and($field->normalize($stored))->toBe($stored);
})->with([
    'a header row and rows' => [
        '<table><thead><tr><th>Dag</th><th>Open</th></tr></thead><tbody><tr><td>Maandag</td><td>9:00</td></tr></tbody></table>',
        '<table><thead><tr><th>Dag</th><th>Open</th></tr></thead><tbody><tr><td>Maandag</td><td>9:00</td></tr></tbody></table>',
    ],
    'rows only' => [
        '<table><tr><td>Maandag</td><td>9:00</td></tr></table>',
        '<table><tbody><tr><td>Maandag</td><td>9:00</td></tr></tbody></table>',
    ],
    'without its attributes' => [
        '<table class="prijzen" border="1"><tr style="height:20px"><td colspan="2" style="color:red" onclick="evil()">Maandag</td></tr></table>',
        '<table><tbody><tr><td>Maandag</td></tr></tbody></table>',
    ],
    'a first row of header cells as its header row' => [
        '<table><tr><th>Dag</th><th>Open</th></tr><tr><td>Maandag</td><td>9:00</td></tr></table>',
        '<table><thead><tr><th>Dag</th><th>Open</th></tr></thead><tbody><tr><td>Maandag</td><td>9:00</td></tr></tbody></table>',
    ],
    'a header cell in a row as a cell' => [
        '<table><tr><td>Dag</td><td>Open</td></tr><tr><th>Maandag</th><td>9:00</td></tr></table>',
        '<table><tbody><tr><td>Dag</td><td>Open</td></tr><tr><td>Maandag</td><td>9:00</td></tr></tbody></table>',
    ],
    'a second header row as a row' => [
        '<table><thead><tr><th>Dag</th></tr><tr><th>Week 1</th></tr></thead><tbody><tr><td>Maandag</td></tr></tbody></table>',
        '<table><thead><tr><th>Dag</th></tr></thead><tbody><tr><td>Week 1</td></tr><tr><td>Maandag</td></tr></tbody></table>',
    ],
    'a footer as its last row' => [
        '<table><tfoot><tr><td>Totaal</td></tr></tfoot><tbody><tr><td>Jeugd</td></tr></tbody></table>',
        '<table><tbody><tr><td>Jeugd</td></tr><tr><td>Totaal</td></tr></tbody></table>',
    ],
    'a header row without rows as a row' => [
        '<table><thead><tr><th>Dag</th><th>Open</th></tr></thead></table>',
        '<table><tbody><tr><td>Dag</td><td>Open</td></tr></tbody></table>',
    ],
    'a caption as a paragraph before it' => [
        '<table><caption>Openingstijden</caption><tr><td>Maandag</td></tr></table>',
        '<p>Openingstijden</p><table><tbody><tr><td>Maandag</td></tr></tbody></table>',
    ],
    'blocks in a cell as words' => [
        '<table><tr><td><p>Jeugd</p><p>tot 18 jaar</p></td><td>9:00<br>17:00</td><td><ul><li>dinsdag</li><li>donderdag</li></ul></td></tr></table>',
        '<table><tbody><tr><td>Jeugd tot 18 jaar</td><td>9:00 17:00</td><td>dinsdag donderdag</td></tr></tbody></table>',
    ],
    'bold, italic and links in a cell' => [
        '<table><tr><td><strong>Jeugd</strong> <em>tot 18</em> <a href="/lid-worden">aanmelden</a></td></tr></table>',
        '<table><tbody><tr><td><strong>Jeugd</strong> <em>tot 18</em> <a href="/lid-worden">aanmelden</a></td></tr></tbody></table>',
    ],
    'a table in a cell as words' => [
        '<table><tr><td>Jeugd<table><tr><td>dinsdag</td><td>donderdag</td></tr></table></td></tr></table>',
        '<table><tbody><tr><td>Jeugd dinsdag donderdag</td></tr></tbody></table>',
    ],
    'the space between its parts left out' => [
        "<table>\n <tr>\n  <td>\n   Maandag\n  </td>\n  <td> 9:00 </td>\n </tr>\n</table>",
        '<table><tbody><tr><td>Maandag</td><td>9:00</td></tr></tbody></table>',
    ],
    'a shorter row as it is' => [
        '<table><tr><td>Maandag</td><td>9:00</td></tr><tr><td>Zondag</td></tr></table>',
        '<table><tbody><tr><td>Maandag</td><td>9:00</td></tr><tr><td>Zondag</td></tr></tbody></table>',
    ],
    'an empty table that has cells' => [
        '<table><thead><tr><th></th><th></th></tr></thead><tbody><tr><td></td><td></td></tr></tbody></table>',
        '<table><thead><tr><th></th><th></th></tr></thead><tbody><tr><td></td><td></td></tr></tbody></table>',
    ],
    'a table without cells left out' => [
        '<p>Voor</p><table><tr></tr></table><table></table><p>Na</p>',
        '<p>Voor</p><p>Na</p>',
    ],
    'a script in a cell left out' => [
        '<table><tr><td>Maandag<script>alert(1)</script></td></tr></table>',
        '<table><tbody><tr><td>Maandag</td></tr></tbody></table>',
    ],
]);

it('makes a table of a table pasted from an office program', function (string $fixture, string $stored): void {
    $field = RichText::make('tekst')->tables();
    $html = (string) file_get_contents(__DIR__.'/../../../../Fixtures/RichText/'.$fixture);

    // The line breaks between the blocks of the clipboard stay, as they do outside a table.
    expect(str_replace("\n", '', (string) $field->normalize($html)))->toBe($stored)
        ->and($field->normalize($stored))->toBe($stored);
})->with([
    'Excel' => [
        'excel.html',
        '<table><tbody><tr><td>Openingstijden</td></tr><tr><td>Maandag</td><td>9:00 – 17:00</td></tr><tr><td>Zaterdag</td><td>Gesloten</td></tr></tbody></table>',
    ],
    'Word' => [
        'word.html',
        '<p>Wat lid worden kost:</p>'
        .'<table><tbody><tr><td>Groep</td><td>Per jaar</td></tr><tr><td>Jeugd tot 18 jaar</td><td>€ 120</td></tr><tr><td>Senioren</td><td></td></tr></tbody></table>'
        .'<p></p>',
    ],
]);

it('leaves a table out of its summary and running text', function (): void {
    $field = RichText::make('tekst')->tables();
    $html = '<p>Wij trainen twee keer per week.</p>'
        .'<table><thead><tr><th>Dag</th><th>Tijd</th></tr></thead><tbody><tr><td>Dinsdag</td><td>19:00</td></tr></tbody></table>'
        .'<p>Kom gerust langs.</p>';

    expect($field->summary($html))->toBe('Wij trainen twee keer per week. Kom gerust langs.')
        ->and($field->prose($html))->toBe("Wij trainen twee keer per week.\nKom gerust langs.")
        ->and($field->summary('<table><tbody><tr><td>Dinsdag</td></tr></tbody></table>'))->toBeNull()
        ->and($field->prose('<table><tbody><tr><td>Dinsdag</td></tr></tbody></table>'))->toBeNull();
});

it('removes scripts, styles and embeds with their content', function (): void {
    expect(RichText::make('tekst')->normalize(
        '<p>Hallo</p><script>alert(1)</script><style>p{}</style><title>T</title>'
        .'<iframe src="https://example.com">x</iframe><noscript>n</noscript><my-widget>w</my-widget>',
    ))->toBe('<p>Hallo</p>');
});

it('removes attributes and unsafe links', function (): void {
    expect(RichText::make('tekst')->normalize('<p class="x" onclick="evil()">Hallo</p><a href="javascript:alert(1)" target="_blank">klik</a>'))
        ->toBe('<p>Hallo</p>klik');
});

it('keeps long texts whole', function (): void {
    $html = '<p>'.str_repeat('a', 30000).'</p>';

    expect(RichText::make('tekst')->normalize($html))->toBe($html);
});

it('leaves a value that is not a string alone', function (): void {
    expect(RichText::make('tekst')->normalize(null))->toBeNull();
});

it('renders a stored value cleaned, also one that never passed normalize()', function (string $stored, string $rendered): void {
    expect(RichText::make('tekst')->render($stored))->toBe($rendered);
})->with([
    'a script' => ['<p>Hallo</p><script>alert(1)</script>', '<p>Hallo</p>'],
    'event attributes' => ['<p onerror="alert(1)">Hallo</p><img src="x" onerror="alert(1)">', '<p>Hallo</p>'],
    'a javascript link' => ['<a href="javascript:alert(1)">klik</a>', 'klik'],
    'a javascript link behind a tab' => ["<a href=\"java\tscript:alert(1)\">klik</a>", 'klik'],
    'a link without an address' => ['<p><a name="top">Over <strong>ons</strong></a></p>', '<p>Over <strong>ons</strong></p>'],
    'the plain text of a field that used to be a text' => ['1 < 2 & 3 > 2', '1 &lt; 2 &amp; 3 &gt; 2'],
]);

it('renders a cleaned value as it is stored', function (): void {
    $field = RichText::make('tekst');
    $stored = $field->normalize('<p>Bij <strong>TTV</strong> draait het om <em>sport</em>.</p>'
        .'<ul><li>Een</li></ul><ol><li>Twee</li></ol>'
        .'<p><a href="/lid-worden">intern</a> <a href="mailto:info@example.com">mail</a> <a href="tel:0612345678">bel</a></p>');

    expect($field->render($stored))->toBe($stored);
});

it('renders a default cleaned', function (): void {
    $type = new InlineStripType('intro', [RichText::make('tekst')->default('<p>Welkom</p><img src="x" onerror="alert(1)">')]);

    expect($type->render([]))->toBe(['tekst' => '<p>Welkom</p>']);
});

it('renders a value that is not a string as nothing', function (mixed $stored): void {
    expect(RichText::make('tekst')->render($stored))->toBeNull();
})->with([
    'nothing' => [null],
    'a list' => [['<img src="x" onerror="alert(1)">']],
]);

it('keeps the text of markup nested deeper than the sanitizer follows, when it stores and when it renders', function (): void {
    $field = RichText::make('tekst');
    $html = str_repeat('<b>', 21000).'x';

    expect($field->normalize($html))->toBe('x')
        ->and($field->render($html))->toBe('x');
});

it('keeps nested markup up to the depth it follows', function (): void {
    $field = RichText::make('tekst');
    $nested = static fn (int $levels): string => '<p>'.str_repeat('<em>', $levels).'x'.str_repeat('</em>', $levels).'</p>';

    expect($field->render($nested(RichTextParser::MAX_DEPTH - 1)))->toBe($nested(RichTextParser::MAX_DEPTH - 1))
        ->and($field->render($nested(RichTextParser::MAX_DEPTH + 5)))->toBe($nested(RichTextParser::MAX_DEPTH - 1));
});

it('removes the address of a link to another site that looks like an address on the site', function (string $href): void {
    $field = RichText::make('tekst');
    $html = '<p><a href="'.$href.'">klik</a> <a href="/lid-worden">lid worden</a></p>';

    expect($field->normalize($html))->toBe('<p>klik <a href="/lid-worden">lid worden</a></p>')
        ->and($field->render($html))->toBe('<p>klik <a href="/lid-worden">lid worden</a></p>');
})->with([
    'two slashes' => ['//example.org/lid-worden'],
    'two encoded slashes' => ['&#47;&#47;example.org/lid-worden'],
]);

it('keeps a long text whole when cleaning made it longer than the limit of the input', function (): void {
    $field = RichText::make('tekst');
    $stored = $field->normalize('<p>'.str_repeat("auto's ", 6400).'</p>');

    expect(strlen((string) $stored))->toBeGreaterThan(RichText::MAX_LENGTH)
        ->and($field->render($stored))->toBe($stored);
});

it('gives its running text without markup, a block per line', function (): void {
    $html = '<p>Wij trainen op <strong>dinsdag</strong>.</p><ul><li>Jeugd</li><li>Senioren</li></ul>'
        .'<p>Kom&nbsp;langs &amp; speel<br>mee.</p><p> </p>';

    expect(RichText::make('tekst')->prose($html))->toBe("Wij trainen op dinsdag.\nJeugd\nSenioren\nKom langs & speel\nmee.");
});

it('has no running text without text', function (mixed $value): void {
    expect(RichText::make('tekst')->prose($value))->toBeNull();
})->with([null, '', '<p> </p><ul><li></li></ul>', 12]);
