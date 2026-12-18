<?php

declare(strict_types=1);

/**
 * What goes along with the package to every site names no client: no examples, comments or samples with the name,
 * the town, the sport or the domain of a site MADE built. The tests, docs and workbench stay at home
 * (export-ignore), so they may keep their fixtures.
 */
const NO_CLIENT_CONTENT_PATTERN = '/merwestad|\bttv|tafeltennis|dordrecht|nttb/i';

/**
 * The entries at the root that ship with the package and are read here.
 *
 * @return list<string>
 */
function shippedRootEntries(): array
{
    return [
        '.phpactor.json',
        'CHANGELOG.md',
        'LICENSE.md',
        'README.md',
        'composer.json',
        'config',
        'database',
        'lang',
        'public',
        'resources',
        'routes',
        'src',
    ];
}

/**
 * The entries at the root that never ship: what .gitattributes marks export-ignore, and what git does not keep.
 *
 * @return list<string>
 */
function unshippedRootEntries(): array
{
    $attributes = (string) file_get_contents(dirname(__DIR__, 3).'/.gitattributes');
    preg_match_all('#^/(\S+)\s+export-ignore#m', $attributes, $matches);

    return [
        ...$matches[1],
        '.DS_Store',
        '.git',
        '.idea',
        '.phpunit.cache',
        '.phpunit.result.cache',
        '.vscode',
        'build',
        'composer.lock',
        'coverage',
        'node_modules',
        'vendor',
    ];
}

/**
 * Every line of a shipped text file that names a client, as "path:line: text".
 *
 * @return list<string>
 */
function clientContentInShippedFiles(): array
{
    $root = dirname(__DIR__, 3);
    $found = [];

    foreach (shippedRootEntries() as $entry) {
        $path = $root.'/'.$entry;
        $files = is_dir($path)
            ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS))
            : [new SplFileInfo($path)];

        foreach ($files as $file) {
            $contents = (string) file_get_contents($file->getPathname());

            if (str_contains($contents, "\0")) {
                continue;
            }

            foreach (explode("\n", $contents) as $number => $line) {
                if (preg_match(NO_CLIENT_CONTENT_PATTERN, $line) === 1) {
                    $found[] = substr($file->getPathname(), strlen($root) + 1).':'.($number + 1).': '.trim($line);
                }
            }
        }
    }

    sort($found);

    return $found;
}

it('names no client in anything that ships with the package', function (): void {
    expect(clientContentInShippedFiles())->toBe([]);
});

it('reads every entry at the root that ships', function (): void {
    $entries = array_values(array_diff((array) scandir(dirname(__DIR__, 3)), ['.', '..']));
    $known = [...shippedRootEntries(), ...unshippedRootEntries()];

    expect(array_values(array_diff($entries, $known)))->toBe([]);
});

it('recognises the names it looks for, also in a domain and an address', function (string $text, bool $client): void {
    expect(preg_match(NO_CLIENT_CONTENT_PATTERN, $text) === 1)->toBe($client);
})->with([
    'the club' => ['Onze teams · TTV Merwestad', true],
    'the domain' => ['https://ttvmerwestad.nl/teams', true],
    'the sport' => ['Meer dan alleen *tafeltennis*', true],
    'the town' => ['positie voor dordrecht', true],
    'the federation' => ['https://www.nttb.nl', true],
    'a neutral example' => ['Onze teams · Voorbeeldclub, https://example.org/teams', false],
    'a word with the letters inside' => ['attvoorbeeld', false],
]);
