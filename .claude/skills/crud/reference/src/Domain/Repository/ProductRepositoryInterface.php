<?php

namespace Domain\Repository;

use Domain\Entity\Product;
use Ramsey\Uuid\UuidInterface;

interface ProductRepositoryInterface
{
    public function add(Product $product): void;

    public function remove(Product $product): void;

    public function get(UuidInterface $id): Product;

    public function find(string $name): ?Product;

    /**
     * @param array<string, mixed> $filters
     *
     * @return iterable<int, Product>&\Countable
     */
    public function paginate(array $filters = [], int $page = 1, int $max = 20): iterable;
}
