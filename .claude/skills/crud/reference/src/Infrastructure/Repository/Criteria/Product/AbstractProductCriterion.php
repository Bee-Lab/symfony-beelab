<?php

namespace Infrastructure\Repository\Criteria\Product;

use Domain\Entity\Product;
use Garak\OrmCriteria\AbstractCriterion;

abstract class AbstractProductCriterion extends AbstractCriterion
{
    protected static string $entityName = Product::class;
}
