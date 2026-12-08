<?php

declare(strict_types=1);

use Made\CmsPackage\Http\Cms\FilterWindow;

it('names the button of a window after what is ticked, a fixed word in lower case', function (): void {
    expect(FilterWindow::label('Status', [], 'nl'))->toBe('Status')
        ->and(FilterWindow::label('Status', [['name' => 'Live', 'fixed' => true]], 'nl'))->toBe('Status: live')
        ->and(FilterWindow::label('Menu', [['name' => 'Footer', 'fixed' => false]], 'nl'))->toBe('Menu: Footer')
        ->and(FilterWindow::label('Status', [['name' => 'Live', 'fixed' => true], ['name' => 'Concept', 'fixed' => true]], 'nl'))->toBe('Status: 2 gekozen');
});

it('names a window for a screen reader', function (): void {
    expect(FilterWindow::title('Status', 'nl'))->toBe('Filter op status');
});

it('makes a chip with the address without it, and one for the text between quotes', function (): void {
    expect(FilterWindow::chip('Live', '/made-cms/news', 'nl'))->toBe(['name' => 'Live', 'label' => 'Filter Live weghalen', 'url' => '/made-cms/news'])
        ->and(FilterWindow::textChip('open dag', '/made-cms/news', 'nl')['name'])->toBe('“open dag”');
});
