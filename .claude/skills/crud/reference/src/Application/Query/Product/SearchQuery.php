<?php

namespace Application\Query\Product;

use Application\Query\QueryInterface;

/**
 * @implements QueryInterface<iterable<int, \Domain\Entity\Product>>
 */
final readonly class SearchQuery implements QueryInterface
{
    /**
     * @param array<string, mixed> $filters
     */
    public function __construct(public array $filters, public int $page = 1, public int $max = 20)
    {
    }
}
