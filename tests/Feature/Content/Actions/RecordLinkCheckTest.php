<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Made\CmsPackage\Content\Actions\RecordLinkCheck;
use Made\CmsPackage\Content\Data\LinkTarget;
use Made\CmsPackage\Content\Enums\LinkCheckStatus;
use Made\CmsPackage\Content\Enums\LinkKind;
use Made\CmsPackage\Content\Enums\LinkProblem;
use Made\CmsPackage\Content\Models\Link;
use Made\CmsPackage\Support\HttpAnswer;

beforeEach(function (): void {
    config(['app.url' => 'https://ttvmerwestad.example']);
});

function checkedLinkTo(string $url, ?string $updatedAt = null): Link
{
    return Link::factory()->create(array_filter([
        'url' => $url,
        'target_key' => LinkTarget::from(['url' => $url])?->key(),
        'updated_at' => $updatedAt,
    ]));
}

it('notes that an address works, how fast and when, without changing the destination itself', function (): void {
    $link = checkedLinkTo('https://nttb.example/uitslagen', '2026-11-30 10:00:00');
    $at = CarbonImmutable::parse('2026-12-02 03:10:04');

    $checked = RecordLinkCheck::run($link, new HttpAnswer(status: 200, milliseconds: 412), $at);

    expect($checked->check_status)->toBe(LinkCheckStatus::Works)
        ->and($checked->check_reason)->toBeNull()
        ->and($checked->http_status)->toBe(200)
        ->and($checked->response_ms)->toBe(412)
        ->and($checked->check_failures)->toBe(0)
        ->and($checked->checked_at?->toDateTimeString())->toBe('2026-12-02 03:10:04')
        ->and($checked->updated_at->toDateTimeString())->toBe('2026-11-30 10:00:00');
});

it('breaks an address on another site only when the second check in a row fails', function (HttpAnswer $answer, LinkProblem $problem): void {
    $link = checkedLinkTo('https://oud-forum.example');

    $first = RecordLinkCheck::run($link, $answer);

    expect($first->check_status)->toBeNull()
        ->and($first->check_reason)->toBe($problem)
        ->and($first->check_failures)->toBe(1)
        ->and($first->checked_at)->not->toBeNull();

    $second = RecordLinkCheck::run($link, $answer);

    expect($second->check_status)->toBe(LinkCheckStatus::Broken)
        ->and($second->check_reason)->toBe($problem)
        ->and($second->check_failures)->toBe(2);
})->with([
    'not found' => [new HttpAnswer(status: 404), LinkProblem::NotFound],
    'removed' => [new HttpAnswer(status: 410), LinkProblem::Removed],
    'a server error' => [new HttpAnswer(status: 503), LinkProblem::ServerError],
    'a domain that does not exist' => [new HttpAnswer(failure: HttpAnswer::DNS), LinkProblem::Dns],
    'no answer in time' => [new HttpAnswer(failure: HttpAnswer::TIMEOUT), LinkProblem::Timeout],
    'a refused connection' => [new HttpAnswer(failure: HttpAnswer::CONNECTION), LinkProblem::Connection],
    'an invalid certificate' => [new HttpAnswer(failure: HttpAnswer::TLS), LinkProblem::Tls],
    'too many redirects' => [new HttpAnswer(status: 301, failure: HttpAnswer::REDIRECTS), LinkProblem::Redirects],
]);

it('keeps an address that worked working after one failure', function (): void {
    $link = Link::factory()->checked(LinkCheckStatus::Works, status: 200)->create();

    $checked = RecordLinkCheck::run($link, new HttpAnswer(status: 503));

    expect($checked->check_status)->toBe(LinkCheckStatus::Works)
        ->and($checked->check_reason)->toBe(LinkProblem::ServerError)
        ->and($checked->http_status)->toBe(503)
        ->and($checked->check_failures)->toBe(1);
});

