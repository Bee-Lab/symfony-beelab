<?php

namespace Application\QueryHandler\Product;

use Application\Query\Product\FindQuery;
use Domain\Entity\Product;

final readonly class FindQueryHandler extends AbstractQueryHandler
{
    public function __invoke(FindQuery $query): ?Product
    {
        return $this->repository->find($query->name);
    }
}
