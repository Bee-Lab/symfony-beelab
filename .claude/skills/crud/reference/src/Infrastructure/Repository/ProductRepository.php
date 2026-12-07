<?php

namespace Infrastructure\Repository;

use Domain\Entity\Product;
use Domain\Repository\ProductRepositoryInterface;
use Knp\Component\Pager\Pagination\PaginationInterface;
use Ramsey\Uuid\UuidInterface;

final class ProductRepository extends AbstractRepository implements ProductRepositoryInterface
{
    protected static string $entity = Product::class;

    public function add(Product $product): void
    {
        $this->manager->persist($product);
    }

    public function remove(Product $product): void
    {
        $this->manager->remove($product);
    }

    public function get(UuidInterface $id): Product
    {
        return $this
            ->getBuilder()
            ->where('p.id = :id')
            ->setParameter('id', $id)
            ->setMaxResults(1)
            ->getQuery()
            ->getSingleResult()
        ;
    }

    public function find(string $name): ?Product
    {
        return $this
            ->getBuilder()
            ->where('p.name = :name')
            ->setParameter('name', $name)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    /**
     * @return PaginationInterface<int, Product>
     */
    public function paginate(array $filters = [], int $page = 1, int $max = 20): PaginationInterface
    {
        $builder = $this->getBuilder();
        $this->filterer->filter(Product::class, $filters, $builder, defaultSort: 'name');

        return $this->paginator->paginate($builder, $page, $max);
    }
}
