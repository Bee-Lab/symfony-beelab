<?php

namespace Application\Command\Product;

use Domain\Entity\Product;

final class RemoveCommand
{
    public static string $success = 'Product removed.';

    public function __construct(public readonly Product $product)
    {
    }
}
