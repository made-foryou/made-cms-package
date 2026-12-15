<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkScope;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.example']);
});

it('says whether a link goes to the site itself, elsewhere, to a file, or to an email or phone', function (LinkKind $kind, ?string $url, LinkScope $scope): void {
    expect(LinkScope::of($kind, $url))->toBe($scope);
})->with([
    'a page' => [LinkKind::Page, null, LinkScope::Site],
    'a strip on a page' => [LinkKind::Strip, null, LinkScope::Site],
    'a path' => [LinkKind::Address, '/competitie-2024', LinkScope::Site],
    'a path with a query' => [LinkKind::Address, '/teams?jaar=2026', LinkScope::Site],
    'an anchor' => [LinkKind::Address, '#lid-worden', LinkScope::Site],
    'the address of the site' => [LinkKind::Address, 'https://ttvmerwestad.example/teams', LinkScope::Site],
    'the address of the site with www' => [LinkKind::Address, 'https://www.ttvmerwestad.example', LinkScope::Site],
    'another site' => [LinkKind::Address, 'https://www.nttb.example/competitie', LinkScope::Elsewhere],
    'a file' => [LinkKind::File, null, LinkScope::File],
    'an email' => [LinkKind::Email, null, LinkScope::Contact],
    'a phone number' => [LinkKind::Phone, null, LinkScope::Contact],
    'an email with more than a subject' => [LinkKind::Address, 'mailto:info@ttvmerwestad.example?cc=bestuur@ttvmerwestad.example', LinkScope::Contact],
]);
