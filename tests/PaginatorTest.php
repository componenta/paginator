<?php

declare(strict_types=1);

namespace Componenta\Stdlib\Tests;

use Componenta\Stdlib\Paginator;

it('preserves result keys and reports the default first page without a total', function (): void {
    $results = ['first' => 'a', 9 => 'b'];
    $page = new Paginator($results);

    expect($page->toArray())->toBe([
        'results' => $results,
        'totalCount' => null,
        'limit' => 10,
        'offset' => 0,
        'currentPage' => 1,
        'totalPages' => null,
        'hasNext' => false,
        'hasPrev' => false,
        'range' => [1, 2],
    ]);
});

it('allows a next offset exactly at the integer limit when more results are hinted', function (): void {
    $page = new Paginator(['last'], limit: 2, offset: PHP_INT_MAX - 2, hasNextPageHint: true);

    expect($page->hasNextPage)->toBeTrue()
        ->and($page->nextOffset)->toBe(PHP_INT_MAX)
        ->and($page->prevOffset)->toBe(PHP_INT_MAX - 4);
});

it('rounds the page count up only when there is a partial page', function (int $total, int $pages): void {
    $page = new Paginator(['a'], limit: 3, offset: 4, totalCount: $total);

    expect($page->currentPage)->toBe(2)
        ->and($page->totalPages)->toBe($pages)
        ->and($page->range)->toBe([5, 5]);
})->with([
    'exact multiple' => [6, 2],
    'partial page' => [7, 3],
]);

it('keeps nonempty ranges within the integer domain', function (): void {
    expect((new Paginator([], offset: PHP_INT_MAX))->range)->toBeNull()
        ->and((new Paginator(['last'], offset: PHP_INT_MAX - 1))->range)->toBe([PHP_INT_MAX, PHP_INT_MAX])
        ->and(fn () => (new Paginator(['first'], offset: PHP_INT_MAX))->range)->toThrow(\OverflowException::class)
        ->and(fn () => (new Paginator(['first', 'second'], offset: PHP_INT_MAX - 1))->range)->toThrow(\OverflowException::class);
});

it('exposes offset pagination metadata from known total count', function (): void {
    $paginator = new Paginator(['a', 'b'], limit: 2, offset: 2, totalCount: 5);

    expect($paginator->results)->toBe(['a', 'b'])
        ->and($paginator->currentPage)->toBe(2)
        ->and($paginator->totalPages)->toBe(3)
        ->and($paginator->hasNextPage)->toBeTrue()
        ->and($paginator->hasPrevPage)->toBeTrue()
        ->and($paginator->nextOffset)->toBe(4)
        ->and($paginator->prevOffset)->toBe(0)
        ->and($paginator->range)->toBe([3, 4]);
});

it('derives navigation from a known total when a caller also provides a hint', function (
    int $total,
    bool $hint,
    ?int $next,
): void {
    $page = new Paginator(['a', 'b'], limit: 2, totalCount: $total, hasNextPageHint: $hint);

    expect($page->hasNextPage)->toBe($next !== null)
        ->and($page->nextOffset)->toBe($next);
})->with([
    'last page with a conflicting hint' => [2, true, null],
    'next page with a conflicting hint' => [5, false, 2],
    'last page with an agreeing hint' => [2, false, null],
    'next page with an agreeing hint' => [5, true, 2],
]);

it('clamps a previous offset before the first full page to zero', function (): void {
    $page = new Paginator(['last'], limit: 2, offset: 1);

    expect($page->hasPrevPage)->toBeTrue()
        ->and($page->prevOffset)->toBe(0)
        ->and($page->hasNextPage)->toBeFalse();
});

it('normalizes invalid limit offset and total count boundaries', function (): void {
    $paginator = new Paginator([], limit: 0, offset: -10, totalCount: -5);

    expect($paginator->limit)->toBe(1)
        ->and($paginator->offset)->toBe(0)
        ->and($paginator->totalCount)->toBe(0)
        ->and($paginator->hasNextPage)->toBeFalse()
        ->and($paginator->range)->toBeNull();
});

it('keeps large page numbers exact when serialized', function (): void {
    $paginator = new Paginator(['last'], limit: 1, offset: PHP_INT_MAX - 1, totalCount: PHP_INT_MAX);

    expect($paginator->toArray())->toBe([
        'results' => ['last'],
        'totalCount' => PHP_INT_MAX,
        'limit' => 1,
        'offset' => PHP_INT_MAX - 1,
        'currentPage' => PHP_INT_MAX,
        'totalPages' => PHP_INT_MAX,
        'hasNext' => false,
        'hasPrev' => true,
        'range' => [PHP_INT_MAX, PHP_INT_MAX],
    ])->and($paginator->nextOffset)->toBeNull()
      ->and($paginator->prevOffset)->toBe(PHP_INT_MAX - 2);
});

it('uses the hint for an unknown total and keeps legacy inference without a hint', function (): void {
    $fullPage = new Paginator(['a', 'b'], limit: 2);
    $knownLastPage = new Paginator(['a', 'b'], limit: 2, hasNextPageHint: false);
    $knownNextPage = new Paginator(['a'], limit: 2, hasNextPageHint: true);
    $emptyPage = new Paginator([], limit: 2, hasNextPageHint: true);

    expect($fullPage->totalPages)->toBeNull()
        ->and($fullPage->hasNextPage)->toBeTrue()
        ->and($fullPage->nextOffset)->toBe(2)
        ->and($fullPage->prevOffset)->toBeNull()
        ->and($knownLastPage->nextOffset)->toBeNull()
        ->and($knownNextPage->nextOffset)->toBe(2)
        ->and($emptyPage->nextOffset)->toBeNull();
});


it('has no next offset when a requested page cannot be represented', function (): void {
    $last = new Paginator(['last'], limit: 2, offset: PHP_INT_MAX - 1, hasNextPageHint: true);
    $empty = new Paginator([], limit: 1, offset: PHP_INT_MAX);

    expect($last->hasNextPage)->toBeFalse()
        ->and($last->nextOffset)->toBeNull()
        ->and($last->range)->toBe([PHP_INT_MAX, PHP_INT_MAX])
        ->and($empty->currentPage)->toBe(PHP_INT_MAX);
});
