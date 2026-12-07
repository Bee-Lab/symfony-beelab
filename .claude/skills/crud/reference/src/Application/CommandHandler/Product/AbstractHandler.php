<?php

namespace Application\CommandHandler\Product;

use Domain\Repository\ProductRepositoryInterface;

abstract readonly class AbstractHandler
{
    public function __construct(protected ProductRepositoryInterface $repository)
    {
    }
}
