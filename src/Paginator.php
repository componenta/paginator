<?php

declare(strict_types=1);

namespace Componenta\Stdlib;

/**
 * Offset-based paginator implementation.
 *
 * When totalCount is null, hasNextPage can use a hint from callers that fetch
 * one extra row. If omitted, it falls back to the historical count(results) >=
 * limit heuristic.
 *
 * @template T
 * @implements PaginatorInterface<T>
 */
final class Paginator implements PaginatorInterface
{
    /**
     * @var array<array-key, T>
     */
    public readonly array $results;
    public readonly int  $limit;
    public readonly int  $offset;
    public readonly ?int $totalCount;

    public bool $hasNextPage {
        get {
            if ($this->isEmpty() || $this->offset > PHP_INT_MAX - $this->limit) {
                return false;
            }

            if ($this->hasNextPageHint !== null) {
                return $this->hasNextPageHint;
            }

            if ($this->totalCount === null) {
                return count($this->results) >= $this->limit;
            }

            return ($this->offset + $this->limit) < $this->totalCount;
        }
    }

    public bool $hasPrevPage {
        get => $this->offset > 0;
    }

    public ?int $nextOffset {
        get => $this->hasNextPage
            ? $this->offset + $this->limit
            : null;
    }

    public ?int $prevOffset {
        get => $this->hasPrevPage
            ? max(0, $this->offset - $this->limit)
            : null;
    }

    public int $currentPage {
        get {
            $index = intdiv($this->offset, $this->limit);

            return $index === PHP_INT_MAX ? $index : $index + 1;
        }
    }

    public ?int $totalPages {
        get => $this->totalCount === null
            ? null
            : intdiv($this->totalCount, $this->limit) + (int) ($this->totalCount % $this->limit !== 0);
    }

    public ?array $range {
        get => $this->isEmpty()
            ? null
            : [
                $this->offset + 1,
                $this->offset + count($this->results),
            ];
    }

    /**
     * @param array<array-key, T> $results
     * @throws \OverflowException If the last position in the range exceeds PHP_INT_MAX.
     */
    public function __construct(
        array $results,
        int $limit = 10,
        int $offset = 0,
        ?int $totalCount = null,
        private readonly ?bool $hasNextPageHint = null,
    ) {
        if ($offset > PHP_INT_MAX - count($results)) {
            throw new \OverflowException('The page range exceeds PHP_INT_MAX.');
        }

        $this->results    = $results;
        $this->limit      = max(1, $limit);
        $this->offset     = max(0, $offset);
        $this->totalCount = $totalCount !== null ? max(0, $totalCount) : null;
    }

    public function isEmpty(): bool
    {
        return $this->results === [];
    }

    public function toArray(): array
    {
        return [
            'results'     => $this->results,
            'totalCount'  => $this->totalCount,
            'limit'       => $this->limit,
            'offset'      => $this->offset,
            'currentPage' => $this->currentPage,
            'totalPages'  => $this->totalPages,
            'hasNext'     => $this->hasNextPage,
            'hasPrev'     => $this->hasPrevPage,
            'range'       => $this->range,
        ];
    }
}
