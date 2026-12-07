<?php

namespace Application\Query\Product;

use Application\Query\QueryInterface;

/**
 * @implements QueryInterface<\Domain\Entity\Product|null>
 */
final readonly class FindQuery implements QueryInterface
{
    public function __construct(public string $name)
    {
    }
}
