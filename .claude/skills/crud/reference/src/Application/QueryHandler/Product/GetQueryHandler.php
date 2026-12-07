<?php

namespace Application\QueryHandler\Product;

use Application\Query\Product\GetQuery;
use Domain\Entity\Product;
use Ramsey\Uuid\Uuid;

final readonly class GetQueryHandler extends AbstractQueryHandler
{
    public function __invoke(GetQuery $query): Product
    {
        return $this->repository->get(Uuid::fromString($query->id));
    }
}
