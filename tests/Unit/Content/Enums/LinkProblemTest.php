<?php

declare(strict_types=1);

use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Support\HttpAnswer;

it('finds nothing wrong with an address that answers', function (int $status): void {
    expect(LinkProblem::of(new HttpAnswer(status: $status)))->toBeNull();
})->with([200, 204, 206]);

it('reads what went wrong from the answer of an address', function (HttpAnswer $answer, LinkProblem $problem): void {
    expect(LinkProblem::of($answer))->toBe($problem);
})->with([
    'not found' => [new HttpAnswer(status: 404), LinkProblem::NotFound],
    'removed' => [new HttpAnswer(status: 410), LinkProblem::Removed],
    'a server error' => [new HttpAnswer(status: 503), LinkProblem::ServerError],
    'an error of the server itself' => [new HttpAnswer(status: 500), LinkProblem::ServerError],
    'a password' => [new HttpAnswer(status: 401), LinkProblem::Refused],
    'no entry' => [new HttpAnswer(status: 403), LinkProblem::Refused],
    'too many requests' => [new HttpAnswer(status: 429), LinkProblem::Refused],
    'another refusal' => [new HttpAnswer(status: 400), LinkProblem::Refused],
    'a domain that does not exist' => [new HttpAnswer(failure: HttpAnswer::DNS), LinkProblem::Dns],
    'no answer in time' => [new HttpAnswer(failure: HttpAnswer::TIMEOUT), LinkProblem::Timeout],
    'no connection' => [new HttpAnswer(failure: HttpAnswer::CONNECTION), LinkProblem::Connection],
    'an invalid certificate' => [new HttpAnswer(failure: HttpAnswer::TLS), LinkProblem::Tls],
    'too many redirects' => [new HttpAnswer(status: 301, failure: HttpAnswer::REDIRECTS), LinkProblem::Redirects],
    'a local or private address' => [new HttpAnswer(failure: HttpAnswer::BLOCKED), LinkProblem::Blocked],
    'nothing at all' => [new HttpAnswer, LinkProblem::Connection],
]);

it('knows which problems keep a visitor from the page and which only keep out the check', function (): void {
    expect(array_map(fn (LinkProblem $problem): bool => $problem->breaks(), array_column(LinkProblem::cases(), null, 'value')))->toBe([
        'not_found' => true,
        'removed' => true,
        'server_error' => true,
        'dns' => true,
        'timeout' => true,
        'connection' => true,
        'tls' => true,
        'redirects' => true,
        'refused' => false,
        'blocked' => false,
    ]);
});

it('knows which problems an answer settles at once and which may pass', function (): void {
    expect(array_map(fn (LinkProblem $problem): bool => $problem->isDefinite(), array_column(LinkProblem::cases(), null, 'value')))->toBe([
        'not_found' => true,
        'removed' => true,
        'server_error' => false,
        'dns' => false,
        'timeout' => false,
        'connection' => false,
        'tls' => false,
        'redirects' => true,
        'refused' => false,
        'blocked' => false,
    ]);
});

it('knows which problems come with an answer of the server', function (): void {
    expect(array_map(fn (LinkProblem $problem): bool => $problem->answered(), array_column(LinkProblem::cases(), null, 'value')))->toBe([
        'not_found' => true,
        'removed' => true,
        'server_error' => true,
        'dns' => false,
        'timeout' => false,
        'connection' => false,
        'tls' => false,
        'redirects' => true,
        'refused' => true,
        'blocked' => false,
    ]);
});
