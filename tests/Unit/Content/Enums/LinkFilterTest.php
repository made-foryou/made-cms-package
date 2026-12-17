<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Enums\LinkFilter;
use Made\CmsPackage\Content\Enums\LinkScope;
use Made\CmsPackage\Content\Enums\LinkStanding;

it('holds a destination by where it goes and by whether a visitor gets there', function (LinkScope $scope, LinkStanding $standing, array $filters): void {
    expect(array_values(array_filter(LinkFilter::cases(), static fn (LinkFilter $filter): bool => $filter->holds($scope, $standing))))->toBe($filters);
})->with([
    'a page that works' => [LinkScope::Site, LinkStanding::Works, [LinkFilter::Internal, LinkFilter::All]],
    'a page in the bin' => [LinkScope::Site, LinkStanding::InBin, [LinkFilter::Broken, LinkFilter::Internal, LinkFilter::All]],
    'another site' => [LinkScope::Elsewhere, LinkStanding::CannotCheck, [LinkFilter::External, LinkFilter::All]],
    'another site that is gone' => [LinkScope::Elsewhere, LinkStanding::Broken, [LinkFilter::Broken, LinkFilter::External, LinkFilter::All]],
    'a file' => [LinkScope::File, LinkStanding::Works, [LinkFilter::All]],
    'a file that is gone' => [LinkScope::File, LinkStanding::Gone, [LinkFilter::Broken, LinkFilter::All]],
    'an email' => [LinkScope::Contact, LinkStanding::Works, [LinkFilter::All]],
]);
