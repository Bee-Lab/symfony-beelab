<?php

namespace Application\Command\Product;

use Domain\Entity\Product;

final class UpdateCommand extends AbstractCommand
{
    public static string $success = 'Product updated.';

    public function __construct(public Product $product)
    {
        $this->name = $product->name;
        $this->price = $product->price;
    }
}