it('starts counting again once an address answers in between', function (HttpAnswer $between, LinkCheckStatus $status): void {
    $link = checkedLinkTo('https://oud-forum.example');

    RecordLinkCheck::run($link, new HttpAnswer(failure: HttpAnswer::DNS));
    $checked = RecordLinkCheck::run($link, $between);

    expect($checked->check_status)->toBe($status)
        ->and($checked->check_failures)->toBe(0);

    expect(RecordLinkCheck::run($link, new HttpAnswer(failure: HttpAnswer::DNS))->check_status)->toBe($status);
})->with([
    'the page' => [new HttpAnswer(status: 200), LinkCheckStatus::Works],
    'a refusal of the check' => [new HttpAnswer(status: 403), LinkCheckStatus::CannotCheck],
]);

it('keeps a broken address broken while it fails, and lets it work again once it answers', function (): void {
    $link = Link::factory()->checked(LinkCheckStatus::Broken, LinkProblem::Dns, failures: 2)->create();

    expect(RecordLinkCheck::run($link, new HttpAnswer(failure: HttpAnswer::DNS))->check_status)->toBe(LinkCheckStatus::Broken)
        ->and(RecordLinkCheck::run($link, new HttpAnswer(status: 200))->check_status)->toBe(LinkCheckStatus::Works);
});

it('cannot check an address that refuses the check or may not be asked', function (HttpAnswer $answer, LinkProblem $problem): void {
    $checked = RecordLinkCheck::run(checkedLinkTo('https://facebook.example/ttvmerwestad'), $answer);

    expect($checked->check_status)->toBe(LinkCheckStatus::CannotCheck)
        ->and($checked->check_reason)->toBe($problem)
        ->and($checked->check_failures)->toBe(0);
})->with([
    'a password' => [new HttpAnswer(status: 401), LinkProblem::Refused],
    'no entry' => [new HttpAnswer(status: 403), LinkProblem::Refused],
    'too many requests' => [new HttpAnswer(status: 429), LinkProblem::Refused],
    'a private address' => [new HttpAnswer(failure: HttpAnswer::BLOCKED), LinkProblem::Blocked],
]);

it('breaks an address on the site itself at once when the site says it is not there', function (string $url, HttpAnswer $answer): void {
    $checked = RecordLinkCheck::run(checkedLinkTo($url), $answer);

    expect($checked->check_status)->toBe(LinkCheckStatus::Broken)
        ->and($checked->check_failures)->toBe(1);
})->with([
    'a path that is gone' => ['/lid-worden-oud', new HttpAnswer(status: 404)],
    'a path that was removed' => ['/competitie-2024', new HttpAnswer(status: 410)],
    'the full address of the site' => ['https://www.ttvmerwestad.example/competitie-2024', new HttpAnswer(status: 404)],
    'a redirect without end' => ['/rondje', new HttpAnswer(status: 302, failure: HttpAnswer::REDIRECTS)],
]);

it('breaks an address on the site itself only after a second server error in a row', function (): void {
    $link = checkedLinkTo('/competitie-2024');

    expect(RecordLinkCheck::run($link, new HttpAnswer(status: 503))->check_status)->toBeNull()
        ->and(RecordLinkCheck::run($link, new HttpAnswer(status: 500))->check_status)->toBe(LinkCheckStatus::Broken);
});

it('cannot check an address on the site itself when the site does not answer', function (HttpAnswer $answer): void {
    $checked = RecordLinkCheck::run(checkedLinkTo('/competitie-2024'), $answer);

    expect($checked->check_status)->toBe(LinkCheckStatus::CannotCheck)
        ->and($checked->check_failures)->toBe(0);
})->with([
    'no answer in time' => [new HttpAnswer(failure: HttpAnswer::TIMEOUT)],
    'no connection' => [new HttpAnswer(failure: HttpAnswer::CONNECTION)],
    'no name' => [new HttpAnswer(failure: HttpAnswer::DNS)],
    'its certificate' => [new HttpAnswer(failure: HttpAnswer::TLS)],
]);

it('leaves a destination that is no address alone', function (): void {
    $link = Link::factory()->create(['kind' => LinkKind::Email, 'url' => null, 'email' => 'secretaris@ttvmerwestad.example', 'target_key' => LinkTarget::from(['email' => 'secretaris@ttvmerwestad.example'])?->key()]);

    $checked = RecordLinkCheck::run($link, new HttpAnswer(status: 404));

    expect($checked->check_status)->toBeNull()
        ->and($checked->checked_at)->toBeNull();
});
