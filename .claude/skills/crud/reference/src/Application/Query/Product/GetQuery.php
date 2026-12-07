<?php

namespace Application\Query\Product;

use Application\Query\QueryInterface;

/**
 * @implements QueryInterface<\Domain\Entity\Product>
 */
final readonly class GetQuery implements QueryInterface
{
    public function __construct(public string $id)
    {
    }
}
