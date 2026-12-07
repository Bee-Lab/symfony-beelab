<?php

namespace Application\QueryHandler\Product;

use Domain\Repository\ProductRepositoryInterface;

abstract readonly class AbstractQueryHandler
{
    public function __construct(protected ProductRepositoryInterface $repository)
    {
    }
}
