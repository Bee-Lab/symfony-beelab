<?php

namespace Infrastructure\Repository\Criteria\Product;

final class ProductNameCriterion extends AbstractProductCriterion
{
    protected static string $field = 'name';
    protected static string $compare = self::LIKE;
}
